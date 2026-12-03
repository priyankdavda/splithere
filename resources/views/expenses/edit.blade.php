<x-layout title="Edit expense">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <h1 class="h4 mb-3">Edit expense <small class="text-muted">· {{ $group->name }}</small></h1>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('groups.expenses.update', [$group, $expense]) }}">
                        @csrf
                        @method('PUT')
                        @include('expenses._form')
                        <div class="mt-4">
                            <button class="btn btn-primary">Save changes</button>
                            <a href="{{ route('groups.show', $group) }}" class="btn btn-link">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layout>
