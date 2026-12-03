<x-layout title="Log in">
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
                    <h1 class="h4 mb-3">Log in</h1>
                    <form method="POST" action="{{ route('login') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email" autofocus required
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" name="password" id="password" autocomplete="current-password" required
                                   class="form-control @error('password') is-invalid @enderror">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                            <label class="form-check-label" for="remember">Keep me logged in</label>
                        </div>
                        <button class="btn btn-primary w-100">Log in</button>
                    </form>
                    <p class="text-center small mt-3 mb-1"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
                    <p class="text-center small mb-0">New here? <a href="{{ route('register') }}">Create an account</a></p>
                </div>
            </div>
        </div>
    </div>
    </div>
</x-layout>
