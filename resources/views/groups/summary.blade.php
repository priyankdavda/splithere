<x-layout :title="$group->name.' summary'">
    <div class="d-print-none d-flex justify-content-between mb-3">
        <a href="{{ route('groups.show', $group) }}" class="btn btn-outline-secondary btn-sm">← Back to group</a>
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <h1 class="h3 mb-0">{{ $group->name }} <small class="text-muted fs-6">summary · {{ now()->format('d M Y') }}</small></h1>
    @if ($group->description)
        <div class="text-muted mb-2">{{ $group->description }}</div>
    @endif
    <div class="mb-4">Total spent: <strong>{{ $group->formatMoney($totalSpent) }}</strong> on {{ $expenses->count() }} expenses by {{ $group->members->count() }} people.</div>

    <h2 class="h5">Who pays whom</h2>
    @if (count($suggestions))
        <ul class="mb-4">
            @foreach ($suggestions as $suggestion)
                <li><strong>{{ $suggestion['from']->name }}</strong> pays <strong>{{ $suggestion['to']->name }}</strong> {{ $group->formatMoney($suggestion['amount']) }}</li>
            @endforeach
        </ul>
    @else
        <p class="text-muted mb-4">Everyone is settled up.</p>
    @endif

    <h2 class="h5">Balances</h2>
    <div class="table-responsive"><table class="table table-sm mb-4">
        <thead><tr><th>Member</th><th class="text-end">Paid</th><th class="text-end">Own share</th><th class="text-end">Settled</th><th class="text-end">Balance</th></tr></thead>
        <tbody>
        @foreach ($rows as $row)
            <tr>
                <td>{{ $row['member']->name }}</td>
                <td class="text-end">{{ $group->formatMoney($row['paid']) }}</td>
                <td class="text-end">{{ $group->formatMoney($row['owed']) }}</td>
                <td class="text-end">{{ $group->formatMoney($row['sent'] - $row['received']) }}</td>
                <td class="text-end fw-semibold">{{ $row['balance'] > 0 ? 'gets back '.$group->formatMoney($row['balance']) : ($row['balance'] < 0 ? 'owes '.$group->formatMoney(abs($row['balance'])) : 'settled') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>

    @if ($categoryTotals->isNotEmpty())
        <h2 class="h5">By category</h2>
        <div class="table-responsive"><table class="table table-sm mb-4">
            <tbody>
            @foreach ($categoryTotals as $row)
                <tr><td>{{ $row->label }} ({{ $row->expense_count }})</td><td class="text-end">{{ $group->formatMoney($row->total) }}</td></tr>
            @endforeach
            </tbody>
        </table></div>
    @endif

    <h2 class="h5">All expenses</h2>
    <div class="table-responsive"><table class="table table-sm mb-4">
        <thead><tr><th>Date</th><th>Expense</th><th>Paid by</th><th>Split between</th><th class="text-end">Amount</th></tr></thead>
        <tbody>
        @forelse ($expenses as $expense)
            <tr>
                <td class="text-nowrap">{{ $expense->expense_date->format('d M Y') }}</td>
                <td>{{ $expense->title }} @if ($expense->category)<span class="text-muted">({{ $expense->category }})</span>@endif</td>
                <td>{{ $expense->payersLabel() }}</td>
                <td class="small">{{ $expense->shares->map(fn ($share) => $share->member->name.' '.$group->formatMoney($share->amount))->implode(', ') }}</td>
                <td class="text-end">{{ $group->formatMoney($expense->amount) }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-muted text-center">No expenses.</td></tr>
        @endforelse
        </tbody>
    </table></div>

    @if ($settlements->isNotEmpty())
        <h2 class="h5">Payments made</h2>
        <div class="table-responsive"><table class="table table-sm">
            <tbody>
            @foreach ($settlements as $settlement)
                <tr>
                    <td class="text-nowrap">{{ $settlement->settled_on->format('d M Y') }}</td>
                    <td>{{ $settlement->fromMember->name }} paid {{ $settlement->toMember->name }}</td>
                    <td class="text-end">{{ $group->formatMoney($settlement->amount) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</x-layout>
