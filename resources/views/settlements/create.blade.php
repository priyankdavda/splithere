<x-layout title="Record payment">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h1 class="h4 mb-1">Record a payment</h1>
                    <p class="text-muted">When one member pays another back to settle up. · {{ $group->name }}</p>
                    <form method="POST" action="{{ route('groups.settlements.store', $group) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="from_member_id" class="form-label">Paid by</label>
                                <select name="from_member_id" id="from_member_id" class="form-select @error('from_member_id') is-invalid @enderror" required>
                                    <option value="">Select ...</option>
                                    @foreach ($members as $member)
                                        <option value="{{ $member->id }}" @selected((string) old('from_member_id', request('from')) === (string) $member->id)>{{ $member->name }}</option>
                                    @endforeach
                                </select>
                                @error('from_member_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="to_member_id" class="form-label">Paid to</label>
                                <select name="to_member_id" id="to_member_id" class="form-select @error('to_member_id') is-invalid @enderror" required>
                                    <option value="">Select ...</option>
                                    @foreach ($members as $member)
                                        <option value="{{ $member->id }}" @selected((string) old('to_member_id', request('to')) === (string) $member->id)>{{ $member->name }}</option>
                                    @endforeach
                                </select>
                                @error('to_member_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="amount" class="form-label">Amount ({{ $group->currency }})</label>
                                <input type="number" step="0.01" min="0.01" name="amount" id="amount" value="{{ old('amount', request('amount')) }}"
                                       class="form-control @error('amount') is-invalid @enderror" required>
                                @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="settled_on" class="form-label">Date</label>
                                <input type="date" name="settled_on" id="settled_on" value="{{ old('settled_on', now()->toDateString()) }}"
                                       class="form-control @error('settled_on') is-invalid @enderror" required>
                                @error('settled_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="note" class="form-label">Note <span class="text-muted">(optional)</span></label>
                                <input type="text" name="note" id="note" value="{{ old('note') }}" placeholder="UPI, cash ..."
                                       class="form-control @error('note') is-invalid @enderror">
                                @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="mt-4">
                            <button class="btn btn-primary">Save payment</button>
                            <a href="{{ route('groups.show', $group) }}" class="btn btn-link">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
