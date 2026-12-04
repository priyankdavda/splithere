<x-layout :title="$group->name">
    @php($activeMembers = $group->members->whereNotNull('user_id')->values())
    <div class="hero mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 position-relative" style="z-index: 1;">
            <div>
                <h1 class="h2 mb-1 text-white">{{ $group->name }}</h1>
                @if ($group->description)
                    <div class="text-hero-muted">{{ $group->description }}</div>
                @endif
                <div class="d-flex align-items-center gap-2 mt-3">
                    <span class="avatar-stack d-inline-flex">
                        @foreach ($activeMembers->take(6) as $member)
                            <x-avatar :name="$member->name" :user="$member->user" :size="30" />
                        @endforeach
                    </span>
                    <span class="small text-hero-muted">{{ $activeMembers->count() }} {{ \Illuminate\Support\Str::plural('person', $activeMembers->count()) }}</span>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('groups.expenses.create', $group) }}" class="btn btn-light text-primary">+ Add expense</a>
                <a href="{{ route('groups.settlements.create', $group) }}" class="btn btn-hero">Record payment</a>
                <div class="dropdown">
                    <button class="btn btn-hero dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">More</button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li><a class="dropdown-item" href="{{ route('groups.activity.index', $group) }}">Activity log</a></li>
                        <li><a class="dropdown-item" href="{{ route('groups.summary', $group) }}">Print summary</a></li>
                        <li><h6 class="dropdown-header">Export CSV</h6></li>
                        <li><a class="dropdown-item" href="{{ route('groups.export', [$group, 'type' => 'expenses']) }}">All expenses</a></li>
                        <li><a class="dropdown-item" href="{{ route('groups.export', [$group, 'type' => 'balances']) }}">Balances</a></li>
                        @if ($isOwner)
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('groups.edit', $group) }}">Edit group</a></li>
                            <li><a class="dropdown-item" href="{{ route('groups.deleted.index', $group) }}">Deleted items</a></li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <nav class="section-nav mb-3 d-print-none" aria-label="Sections">
        <a href="#balances">Balances</a>
        <a href="#who-pays">Who pays whom</a>
        <a href="#expenses">Expenses</a>
        <a href="#payments">Payments</a>
        <a href="#people">People &amp; invite</a>
    </nav>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-tile">
                <div class="stat-label">Total spent</div>
                <div class="stat-value">{{ $group->formatMoney($totalSpent) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-tile">
                <div class="stat-label">Expenses</div>
                <div class="stat-value">{{ $expenseCount }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-tile">
                <div class="stat-label">Members</div>
                <div class="stat-value">{{ $activeMembers->count() }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-tile">
                <div class="stat-label">Still to settle</div>
                <div class="stat-value {{ collect($suggestions)->sum('amount') > 0 ? 'text-warning-emphasis' : 'text-success' }}">{{ $group->formatMoney(collect($suggestions)->sum('amount')) }}</div>
            </div>
        </div>
    </div>

    @if ($myMemberId)
        @php($mine = collect($suggestions)->filter(fn ($row) => $row['from']->id === $myMemberId || $row['to']->id === $myMemberId))
        <div class="card mb-4 balance-card">
            <div class="card-body">
                <div class="fw-bold mb-2">Your balance in this group</div>
                @forelse ($mine as $row)
                    @php($iPay = $row['from']->id === $myMemberId)
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                        <div class="d-flex align-items-center gap-2">
                            <x-avatar :name="$iPay ? $row['to']->name : $row['from']->name" :user="$iPay ? $row['to']->user : $row['from']->user" :size="38" />
                            <div class="lh-sm">
                                @if ($iPay)
                                    <div>You need to pay <strong>{{ $row['to']->name }}</strong></div>
                                @else
                                    <div><strong>{{ $row['from']->name }}</strong> needs to pay you</div>
                                @endif
                                <div class="h5 mb-0 {{ $iPay ? 'text-danger' : 'text-success' }}">{{ $group->formatMoney($row['amount']) }}</div>
                            </div>
                        </div>
                        <a class="btn {{ $iPay ? 'btn-danger' : 'btn-success' }}"
                           href="{{ route('groups.settlements.create', [$group, 'from' => $row['from']->id, 'to' => $row['to']->id, 'amount' => number_format($row['amount'], 2, '.', '')]) }}">
                            {{ $iPay ? 'I paid this' : 'I received this' }}
                        </a>
                    </div>
                @empty
                    <div class="text-success fw-semibold">✅ You are all settled up. You neither owe anyone nor are owed anything.</div>
                @endforelse
                <details class="mt-2">
                    <summary class="small text-muted">How does this work?</summary>
                    <ul class="small text-muted mt-2 mb-0">
                        <li>Add every shared expense, and say who paid and who shared it.</li>
                        <li>The app adds it all up and shows the smallest number of payments that settles everyone.</li>
                        <li>When someone pays someone back, tap <strong>I paid this</strong> or <strong>I received this</strong> so the balance updates.</li>
                    </ul>
                </details>
            </div>
        </div>
    @endif

    @if ($expenseCount === 0)
        <div class="card mb-4">
            <div class="card-body">
                <div class="fw-bold mb-2">Get started in 3 steps</div>
                <ol class="mb-0 ps-3">
                    <li class="mb-1">Invite your friends: copy the <strong>invite link</strong> (right side or below) and send it.</li>
                    <li class="mb-1">Tap <a href="{{ route('groups.expenses.create', $group) }}">+ Add expense</a> whenever someone pays for something.</li>
                    <li>Come back here to see who owes whom, then settle up.</li>
                </ol>
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4" id="balances">
                <div class="card-header">Balances</div>
                <div class="table-responsive">
                    <table class="table table-cards align-middle mb-0">
                        <thead class="table-soft">
                        <tr>
                            <th>Member</th>
                            <th class="text-end">Paid so far</th>
                            <th class="text-end">Should pay</th>
                            <th class="text-end">Paid back</th>
                            <th class="text-end">Balance</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="cell-title text-nowrap">
                                    <span class="d-inline-flex align-items-center gap-2">
                                        <x-avatar :name="$row['member']->name" :user="$row['member']->user" />
                                        <span class="fw-medium">{{ $row['member']->name }}</span>
                                    </span>
                                </td>
                                <td class="text-end" data-label="Paid so far">{{ $group->formatMoney($row['paid']) }}</td>
                                <td class="text-end" data-label="Should pay">{{ $group->formatMoney($row['owed']) }}</td>
                                <td class="text-end" data-label="Paid back">{{ $group->formatMoney($row['sent'] - $row['received']) }}</td>
                                <td class="text-end" data-label="Balance">
                                    @if ($row['balance'] > 0)
                                        <span class="balance-pill is-positive">gets back {{ $group->formatMoney($row['balance']) }}</span>
                                    @elseif ($row['balance'] < 0)
                                        <span class="balance-pill is-negative">owes {{ $group->formatMoney(abs($row['balance'])) }}</span>
                                    @else
                                        <span class="balance-pill is-zero">settled</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Add members to get started.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card mb-4" id="who-pays">
                <div class="card-header">Who pays whom</div>
                <ul class="list-group list-group-flush">
                    @forelse ($suggestions as $suggestion)
                        <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                            <span class="d-inline-flex align-items-center gap-2">
                                <x-avatar :name="$suggestion['from']->name" :user="$suggestion['from']->user" />
                                <strong>{{ $suggestion['from']->name }}</strong>
                                <span class="pay-arrow">pays →</span>
                                <x-avatar :name="$suggestion['to']->name" :user="$suggestion['to']->user" />
                                <strong>{{ $suggestion['to']->name }}</strong>
                                <span class="badge text-bg-warning ms-1">{{ $group->formatMoney($suggestion['amount']) }}</span>
                            </span>
                            <a class="btn btn-sm btn-outline-success"
                               href="{{ route('groups.settlements.create', [$group, 'from' => $suggestion['from']->id, 'to' => $suggestion['to']->id, 'amount' => number_format($suggestion['amount'], 2, '.', '')]) }}">
                                Mark as paid
                            </a>
                        </li>
                    @empty
                        <li class="list-group-item text-success py-3">🎉 Everyone is settled up.</li>
                    @endforelse
                </ul>
            </div>

            @if ($categoryTotals->isNotEmpty() && $totalSpent > 0)
                <div class="card mb-4">
                    <div class="card-header fw-semibold">Spending by category</div>
                    <div class="card-body">
                        @foreach ($categoryTotals as $row)
                            @php($percent = round(((float) $row->total / $totalSpent) * 100))
                            <div class="mb-2">
                                <div class="d-flex justify-content-between small">
                                    <span>{{ $row->label }} <span class="text-muted">({{ $row->expense_count }})</span></span>
                                    <span>{{ $group->formatMoney($row->total) }} · {{ $percent }}%</span>
                                </div>
                                <div class="progress" role="progressbar" aria-label="{{ $row->label }}" aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100" style="height: 8px;">
                                    <div class="progress-bar" style="width: {{ $percent }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($totalSpent > 0)
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header fw-semibold">Who paid how much</div>
                            <div class="card-body">
                                @php($maxPaid = max(1, $rows->max('paid')))
                                @foreach ($rows as $row)
                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between small">
                                            <span>{{ $row['member']->name }}</span>
                                            <span>{{ $group->formatMoney($row['paid']) }}</span>
                                        </div>
                                        <div class="progress" role="progressbar" aria-label="{{ $row['member']->name }} paid" aria-valuenow="{{ round($row['paid']) }}" aria-valuemin="0" aria-valuemax="{{ round($maxPaid) }}" style="height: 8px;">
                                            <div class="progress-bar bg-success" style="width: {{ round($row['paid'] / $maxPaid * 100) }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header fw-semibold">Spending by month</div>
                            <div class="card-body">
                                @php($maxMonth = max(1, $monthlyTotals->max()))
                                @foreach ($monthlyTotals as $month => $total)
                                    <div class="mb-2">
                                        <div class="d-flex justify-content-between small">
                                            <span>{{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('M Y') }}</span>
                                            <span>{{ $group->formatMoney($total) }}</span>
                                        </div>
                                        <div class="progress" role="progressbar" aria-label="{{ $month }}" aria-valuenow="{{ round($total) }}" aria-valuemin="0" aria-valuemax="{{ round($maxMonth) }}" style="height: 8px;">
                                            <div class="progress-bar bg-info" style="width: {{ round($total / $maxMonth * 100) }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card mb-4" id="expenses">
                <div class="card-header">
                    <div class="fw-semibold mb-2">Expenses @if ($isFiltered)<span class="text-muted fw-normal">· showing {{ $expenses->count() }} of {{ $expenseCount }}</span>@endif</div>
                    <form method="GET" action="{{ route('groups.show', $group) }}" class="row g-2">
                        <div class="col-md-5">
                            <input type="search" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Search title or notes" aria-label="Search expenses">
                        </div>
                        <div class="col-6 col-md-2">
                            <select name="category" class="form-select form-select-sm" aria-label="Category">
                                <option value="">All categories</option>
                                @foreach ($categoryOptions as $option)
                                    <option value="{{ $option }}" @selected($filters['category'] === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <select name="paid_by" class="form-select form-select-sm" aria-label="Paid by">
                                <option value="">Anyone</option>
                                @foreach ($group->members->filter(fn ($member) => $member->user_id !== null || $filters['paid_by'] === $member->id) as $member)
                                    <option value="{{ $member->id }}" @selected($filters['paid_by'] === $member->id)>{{ $member->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 d-flex gap-2">
                            <button class="btn btn-sm btn-primary">Filter</button>
                            @if ($isFiltered)
                                <a href="{{ route('groups.show', $group) }}" class="btn btn-sm btn-outline-secondary">Clear</a>
                            @endif
                        </div>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-cards align-middle mb-0">
                        <thead class="table-soft">
                        <tr>
                            <th>Date</th>
                            <th>Expense</th>
                            <th>Paid by</th>
                            <th>Split between</th>
                            <th class="text-end">Amount</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($expenses as $expense)
                            <tr>
                                <td class="text-nowrap small text-muted-sm" data-label="Date">{{ $expense->expense_date->format('d M Y') }}</td>
                                <td class="cell-title">
                                    <div class="d-flex gap-2">
                                    <x-category-icon :category="$expense->category" />
                                    <div>
                                    <a href="{{ route('groups.expenses.show', [$group, $expense]) }}" class="text-decoration-none fw-semibold">{{ $expense->title }}</a>
                                    @if ($expense->receipt_path)
                                        <span title="Has a receipt">📎</span>
                                    @endif
                                    @if ($expense->recurrence)
                                        <span class="badge text-bg-info" title="Repeats {{ $expense->recurrence }}">↻ {{ $expense->recurrence }}</span>
                                    @elseif ($expense->recurring_source_id)
                                        <span class="badge text-bg-light border" title="Added automatically by a repeating expense">↻ auto</span>
                                    @endif
                                    @if ($expense->category)
                                        <span class="badge text-bg-light border">{{ $expense->category }}</span>
                                    @endif
                                    @if ($expense->notes)
                                        <div class="small text-muted">{{ $expense->notes }}</div>
                                    @endif
                                    @if ($expense->isForeignCurrency())
                                        <div class="small text-muted">{{ $expense->original_currency }} {{ number_format((float) $expense->original_amount, 2) }} @ {{ rtrim(rtrim((string) $expense->exchange_rate, '0'), '.') }}</div>
                                    @endif
                                    <div class="small text-muted">
                                        @if ($expense->creator)added by {{ $expense->creator->name }} · @endif
                                        <a href="{{ route('groups.expenses.show', [$group, $expense]) }}" class="text-muted">{{ $expense->comments_count }} {{ \Illuminate\Support\Str::plural('comment', $expense->comments_count) }}</a>
                                    </div>
                                    </div>
                                    </div>
                                </td>
                                <td class="text-nowrap" data-label="Paid by">
                                    <span class="d-inline-flex align-items-center gap-2">
                                        @if ($expense->hasSeveralPayers())
                                            <span class="lh-sm small">
                                                @foreach ($expense->payers as $payer)
                                                    <span class="d-block">{{ $payer->member->name }} <span class="text-muted">{{ $group->formatMoney($payer->amount) }}</span></span>
                                                @endforeach
                                            </span>
                                        @else
                                            <x-avatar :name="$expense->payer->name" :user="$expense->payer->user" :size="26" />{{ $expense->payer->name }}
                                        @endif
                                    </span>
                                </td>
                                <td class="small" data-label="Split">
                                    @foreach ($expense->shares as $share)
                                        <div>
                                            {{ $share->member->name }}: {{ $group->formatMoney($share->amount) }}
                                            @if ($share->weight !== null)
                                                <span class="text-muted">({{ rtrim(rtrim((string) $share->weight, '0'), '.') }}{{ $expense->split_type === 'percent' ? '%' : ' sh' }})</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                @php($myShare = $expense->shares->firstWhere('member_id', $myMemberId))
                                @php($myNet = $myMemberId ? round($expense->paidBy($myMemberId) - (float) ($myShare?->amount ?? 0), 2) : 0)
                                <td class="text-end" data-label="Amount">
                                    <div class="fw-semibold">{{ $group->formatMoney($expense->amount) }}</div>
                                    @if ($myNet > 0)
                                        <div class="small text-success">you get {{ $group->formatMoney($myNet) }}</div>
                                    @elseif ($myNet < 0)
                                        <div class="small text-danger">you owe {{ $group->formatMoney(abs($myNet)) }}</div>
                                    @elseif ($myShare)
                                        <div class="small text-muted">you paid your share</div>
                                    @else
                                        <div class="small text-muted">not involved</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap cell-actions">
                                    @if ($isOwner || $expense->wasCreatedBy(auth()->user()))
                                        <a href="{{ route('groups.expenses.edit', [$group, $expense]) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    @endif
                                    @if ($expense->canBeDeletedBy(auth()->user(), $isOwner))
                                        <form method="POST" action="{{ route('groups.expenses.destroy', [$group, $expense]) }}" class="d-inline"
                                              onsubmit="return confirm('Delete this expense?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">{{ $isFiltered ? 'No expenses match these filters.' : 'No expenses yet.' }}</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card" id="payments">
                <div class="card-header fw-semibold">Payments between members</div>
                <div class="table-responsive">
                    <table class="table table-cards align-middle mb-0">
                        <tbody>
                        @forelse ($settlements as $settlement)
                            <tr>
                                <td class="text-nowrap small text-muted-sm" data-label="Date">{{ $settlement->settled_on->format('d M Y') }}</td>
                                <td class="cell-title">
                                    {{ $settlement->fromMember->name }} paid {{ $settlement->toMember->name }}
                                    @if ($settlement->note)
                                        <div class="small text-muted">{{ $settlement->note }}</div>
                                    @endif
                                    @if ($settlement->creator)
                                        <div class="small text-muted">recorded by {{ $settlement->creator->name }}</div>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold" data-label="Amount">{{ $group->formatMoney($settlement->amount) }}</td>
                                <td class="text-end cell-actions">
                                    @if ($settlement->canBeDeletedBy(auth()->user(), $isOwner))
                                        <form method="POST" action="{{ route('groups.settlements.destroy', [$group, $settlement]) }}"
                                              onsubmit="return confirm('Delete this payment?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="text-center text-muted py-4">No payments recorded yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @if ($isOwner && $joinRequests->isNotEmpty())
                <div class="card mb-4 border border-warning">
                    <div class="card-header">Waiting for your answer <span class="badge text-bg-warning">{{ $joinRequests->count() }}</span></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($joinRequests as $joinRequest)
                            <li class="list-group-item">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <x-avatar :name="$joinRequest->user->name" :user="$joinRequest->user" />
                                    <div class="lh-sm">
                                        <div class="fw-semibold">{{ $joinRequest->user->name }}</div>
                                        <div class="small text-muted">{{ $joinRequest->user->email }}</div>
                                    </div>
                                </div>
                                <div class="d-flex gap-2">
                                    <form method="POST" action="{{ route('groups.join-requests.accept', [$group, $joinRequest]) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-success">Accept</button>
                                    </form>
                                    <form method="POST" action="{{ route('groups.join-requests.decline', [$group, $joinRequest]) }}"
                                          onsubmit="return confirm('Decline {{ e($joinRequest->user->name) }}?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Decline</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="card mb-4" id="people">
                <div class="card-header">People in this group</div>
                <ul class="list-group list-group-flush">
                    @foreach ($group->members as $member)
                        @php($accessUser = $accessUsers->firstWhere('id', $member->user_id))
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <span class="d-inline-flex align-items-center gap-2">
                                <x-avatar :name="$member->name" :user="$member->user" />
                                <span class="lh-sm">
                                    {{ $member->name }}
                                    @if ($member->user_id === auth()->id())<span class="text-muted small">(you)</span>@endif
                                    @if ($accessUser)
                                        <span class="badge {{ $accessUser->pivot->role === 'owner' ? 'text-bg-primary' : 'text-bg-secondary' }}">{{ $accessUser->pivot->role }}</span>
                                        <span class="d-block small text-muted">{{ $accessUser->email }}</span>
                                    @else
                                        <span class="badge text-bg-light border" title="This person left the group; their past expenses stay.">left the group</span>
                                    @endif
                                </span>
                            </span>
                            @if ($isOwner && $accessUser && $accessUser->pivot->role !== 'owner')
                                <form method="POST" action="{{ route('groups.users.destroy', [$group, $accessUser]) }}"
                                      onsubmit="return confirm('Remove {{ e($accessUser->name) }} from the group? Their past expenses stay.')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger text-decoration-none">Remove</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if ($isOwner)
                    <div class="card-body border-top">
                        <form method="POST" action="{{ route('groups.users.store', $group) }}">
                            @csrf
                            <label for="access-email" class="form-label small">Give access by email <span class="text-muted">(they must have registered)</span></label>
                            <div class="input-group">
                                <input type="email" name="email" id="access-email" value="{{ old('email') }}"
                                       class="form-control @error('email') is-invalid @enderror" required>
                                <button class="btn btn-primary">Add</button>
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </form>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card-header">Invite link</div>
                <div class="card-body">
                    @if ($inviteUrl)
                        <p class="small text-muted mb-2">Share this link. Whoever opens it and logs in can ask to join; the group owner decides whether to accept.</p>
                        <input type="text" class="form-control form-control-sm mb-2" id="invite-url" value="{{ $inviteUrl }}" readonly onfocus="this.select()">
                        <button type="button" class="btn btn-sm btn-outline-primary"
                                onclick="navigator.clipboard.writeText(document.getElementById('invite-url').value).then(() => this.textContent = 'Copied!')">Copy link</button>
                        @if ($isOwner)
                            <form method="POST" action="{{ route('groups.invite.store', $group) }}" class="d-inline"
                                  onsubmit="return confirm('The old link will stop working. Make a new one?')">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary">New link</button>
                            </form>
                            <form method="POST" action="{{ route('groups.invite.destroy', $group) }}" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Turn off</button>
                            </form>
                        @endif
                    @else
                        <p class="small text-muted">Create a link and send it to friends. They log in, ask to join, and the owner accepts.</p>
                        <form method="POST" action="{{ route('groups.invite.store', $group) }}">
                            @csrf
                            <button class="btn btn-primary btn-sm">Create invite link</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>


    <a href="{{ route('groups.expenses.create', $group) }}" class="fab d-print-none" aria-label="Add expense" data-label="Add expense"><span aria-hidden="true">+</span></a>
</x-layout>
