@php
    $expense = $expense ?? null;
    $splitType = old('split_type', $expense?->split_type ?? 'equal');
    $selected = array_map('intval', old('participants', $expense ? $expense->shares->pluck('member_id')->all() : $members->pluck('id')->all()));
    $shareValues = old('shares', $expense ? $expense->shares->pluck('amount', 'member_id')->all() : []);
    $weightValues = old('weights', $expense ? $expense->shares->pluck('weight', 'member_id')->all() : []);
    $multiplePayers = (bool) old('multiple_payers', $expense ? $expense->payers->count() > 1 : false);
    $payerValues = old('payers', $expense ? $expense->payers->pluck('amount', 'member_id')->all() : []);
    // Quick mode (new expense, no errors): only title and amount are asked. Payer, split and date use sensible defaults.
    $quick = ! $expense && ! $errors->any();
    $defaultPayerName = $members->firstWhere('id', $defaultPayerId ?? null)?->name;
    $splitOptions = ['equal' => 'Equally', 'exact' => 'Exact amounts', 'percent' => 'Percentage', 'shares' => 'Shares'];
@endphp

@php
    $moreOpen = filled(old('notes', $expense?->notes)) || filled(old('original_amount', $expense?->original_amount))
        || filled(old('recurrence', $expense?->recurrence)) || filled($expense?->receipt_path)
        || $errors->hasAny(['notes', 'original_currency', 'original_amount', 'exchange_rate', 'receipt', 'recurrence']);
@endphp

<div class="row g-3">
    <div class="col-12"><div class="step-title"><span class="step-num">1</span> What was it?</div></div>
    <div class="col-12 col-md-8">
        <label for="title" class="form-label">What was it for?</label>
        <input type="text" name="title" autofocus id="title" value="{{ old('title', $expense?->title) }}" placeholder="Hotel, Dinner, Petrol ..."
               class="form-control @error('title') is-invalid @enderror" required>
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="amount" class="form-label">Total amount ({{ $group->currency }})</label>
        <input type="number" inputmode="decimal" step="0.01" min="0.01" name="amount" id="amount" value="{{ old('amount', $expense?->amount) }}"
               class="form-control @error('amount') is-invalid @enderror" required>
        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @if ($quick)
        <div class="col-12" id="quick-summary">
            <div class="quick-note">
                <span>⚡ Quick add: paid by <strong>{{ $defaultPayerName ?? 'you' }}</strong>. Check the date and who shares it below.</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="toggle-advanced">Customize</button>
            </div>
        </div>
    @endif
    <div class="col-12 col-md-6">
        <label for="expense_date" class="form-label">Date</label>
        <input type="date" name="expense_date" id="expense_date" value="{{ old('expense_date', $expense?->expense_date?->toDateString() ?? now()->toDateString()) }}"
               class="form-control @error('expense_date') is-invalid @enderror" required>
        @error('expense_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12" data-adv>
        <label for="category" class="form-label">Category <span class="text-muted">(optional, tap one)</span></label>
        <input type="text" name="category" id="category" value="{{ old('category', $expense?->category) }}" list="category-list"
               class="form-control @error('category') is-invalid @enderror">
        <datalist id="category-list">
            @foreach (['Food', 'Stay', 'Travel', 'Fuel', 'Tickets', 'Shopping', 'Groceries', 'Rent', 'Bills'] as $category)
                <option value="{{ $category }}">
            @endforeach
        </datalist>
        <div class="d-flex flex-wrap gap-1 mt-2">
            @foreach (['Food' => '🍽️', 'Stay' => '🏨', 'Travel' => '🚕', 'Fuel' => '⛽', 'Tickets' => '🎟️', 'Shopping' => '🛍️', 'Groceries' => '🛒', 'Rent' => '🏠', 'Bills' => '💡'] as $label => $icon)
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" data-category="{{ $label }}">{{ $icon }} {{ $label }}</button>
            @endforeach
        </div>
        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12 mt-4" data-adv><div class="step-title"><span class="step-num">2</span> Who paid?</div></div>
    <div class="col-12 col-md-6" data-adv>
        <label for="paid_by_member_id" class="form-label">Paid by</label>
        <select name="paid_by_member_id" id="paid_by_member_id" class="form-select @error('paid_by_member_id') is-invalid @enderror" @disabled($multiplePayers)>
            <option value="">Select ...</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((string) old('paid_by_member_id', $expense?->paid_by_member_id ?? ($defaultPayerId ?? null)) === (string) $member->id)>{{ $member->name }}</option>
            @endforeach
        </select>
        @error('paid_by_member_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-check mt-1">
            <input class="form-check-input" type="checkbox" name="multiple_payers" id="multiple_payers" value="1" @checked($multiplePayers)>
            <label class="form-check-label small" for="multiple_payers">Several people paid</label>
        </div>
    </div>
    <div class="col-12" id="payers-panel" @if (! $multiplePayers) hidden @endif>
        <div class="border rounded-3 p-3">
            <div class="fw-semibold mb-1">Who paid how much?</div>
            <div class="form-text mb-2">Type what each person put in. It must add up to the total amount.</div>
            @error('payers')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            <div class="row g-2">
                @foreach ($members as $member)
                    <div class="col-sm-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text flex-grow-1 text-start">{{ $member->name }}</span>
                            <input type="number" step="0.01" min="0" name="payers[{{ $member->id }}]" value="{{ $payerValues[$member->id] ?? '' }}"
                                   class="form-control payer-input" style="max-width: 8rem;" placeholder="0.00" aria-label="Amount paid by {{ $member->name }}">
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="small mt-2 text-muted" id="payers-summary"></div>
        </div>
    </div>

    <div class="col-12 mt-4">
        <div class="step-title"><span class="step-num" id="share-step-num">3</span> Who shares it?</div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="small text-muted">Split</div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Split type">
                @foreach ($splitOptions as $value => $label)
                    <input type="radio" class="btn-check" name="split_type" id="split-{{ $value }}" value="{{ $value }}" @checked($splitType === $value)>
                    <label class="btn btn-outline-primary" for="split-{{ $value }}">{{ $label }}</label>
                @endforeach
            </div>
        </div>
        @error('split_type')<div class="text-danger small">{{ $message }}</div>@enderror
        @error('participants')<div class="text-danger small">{{ $message }}</div>@enderror
        @error('shares')<div class="text-danger small">{{ $message }}</div>@enderror
        @error('weights')<div class="text-danger small">{{ $message }}</div>@enderror

        <div class="list-group">
            @foreach ($members as $member)
                <div class="list-group-item d-flex flex-wrap align-items-center gap-2 gap-sm-3">
                    <div class="form-check flex-grow-1 mb-0" style="min-width: 8rem;">
                        <input class="form-check-input participant" type="checkbox" name="participants[]" value="{{ $member->id }}"
                               id="participant-{{ $member->id }}" @checked(in_array($member->id, $selected, true))>
                        <label class="form-check-label" for="participant-{{ $member->id }}">{{ $member->name }}@if (! $member->user_id) <span class="badge text-bg-light border">left the group</span>@endif</label>
                    </div>
                    <div class="exact-input" style="width: 8.5rem; max-width: 100%;">
                        <input type="number" step="0.01" min="0" name="shares[{{ $member->id }}]" value="{{ $shareValues[$member->id] ?? '' }}"
                               class="form-control form-control-sm share-input" placeholder="0.00" aria-label="Amount for {{ $member->name }}">
                    </div>
                    <div class="weight-input" style="width: 8.5rem; max-width: 100%;">
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.01" min="0" name="weights[{{ $member->id }}]" value="{{ $weightValues[$member->id] ?? '' }}"
                                   class="form-control weight-field" placeholder="0" aria-label="Percentage or shares for {{ $member->name }}">
                            <span class="input-group-text weight-unit">%</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="d-flex justify-content-between small mt-2">
            <button type="button" class="btn btn-link btn-sm p-0" id="toggle-all">Select / unselect all</button>
            <span class="text-muted" id="split-summary"></span>
        </div>
        <div class="form-text" id="split-help"></div>
    </div>

    <div class="col-12 mt-4" data-adv>
        <details class="more-options" {{ $moreOpen ? 'open' : '' }}>
            <summary class="fw-semibold">More options <span class="text-muted fw-normal">· note, receipt, repeat, other currency</span></summary>
            <div class="row g-3 mt-0 pt-2">
    <div class="col-12">
        <label for="notes" class="form-label">Notes <span class="text-muted">(optional)</span></label>
        <input type="text" name="notes" id="notes" value="{{ old('notes', $expense?->notes) }}"
               class="form-control @error('notes') is-invalid @enderror">
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label for="receipt" class="form-label">Receipt <span class="text-muted">(photo or PDF, max 5 MB)</span></label>
        <input type="file" name="receipt" id="receipt" accept="image/jpeg,image/png,image/webp,application/pdf"
               class="form-control @error('receipt') is-invalid @enderror">
        @error('receipt')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if ($expense?->receipt_path)
            <div class="form-check mt-1">
                <input class="form-check-input" type="checkbox" name="remove_receipt" id="remove_receipt" value="1">
                <label class="form-check-label small" for="remove_receipt">
                    Remove the current receipt (<a href="{{ route('groups.expenses.receipt', [$group, $expense]) }}" target="_blank" rel="noopener">view</a>)
                </label>
            </div>
        @endif
    </div>
    <div class="col-md-6">
        <label for="recurrence" class="form-label">Repeat <span class="text-muted">(rent, subscriptions ...)</span></label>
        <select name="recurrence" id="recurrence" class="form-select @error('recurrence') is-invalid @enderror">
            <option value="">Does not repeat</option>
            <option value="weekly" @selected(old('recurrence', $expense?->recurrence) === 'weekly')>Every week</option>
            <option value="monthly" @selected(old('recurrence', $expense?->recurrence) === 'monthly')>Every month</option>
        </select>
        @error('recurrence')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">The same split is added again automatically on each due date.</div>
    </div>
    <div class="col-12">
        <div class="border rounded-3 p-3">
            <div class="fw-semibold small">Paid in another currency?</div>
            <div class="row g-2 mt-1">
                <div class="col-md-3">
                    <label for="original_currency" class="form-label small">Currency</label>
                    <input type="text" name="original_currency" id="original_currency" maxlength="8" placeholder="USD"
                           value="{{ old('original_currency', $expense?->original_currency) }}"
                           class="form-control form-control-sm @error('original_currency') is-invalid @enderror">
                    @error('original_currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="original_amount" class="form-label small">Amount in that currency</label>
                    <input type="number" step="0.01" min="0.01" name="original_amount" id="original_amount"
                           value="{{ old('original_amount', $expense?->original_amount) }}"
                           class="form-control form-control-sm @error('original_amount') is-invalid @enderror">
                    @error('original_amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-5">
                    <label for="exchange_rate" class="form-label small">Rate: 1 of it = ? {{ $group->currency }}</label>
                    <input type="number" step="0.000001" min="0.000001" name="exchange_rate" id="exchange_rate"
                           value="{{ old('exchange_rate', $expense?->exchange_rate !== null ? rtrim(rtrim((string) $expense->exchange_rate, '0'), '.') : '') }}"
                           class="form-control form-control-sm @error('exchange_rate') is-invalid @enderror">
                    @error('exchange_rate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12 form-text mt-0" id="conversion-note">The total above is filled in for you from the amount and the rate. Leave all three empty if you paid in {{ $group->currency }}.</div>
            </div>
        </div>
    </div>
            </div>
        </details>
    </div>
</div>

<script>
    (function () {
        const form = document.currentScript.closest('form');
        const advanced = Array.from(form.querySelectorAll('[data-adv]'));
        const advancedToggle = form.querySelector('#toggle-advanced');

        function setAdvanced(show) {
            advanced.forEach(el => el.classList.toggle('d-none', !show));
            const shareStep = form.querySelector('#share-step-num');
            if (shareStep) {
                shareStep.textContent = show ? '3' : '2';
            }
            if (advancedToggle) {
                advancedToggle.textContent = show ? 'Back to quick mode' : 'Customize';
                advancedToggle.dataset.open = show ? '1' : '';
            }
        }

        if (advancedToggle) {
            setAdvanced(false);
            advancedToggle.addEventListener('click', () => setAdvanced(!advancedToggle.dataset.open));

            // A required field that is hidden (e.g. nobody chosen as payer) must not block the form silently.
            form.addEventListener('invalid', () => {
                if (!advancedToggle.dataset.open) {
                    setAdvanced(true);
                }
            }, true);
        }

        const amount = form.querySelector('#amount');
        const summary = form.querySelector('#split-summary');
        const help = form.querySelector('#split-help');
        const multiToggle = form.querySelector('#multiple_payers');
        const payersPanel = form.querySelector('#payers-panel');
        const payerSelect = form.querySelector('#paid_by_member_id');
        const payerInputs = Array.from(form.querySelectorAll('.payer-input'));
        const payersSummary = form.querySelector('#payers-summary');
        form.querySelectorAll('[data-category]').forEach(button => button.addEventListener('click', function () {
            form.querySelector('#category').value = button.dataset.category;
        }));
        const foreignAmount = form.querySelector('#original_amount');
        const foreignRate = form.querySelector('#exchange_rate');
        const participants = Array.from(form.querySelectorAll('.participant'));
        const shareInputs = Array.from(form.querySelectorAll('.share-input'));
        const weightFields = Array.from(form.querySelectorAll('.weight-field'));
        const helpText = {
            equal: 'The amount is divided equally between the selected members.',
            exact: 'Type how much each selected member owes. The amounts must add up to the total.',
            percent: 'Type each selected member\'s percentage. They must add up to 100%.',
            shares: 'Type shares per member, e.g. 2 for a couple and 1 for a single person. The total is divided in proportion.'
        };

        function mode() {
            return form.querySelector('input[name="split_type"]:checked').value;
        }

        function cents(value) {
            return Math.round(parseFloat(value || 0) * 100);
        }

        function convert() {
            const converted = parseFloat(foreignAmount.value) * parseFloat(foreignRate.value);
            const active = converted > 0;

            amount.readOnly = active;

            if (active) {
                amount.value = (Math.round(converted * 100) / 100).toFixed(2);
            }
        }

        function payers() {
            const several = multiToggle.checked;

            payersPanel.hidden = !several;
            payerSelect.disabled = several;
            payerSelect.required = !several;

            if (several) {
                const paid = payerInputs.reduce((sum, input) => sum + cents(input.value), 0);
                const diff = (cents(amount.value) - paid) / 100;
                payersSummary.textContent = 'Paid ' + (paid / 100).toFixed(2) + ' of ' + (cents(amount.value) / 100).toFixed(2)
                    + (diff === 0 ? ' ✓' : ' (' + (diff > 0 ? diff.toFixed(2) + ' left' : Math.abs(diff).toFixed(2) + ' over') + ')');
            }
        }

        function refresh() {
            payers();
            convert();
            const current = mode();
            const weighted = current === 'percent' || current === 'shares';

            form.querySelectorAll('.exact-input').forEach(el => el.classList.toggle('d-none', current !== 'exact'));
            form.querySelectorAll('.weight-input').forEach(el => el.classList.toggle('d-none', !weighted));
            form.querySelectorAll('.weight-unit').forEach(el => { el.textContent = current === 'percent' ? '%' : 'sh'; });
            help.textContent = helpText[current];
            summary.textContent = '';

            const total = cents(amount.value);

            if (current === 'exact') {
                const assigned = participants.reduce((sum, box, i) => sum + (box.checked ? cents(shareInputs[i].value) : 0), 0);
                const diff = (total - assigned) / 100;
                summary.textContent = 'Assigned ' + (assigned / 100).toFixed(2) + ' of ' + (total / 100).toFixed(2)
                    + (diff === 0 ? ' ✓' : ' (' + (diff > 0 ? diff.toFixed(2) + ' left' : Math.abs(diff).toFixed(2) + ' over') + ')');
            } else if (current === 'equal') {
                const count = participants.filter(box => box.checked).length;
                summary.textContent = count > 0 && total > 0
                    ? 'Each of ' + count + (count === 1 ? ' person' : ' people') + ' pays about ' + (total / count / 100).toFixed(2)
                    : '';
            } else if (current === 'percent') {
                const assigned = participants.reduce((sum, box, i) => sum + (box.checked ? cents(weightFields[i].value) : 0), 0);
                const diff = (10000 - assigned) / 100;
                summary.textContent = 'Assigned ' + (assigned / 100).toFixed(2) + '% of 100%'
                    + (diff === 0 ? ' ✓' : ' (' + (diff > 0 ? diff.toFixed(2) + '% left' : Math.abs(diff).toFixed(2) + '% over') + ')');
            } else if (current === 'shares') {
                const assigned = participants.reduce((sum, box, i) => sum + (box.checked ? cents(weightFields[i].value) : 0), 0);
                summary.textContent = 'Total shares: ' + (assigned / 100).toFixed(2);
            }
        }

        form.querySelectorAll('input[name="split_type"]').forEach(el => el.addEventListener('change', refresh));
        form.addEventListener('input', refresh);
        form.querySelector('#toggle-all').addEventListener('click', function () {
            const anyUnchecked = participants.some(box => !box.checked);
            participants.forEach(box => { box.checked = anyUnchecked; });
            refresh();
        });
        refresh();
    })();
</script>
