@php
    $unread = auth()->user()->unreadNotifications()->count();
    $recent = auth()->user()->notifications()->limit(8)->get();
@endphp
<div class="dropdown">
    <button class="btn btn-sm btn-outline-secondary position-relative" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications{{ $unread ? ' ('.$unread.' new)' : '' }}">
        🔔
        @if ($unread > 0)
            <span class="bell-count">{{ $unread > 9 ? '9+' : $unread }}</span>
        @endif
    </button>
    <div class="dropdown-menu dropdown-menu-end shadow p-0 bell-menu">
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
            <strong>Notifications</strong>
            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}" class="m-0">
                    @csrf
                    <button class="btn btn-link btn-sm p-0 text-decoration-none">Mark all read</button>
                </form>
            @endif
        </div>
        <div class="bell-list">
            @forelse ($recent as $notification)
                <a href="{{ route('notifications.open', $notification->id) }}" class="bell-item {{ $notification->read_at ? '' : 'is-unread' }}">
                    <span class="bell-icon">{{ $notification->data['icon'] ?? '🔔' }}</span>
                    <span class="bell-text">
                        <span class="d-block fw-semibold">{{ $notification->data['title'] ?? '' }}</span>
                        <span class="d-block small text-muted">{{ $notification->data['body'] ?? '' }}</span>
                        <span class="d-block small text-muted">{{ $notification->created_at->diffForHumans() }}</span>
                    </span>
                </a>
            @empty
                <div class="text-center text-muted small py-4 px-3">Nothing yet. You will see new expenses, payments and join requests here.</div>
            @endforelse
        </div>
        <a href="{{ route('notifications.index') }}" class="d-block text-center small py-2 border-top text-decoration-none">See all</a>
    </div>
</div>
