<x-layout title="Deleted items">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Deleted items <small class="text-muted">· {{ $group->name }}</small></h1>
        <a href="{{ route('groups.show', $group) }}" class="btn btn-outline-secondary">Back to group</a>
    </div>
    <p class="text-muted">Nothing is ever wiped. Deleted expenses and payments are kept here, and you can bring them back.</p>

    <div class="card mb-4">
        <div class="card-header">Expenses</div>
        <ul class="list-group list-group-flush">
            @forelse ($expenses as $expense)
                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-semibold">{{ $expense->title }} <span class="text-muted fw-normal">· {{ $group->formatMoney($expense->amount) }}</span></div>
                        <div class="small text-muted">
                            {{ $expense->expense_date->format('d M Y') }} · paid by {{ $expense->payersLabel() }}
                            @if ($expense->creator) · added by {{ $expense->creator->name }} @endif
                            · deleted {{ $expense->deleted_at->diffForHumans() }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('groups.deleted.expenses.restore', [$group, $expense]) }}">
                        @csrf
                        <button class="btn btn-sm btn-primary">Restore</button>
                    </form>
                </li>
            @empty
                <li class="list-group-item text-center text-muted py-4">No deleted expenses.</li>
            @endforelse
        </ul>
    </div>

    <div class="card">
        <div class="card-header">Payments</div>
        <ul class="list-group list-group-flush">
            @forelse ($settlements as $settlement)
                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-semibold">{{ $settlement->fromMember->name }} <span class="pay-arrow">→</span> {{ $settlement->toMember->name }} <span class="text-muted fw-normal">· {{ $group->formatMoney($settlement->amount) }}</span></div>
                        <div class="small text-muted">
                            {{ $settlement->settled_on->format('d M Y') }}
                            @if ($settlement->creator) · recorded by {{ $settlement->creator->name }} @endif
                            · deleted {{ $settlement->deleted_at->diffForHumans() }}
                        </div>
                    </div>
                    <form method="POST" action="{{ route('groups.deleted.settlements.restore', [$group, $settlement]) }}">
                        @csrf
                        <button class="btn btn-sm btn-primary">Restore</button>
                    </form>
                </li>
            @empty
                <li class="list-group-item text-center text-muted py-4">No deleted payments.</li>
            @endforelse
        </ul>
    </div>
</x-layout>
