<x-layout title="Register">
    <div class="auth-wrap">
    <div class="row justify-content-center g-4 w-100">
        <div class="col-lg-5 d-none d-lg-block">
            <div class="auth-aside">
                <span class="brand-mark bg-white text-primary mb-3" style="background: rgba(255,255,255,.2);">S</span>
                <h2 class="h3 text-white mb-3">Split bills, not friendships.</h2>
                <ul>
                    <li>Trips, flats and dinners in one place</li>
                    <li>Equal, exact, percentage or share-based splits</li>
                    <li>Instantly see who pays whom, in the fewest payments</li>
                    <li>Receipts, comments and a full activity log</li>
                </ul>
            </div>
        </div>
        <div class="col-md-8 col-lg-5 col-xl-4">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Create your account</h1>
                    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label">Name</label>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" autocomplete="name" autofocus required
                                   class="form-control @error('name') is-invalid @enderror">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email" required
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Mobile number</label>
                            <input type="tel" inputmode="tel" name="phone" id="phone" value="{{ old('phone') }}" autocomplete="tel" required placeholder="98765 43210"
                                   class="form-control @error('phone') is-invalid @enderror">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" name="password" id="password" autocomplete="new-password" required
                                   class="form-control @error('password') is-invalid @enderror">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">At least 6 characters (digits are fine).</div>
                        </div>
                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Confirm password</label>
                            <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password" required class="form-control">
                        </div>
                        <div class="mb-3">
                            <label for="photo" class="form-label">Photo <span class="text-muted">(optional)</span></label>
                            <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp"
                                   class="form-control @error('photo') is-invalid @enderror">
                            @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary w-100">Register</button>
                    </form>
                    <p class="text-center small mt-3 mb-0">Already registered? <a href="{{ route('login') }}">Log in</a></p>
                </div>
            </div>
        </div>
    </div>
    </div>
</x-layout>
