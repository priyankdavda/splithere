<x-layout title="Activity log">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Activity log <small class="text-muted">· {{ $group->name }}</small></h1>
        <a href="{{ route('groups.show', $group) }}" class="btn btn-outline-secondary">Back to group</a>
    </div>

    <div class="card">
        <ul class="list-group list-group-flush">
            @forelse ($logs as $log)
                <li class="list-group-item">
                    <div class="d-flex flex-column flex-sm-row justify-content-between gap-1 gap-sm-3">
                        <div>
                            <span class="badge text-bg-secondary me-2">{{ $log->action }}</span>{{ $log->description }}
                            @if ($log->user)
                                <span class="text-muted small">· by {{ $log->user->name }}</span>
                            @endif
                        </div>
                        <div class="text-muted small text-nowrap">{{ $log->created_at->format('d M Y, h:i A') }}</div>
                    </div>
                    @if ($log->properties)
                        <details class="mt-1">
                            <summary class="small text-muted">Details</summary>
                            <pre class="small bg-body-tertiary p-2 rounded mb-0">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                        </details>
                    @endif
                </li>
            @empty
                <li class="list-group-item text-center text-muted py-4">Nothing has happened yet.</li>
            @endforelse
        </ul>
    </div>

    <div class="mt-3">{{ $logs->links() }}</div>
</x-layout>
