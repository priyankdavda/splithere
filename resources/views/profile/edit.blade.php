<x-layout title="My profile">
    <div class="row justify-content-center g-4">
        <div class="col-lg-6">
            <div class="card mb-4">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">My profile</h1>
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <x-avatar :name="$user->name" :user="$user" :size="72" />
                            <div class="flex-grow-1">
                                <label for="photo" class="form-label mb-1">Photo <span class="text-muted">(optional, JPG/PNG/WebP, max 2 MB)</span></label>
                                <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp"
                                       class="form-control form-control-sm @error('photo') is-invalid @enderror">
                                @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @if ($user->photo_path)
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" name="remove_photo" id="remove_photo" value="1">
                                        <label class="form-check-label small" for="remove_photo">Remove my photo</label>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required
                                   class="form-control @error('name') is-invalid @enderror">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">This is the name your friends see in groups.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Mobile number</label>
                            <input type="tel" inputmode="tel" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" autocomplete="tel" required placeholder="98765 43210"
                                   class="form-control @error('phone') is-invalid @enderror">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary">Save profile</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h5 mb-3">Change password</h2>
                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current password</label>
                            <input type="password" name="current_password" id="current_password" autocomplete="current-password" required
                                   class="form-control @error('current_password') is-invalid @enderror">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">New password</label>
                            <input type="password" name="password" id="password" autocomplete="new-password" required
                                   class="form-control @error('password') is-invalid @enderror">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Confirm new password</label>
                            <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" required class="form-control">
                        </div>
                        <button class="btn btn-outline-primary">Change password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
