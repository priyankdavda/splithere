<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettlementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $memberIds = $this->route('group')->members()->pluck('id')->all();

        return [
            'from_member_id' => ['required', Rule::in($memberIds)],
            'to_member_id' => ['required', Rule::in($memberIds), 'different:from_member_id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99', 'decimal:0,2'],
            'settled_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'to_member_id.different' => 'The payer and the receiver must be different people.',
        ];
    }
}
