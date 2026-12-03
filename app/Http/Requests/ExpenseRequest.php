<?php

namespace App\Http\Requests;

use App\Models\Expense;
use App\Services\ExpenseSplitter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ExpenseRequest extends FormRequest
{
    private const SPLIT_TYPES = [
        Expense::SPLIT_EQUAL,
        Expense::SPLIT_EXACT,
        Expense::SPLIT_PERCENT,
        Expense::SPLIT_SHARES,
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * When the bill was paid in another currency, the group-currency amount is worked out from it.
     */
    protected function prepareForValidation(): void
    {
        $original = $this->input('original_amount');
        $rate = $this->input('exchange_rate');

        if (is_numeric($original) && is_numeric($rate) && (float) $rate > 0) {
            $this->merge(['amount' => number_format(round((float) $original * (float) $rate, 2), 2, '.', '')]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $memberIds = $this->route('group')->members()->pluck('id')->all();

        return [
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'],
            'paid_by_member_id' => [Rule::requiredIf(! $this->boolean('multiple_payers')), 'nullable', Rule::in($memberIds)],
            'multiple_payers' => ['nullable', 'boolean'],
            'payers' => ['nullable', 'array'],
            'payers.*' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'expense_date' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'original_amount' => ['nullable', 'required_with:original_currency,exchange_rate', 'numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'],
            'original_currency' => ['nullable', 'required_with:original_amount,exchange_rate', 'string', 'regex:/^[\p{L}\p{Sc}]{1,8}$/u'],
            'exchange_rate' => ['nullable', 'required_with:original_amount,original_currency', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,6'],
            'recurrence' => ['nullable', Rule::in([Expense::REPEAT_WEEKLY, Expense::REPEAT_MONTHLY])],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'remove_receipt' => ['nullable', 'boolean'],
            'split_type' => ['required', Rule::in(self::SPLIT_TYPES)],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*' => ['integer', Rule::in($memberIds)],
            'shares' => ['nullable', 'array'],
            'shares.*' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'weights' => ['nullable', 'array'],
            'weights.*' => ['nullable', 'numeric', 'min:0', 'max:1000000', 'decimal:0,2'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'participants.required' => 'Select at least one member to split this expense with.',
            'original_currency.regex' => 'Use a currency code or symbol, e.g. USD or $.',
            'receipt.max' => 'The receipt must be 5 MB or smaller.',
            'receipt.mimes' => 'The receipt must be a JPG, PNG, WebP or PDF file.',
            'paid_by_member_id.in' => 'The person who paid must be a member of this group.',
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('multiple_payers') || $validator->errors()->hasAny(['amount', 'payers', 'payers.*'])) {
                    return;
                }

                $memberIds = $this->route('group')->members()->pluck('id')->all();
                $foreign = array_diff(array_map('intval', array_keys($this->input('payers', []))), $memberIds);
                $paid = array_sum($this->payerCents());

                if ($foreign !== []) {
                    $validator->errors()->add('payers', 'Everyone who paid must be a member of this group.');
                } elseif ($paid <= 0) {
                    $validator->errors()->add('payers', 'Enter how much each person paid.');
                } elseif ($paid !== ExpenseSplitter::toCents($this->input('amount'))) {
                    $validator->errors()->add('payers', 'What the payers paid must add up to the total expense amount.');
                }
            },
            function (Validator $validator): void {
                $splitType = $this->input('split_type');

                if ($splitType === Expense::SPLIT_EQUAL || ! in_array($splitType, self::SPLIT_TYPES, true)) {
                    return;
                }

                if ($validator->errors()->hasAny(['amount', 'participants', 'participants.*', 'shares', 'shares.*', 'weights', 'weights.*'])) {
                    return;
                }

                if ($splitType === Expense::SPLIT_EXACT) {
                    $assigned = $this->participantTotal('shares');

                    if ($assigned !== ExpenseSplitter::toCents($this->input('amount'))) {
                        $validator->errors()->add('shares', 'The individual amounts must add up to the total expense amount.');
                    }

                    return;
                }

                $weightTotal = $this->participantTotal('weights');

                if ($splitType === Expense::SPLIT_PERCENT && $weightTotal !== 10000) {
                    $validator->errors()->add('weights', 'The percentages must add up to exactly 100%.');
                }

                if ($splitType === Expense::SPLIT_SHARES && $weightTotal <= 0) {
                    $validator->errors()->add('weights', 'Give at least one selected member a share greater than zero.');
                }
            },
        ];
    }

    /**
     * Each participant's share of the expense in cents, keyed by member id.
     *
     * @return array<int, int>
     */
    public function shareCents(ExpenseSplitter $splitter): array
    {
        $participants = $this->participantIds();
        $totalCents = ExpenseSplitter::toCents($this->input('amount'));

        return match ($this->input('split_type')) {
            Expense::SPLIT_EXACT => array_filter(
                array_combine($participants, array_map(
                    fn (int $memberId): int => ExpenseSplitter::toCents($this->input("shares.$memberId", 0)),
                    $participants,
                )),
            ),
            Expense::SPLIT_PERCENT, Expense::SPLIT_SHARES => $splitter->splitByWeights(
                $totalCents,
                array_combine($participants, array_map(
                    fn (int $memberId): int => ExpenseSplitter::toCents($this->input("weights.$memberId", 0)),
                    $participants,
                )),
            ),
            default => $splitter->splitEqually($totalCents, $participants),
        };
    }

    /**
     * What each person paid, in cents, keyed by member id. A single payer paid the whole amount.
     *
     * @return array<int, int>
     */
    public function payerCents(): array
    {
        if (! $this->boolean('multiple_payers')) {
            return [(int) $this->input('paid_by_member_id') => ExpenseSplitter::toCents($this->input('amount'))];
        }

        $cents = [];

        foreach ($this->input('payers', []) as $memberId => $amount) {
            $value = ExpenseSplitter::toCents($amount ?? 0);

            if ($value > 0) {
                $cents[(int) $memberId] = $value;
            }
        }

        return $cents;
    }

    /**
     * The member shown as "the" payer where only one name fits: whoever paid most.
     */
    public function primaryPayerId(): int
    {
        $cents = $this->payerCents();
        arsort($cents);

        return (int) array_key_first($cents);
    }

    /**
     * The percentage or share count entered for each participant, for percentage and shares splits.
     *
     * @return array<int, string>
     */
    public function weights(): array
    {
        if (! in_array($this->input('split_type'), [Expense::SPLIT_PERCENT, Expense::SPLIT_SHARES], true)) {
            return [];
        }

        $weights = [];

        foreach ($this->participantIds() as $memberId) {
            $weights[$memberId] = ExpenseSplitter::fromCents(ExpenseSplitter::toCents($this->input("weights.$memberId", 0)));
        }

        return $weights;
    }

    /**
     * @return list<int>
     */
    private function participantIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->input('participants', []))));
    }

    /**
     * Sum, in hundredths, of the given per-member input over the selected participants.
     */
    private function participantTotal(string $field): int
    {
        return array_sum(array_map(
            fn (int $memberId): int => ExpenseSplitter::toCents($this->input("$field.$memberId", 0)),
            $this->participantIds(),
        ));
    }
}
