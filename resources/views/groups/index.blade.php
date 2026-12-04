<x-layout title="Groups">
    @php
        $settledCount = $groups->filter(fn ($group): bool => abs($group->my_balance) < 0.005)->count();
        $settledPercent = $groups->isEmpty() ? 0 : (int) round($settledCount / $groups->count() * 100);
    @endphp

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card h-100 greet-card">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="text-muted" data-greeting>Hello,</div>
                            <h1 class="display-name mb-1">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h1>
                            <div class="text-muted">Split smart. Settle up easy.</div>
                        </div>
                        <span class="time-chip" data-clock>--:--</span>
                    </div>
                    <svg class="greet-wave" viewBox="0 0 400 70" preserveAspectRatio="none" aria-hidden="true">
                        <defs><linearGradient id="wave" x1="0" x2="1"><stop offset="0" stop-color="#3b82f6" stop-opacity="0"/><stop offset=".5" stop-color="#60a5fa"/><stop offset="1" stop-color="#a78bfa"/></linearGradient></defs>
                        <path d="M0 55 C40 40 60 62 100 48 S160 14 200 30 S260 56 300 34 S370 10 400 18" fill="none" stroke="url(#wave)" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="fw-bold" data-date>&nbsp;</div>
                        <div class="text-muted" data-weekday>&nbsp;</div>
                    </div>
                    <div class="d-flex align-items-center justify-content-between gap-2 mt-3">
                        <div class="text-muted small">{{ $groups->count() }} {{ \Illuminate\Support\Str::plural('group', $groups->count()) }}</div>
                        <a href="{{ route('groups.create') }}" class="btn btn-primary btn-sm">+ New group</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($groups->isNotEmpty())
        <div class="row g-3 mb-4">
            <div class="col-lg-8">
                <div class="row g-3 h-100">
                    @foreach ($overall as $currency => $totals)
                        <div class="{{ count($overall) > 1 ? 'col-12' : 'col-sm-6' }}">
                            <div class="stat-tile">
                                <div class="text-muted small">You are owed @if (count($overall) > 1)({{ $currency }})@endif</div>
                                <div class="h3 mb-0 text-success">{{ $currency }} {{ number_format($totals['get'], 2) }}</div>
                            </div>
                        </div>
                        <div class="{{ count($overall) > 1 ? 'col-12' : 'col-sm-6' }}">
                            <div class="stat-tile">
                                <div class="text-muted small">You owe @if (count($overall) > 1)({{ $currency }})@endif</div>
                                <div class="h3 mb-0 text-danger">{{ $currency }} {{ number_format($totals['owe'], 2) }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <div class="fw-bold">Settled up</div>
                            <div class="text-muted small">{{ $settledCount }} of {{ $groups->count() }} {{ \Illuminate\Support\Str::plural('group', $groups->count()) }}</div>
                        </div>
                        <div class="ring" style="--p: {{ $settledPercent }}" role="img" aria-label="{{ $settledPercent }} percent of your groups are settled"><span>{{ $settledPercent }}%</span></div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @forelse ($groups as $group)
        @if ($loop->first)
            <div class="row g-3">
        @endif
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('groups.show', $group) }}" class="text-decoration-none">
                <div class="card h-100 group-card">
                    @php($hue = crc32(mb_strtolower($group->name)) % 360)
                    <div class="group-card-accent" style="background: linear-gradient(90deg, hsl({{ $hue }}, 75%, 55%), hsl({{ ($hue + 60) % 360 }}, 75%, 55%));"></div>
                    <div class="card-body">
                        <h2 class="h5 card-title text-body">{{ $group->name }}
                            @if ($group->pivot->role === 'owner' && $group->pending_requests_count > 0)
                                <span class="badge text-bg-warning align-middle">{{ $group->pending_requests_count }} waiting</span>
                            @endif
                        </h2>
                        @if ($group->description)
                            <p class="card-text text-muted small">{{ $group->description }}</p>
                        @endif
                        <div class="d-flex justify-content-between align-items-center text-body">
                            <span class="avatar-stack d-inline-flex">
                                @foreach ($group->members->take(5) as $member)
                                    <x-avatar :name="$member->name" :user="$member->user" :size="28" />
                                @endforeach
                            </span>
                            <span class="small text-muted">{{ $group->members_count }} members · {{ $group->expenses_count }} expenses</span>
                        </div>
                    </div>
                    <div class="card-footer fw-semibold text-body d-flex justify-content-between">
                        <span>Total: {{ $group->formatMoney($group->expenses_sum_amount ?? 0) }}</span>
                        @if ($group->my_balance > 0)
                            <span class="text-success">you get {{ $group->formatMoney($group->my_balance) }}</span>
                        @elseif ($group->my_balance < 0)
                            <span class="text-danger">you owe {{ $group->formatMoney(abs($group->my_balance)) }}</span>
                        @else
                            <span class="text-muted">settled</span>
                        @endif
                    </div>
                </div>
            </a>
        </div>
        @if ($loop->last)
            </div>
        @endif
    @empty
        <div class="card">
            <div class="card-body text-center py-5">
                <div style="font-size: 3rem;">🧳</div>
                <p class="lead mb-3">No groups yet. Create one for your next trip or flat.</p>
                <a href="{{ route('groups.create') }}" class="btn btn-primary">Create your first group</a>
            </div>
        </div>
    @endforelse
</x-layout>
