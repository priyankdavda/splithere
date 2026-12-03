<x-layout title="Add expense">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h1 class="h4 mb-3">Add expense <small class="text-muted">· {{ $group->name }}</small></h1>
                    @if ($members->isEmpty())
                        <div class="alert alert-warning">Add members to the group before adding expenses.</div>
                        <a href="{{ route('groups.show', $group) }}" class="btn btn-primary">Back to group</a>
                    @else
                        <form method="POST" enctype="multipart/form-data" action="{{ route('groups.expenses.store', $group) }}">
                            @csrf
                            @include('expenses._form')
                            <div class="mt-4">
                                <button class="btn btn-primary">Save expense</button>
                                <a href="{{ route('groups.show', $group) }}" class="btn btn-link">Cancel</a>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layout>
