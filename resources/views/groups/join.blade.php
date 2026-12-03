<x-layout :title="'Join '.$group->name">
    <div class="auth-wrap">
        <div class="row justify-content-center w-100">
            <div class="col-md-8 col-lg-5">
                <div class="card">
                    <div class="card-body p-4 text-center">
                        <span class="brand-mark mb-3" style="width: 3rem; height: 3rem; font-size: 1.3rem;">{{ mb_strtoupper(mb_substr($group->name, 0, 1)) }}</span>
                        <h1 class="h4 mb-1">Join "{{ $group->name }}"</h1>
                        @if ($group->description)
                            <p class="text-muted small mb-2">{{ $group->description }}</p>
                        @endif
                        @if ($owner)
                            <p class="small text-muted">Group owner: <strong>{{ $owner->name }}</strong></p>
                        @endif

                        <p class="mb-3">You are signed in as <strong>{{ auth()->user()->name }}</strong>.</p>

                        @if (! $joinRequest)
                            <p class="text-muted small">The group owner has to accept you before you can see the expenses.</p>
                            <form method="POST" action="{{ route('groups.join.store', $token) }}">
                                @csrf
                                <button class="btn btn-primary w-100">Ask to join</button>
                            </form>
                        @elseif ($joinRequest->isPending())
                            <div class="alert alert-info mb-0">⏳ Your request is sent. You will get in as soon as the owner accepts it. Open this link again later to check.</div>
                        @else
                            <div class="alert alert-danger mb-0">The owner declined your request to join this group.</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layout>
