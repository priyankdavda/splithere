<x-layout :title="$expense->title">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <h1 class="h4 mb-1">{{ $expense->title }}</h1>
                            <div class="text-muted small">
                                {{ $expense->expense_date->format('d M Y') }} · paid by {{ $expense->payersLabel() }}
                                @if ($expense->category) · {{ $expense->category }} @endif
                            </div>
                        </div>
                        <div class="h4 mb-0">{{ $group->formatMoney($expense->amount) }}</div>
                    </div>

                    @if ($expense->isForeignCurrency())
                        <div class="small text-muted mt-1">
                            Paid as {{ $expense->original_currency }} {{ number_format((float) $expense->original_amount, 2) }}
                            at 1 {{ $expense->original_currency }} = {{ $group->currency }} {{ rtrim(rtrim((string) $expense->exchange_rate, '0'), '.') }}
                        </div>
                    @endif
                    @if ($expense->isRecurring())
                        <div class="mt-2"><span class="badge text-bg-info">Repeats {{ $expense->recurrence === 'weekly' ? 'every week' : 'every month' }} · next {{ $expense->next_run_on->format('d M Y') }}</span></div>
                    @elseif ($expense->source)
                        <div class="mt-2"><span class="badge text-bg-light border">Repeated from "{{ $expense->source->title }}"</span></div>
                    @endif
                    @if ($expense->notes)
                        <p class="mt-3 mb-0">{{ $expense->notes }}</p>
                    @endif
                    @if ($expense->creator)
                        <div class="small text-muted mt-2">added by {{ $expense->creator->name }}</div>
                    @endif

                    <h2 class="h6 mt-4">Split ({{ $expense->split_type }})</h2>
                    <ul class="list-group list-group-flush mb-3">
                        @foreach ($expense->shares as $share)
                            <li class="list-group-item d-flex justify-content-between px-0">
                                <span>{{ $share->member->name }}</span>
                                <span>{{ $group->formatMoney($share->amount) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    @if ($expense->receipt_path)
                        @php($isPdf = str_ends_with(strtolower($expense->receipt_path), '.pdf'))
                        <h2 class="h6">Receipt</h2>
                        @if ($isPdf)
                            <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="{{ route('groups.expenses.receipt', [$group, $expense]) }}">Open PDF receipt</a>
                        @else
                            <a target="_blank" rel="noopener" href="{{ route('groups.expenses.receipt', [$group, $expense]) }}">
                                <img src="{{ route('groups.expenses.receipt', [$group, $expense]) }}" alt="Receipt for {{ $expense->title }}" class="img-fluid rounded border" style="max-height: 420px;">
                            </a>
                        @endif
                    @endif

                    <div class="mt-4 d-flex gap-2">
                        <a href="{{ route('groups.show', $group) }}" class="btn btn-outline-secondary btn-sm">Back to group</a>
                        @if ($isOwner || $expense->wasCreatedBy(auth()->user()))
                            <a href="{{ route('groups.expenses.edit', [$group, $expense]) }}" class="btn btn-outline-primary btn-sm">Edit</a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header fw-semibold">Comments ({{ $expense->comments->count() }})</div>
                <ul class="list-group list-group-flush">
                    @forelse ($expense->comments as $comment)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span class="small"><strong>{{ $comment->user?->name ?? 'Someone' }}</strong> <span class="text-muted">· {{ $comment->created_at->diffForHumans() }}</span></span>
                                @if ($isOwner || $comment->user_id === auth()->id())
                                    <form method="POST" action="{{ route('groups.expenses.comments.destroy', [$group, $expense, $comment]) }}"
                                          onsubmit="return confirm('Delete this comment?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger text-decoration-none p-0">Delete</button>
                                    </form>
                                @endif
                            </div>
                            <div style="white-space: pre-line;">{{ $comment->body }}</div>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">No comments yet. Ask or note something about this expense.</li>
                    @endforelse
                </ul>
                <div class="card-body border-top">
                    <form method="POST" action="{{ route('groups.expenses.comments.store', [$group, $expense]) }}">
                        @csrf
                        <textarea name="body" rows="2" maxlength="1000" placeholder="Write a comment ..." required
                                  class="form-control @error('body') is-invalid @enderror">{{ old('body') }}</textarea>
                        @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <button class="btn btn-primary btn-sm mt-2">Post comment</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
