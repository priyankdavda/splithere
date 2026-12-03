@php($group = $group ?? null)
<div class="mb-3">
    <label for="name" class="form-label">Group name</label>
    <input type="text" name="name" id="name" value="{{ old('name', $group?->name) }}" placeholder="Goa Trip, Flat 302 ..."
           class="form-control @error('name') is-invalid @enderror" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label for="description" class="form-label">Description <span class="text-muted">(optional)</span></label>
    <textarea name="description" id="description" rows="2"
              class="form-control @error('description') is-invalid @enderror">{{ old('description', $group?->description) }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label for="currency" class="form-label">Currency symbol</label>
    <input type="text" name="currency" id="currency" value="{{ old('currency', $group?->currency ?? '₹') }}" maxlength="8"
           class="form-control @error('currency') is-invalid @enderror">
    @error('currency')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
