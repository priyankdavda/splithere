<x-layout title="Edit group">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card mb-3">
                <div class="card-body">
                    <h1 class="h4 mb-3">Edit group</h1>
                    <form method="POST" action="{{ route('groups.update', $group) }}">
                        @csrf
                        @method('PUT')
                        @include('groups._form')
                        <button class="btn btn-primary">Save changes</button>
                        <a href="{{ route('groups.show', $group) }}" class="btn btn-link">Cancel</a>
                    </form>
                </div>
            </div>
            <div class="card border-danger shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-danger">Delete group</h2>
                    <p class="small text-muted">This permanently deletes the group with all its expenses, payments and log.</p>
                    <form method="POST" action="{{ route('groups.destroy', $group) }}"
                          onsubmit="return confirm('Delete this group and everything in it?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm">Delete group</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
