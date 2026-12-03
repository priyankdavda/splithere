<x-layout title="Groups">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-0">Hi {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }} 👋</h1>
            <div class="text-muted">Your groups</div>
        </div>
        <a href="{{ route('groups.create') }}" class="btn btn-primary">+ New group</a>
    </div>

    @if ($groups->isNotEmpty())
        <div class="row g-3 mb-4">
            @foreach ($overall as $currency => $totals)
                <div class="col-md-6">
                    <div class="stat-tile"><div class="d-flex justify-content-between">
                        <div>
                            <div class="text-muted small">You are owed @if (count($overall) > 1)({{ $currency }})@endif</div>
                            <div class="h4 mb-0 text-success">{{ $currency }} {{ number_format($totals['get'], 2) }}</div>
                        </div>
                        <div class="text-end">
                            <div class="text-muted small">You owe</div>
                            <div class="h4 mb-0 text-danger">{{ $currency }} {{ number_format($totals['owe'], 2) }}</div>
                        </div>
                    </div></div>
                </div>
            @endforeach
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
