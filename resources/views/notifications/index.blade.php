<x-layout title="Notifications">
    <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
        <h1 class="h3 mb-0">Notifications</h1>
        @if (auth()->user()->unreadNotifications()->exists())
            <form method="POST" action="{{ route('notifications.read-all') }}" class="m-0">
                @csrf
                <button class="btn btn-outline-secondary btn-sm">Mark all as read</button>
            </form>
        @endif
    </div>

    <div class="card">
        <div class="bell-list bell-list-page">
            @forelse ($notifications as $notification)
                <a href="{{ route('notifications.open', $notification->id) }}" class="bell-item {{ $notification->read_at ? '' : 'is-unread' }}">
                    <span class="bell-icon">{{ $notification->data['icon'] ?? '🔔' }}</span>
                    <span class="bell-text">
                        <span class="d-block fw-semibold">{{ $notification->data['title'] ?? '' }}</span>
                        <span class="d-block text-muted">{{ $notification->data['body'] ?? '' }}</span>
                        <span class="d-block small text-muted">{{ $notification->created_at->diffForHumans() }}</span>
                    </span>
                </a>
            @empty
                <div class="text-center text-muted py-5 px-3">
                    <div style="font-size: 2.5rem;">🔔</div>
                    Nothing yet. New expenses, payments and join requests will show up here.
                </div>
            @endforelse
        </div>
    </div>

    <div class="mt-3">{{ $notifications->links() }}</div>
</x-layout>
