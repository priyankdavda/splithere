<x-layout title="Forgot password">
    <div class="auth-wrap"><div class="row justify-content-center w-100">
        <div class="col-md-6 col-lg-4">
            <div class="card">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Forgot your password?</h1>
                    <p class="text-muted small">Enter your email and we will send you a link to choose a new one.</p>
                    <form method="POST" action="{{ route('password.email') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="email" autofocus required
                                   class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary w-100">Send reset link</button>
                    </form>
                    <p class="text-center small mt-3 mb-0"><a href="{{ route('login') }}">Back to log in</a></p>
                </div>
            </div>
        </div>
    </div>
    </div>
</x-layout>
