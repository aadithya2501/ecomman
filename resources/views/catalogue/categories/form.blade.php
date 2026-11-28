@extends(\App\Support\Ui\Layout::forRequest())

@section('title', $category->exists ? __('Edit category') : __('Add category'))

@section('content')
    <div class="mx-auto max-w-lg">
        <h2 class="mb-4 text-xl font-semibold tracking-tight" data-page-only>{{ $category->exists ? __('Edit category') : __('Add category') }}</h2>
        <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" class="space-y-5">
            @csrf @businessField
            @if ($category->exists) @method('PUT') @endif
            <x-form.input name="name" :label="__('Name')" :value="$category->name" :placeholder="__('e.g. Fittings')" required maxlength="80" />
            <div class="flex justify-end gap-3">
                <x-button :href="route('categories.index')" variant="secondary" data-modal-close>{{ __('Cancel') }}</x-button>
                <x-button>{{ $category->exists ? __('Save') : __('Add category') }}</x-button>
            </div>
        </form>
    </div>
@endsection
