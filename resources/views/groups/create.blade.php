<x-layout title="New group">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h1 class="h4 mb-3">New group</h1>
                    <form method="POST" action="{{ route('groups.store') }}">
                        @csrf
                        @include('groups._form')
                        <button class="btn btn-primary">Create group</button>
                        <a href="{{ route('groups.index') }}" class="btn btn-link">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
