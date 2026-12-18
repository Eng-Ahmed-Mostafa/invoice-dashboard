@extends('layouts.dashboard')

@section('page-title', 'New product')
@section('page-sub', 'The slug is what appears in the product URL and is generated from the title.')

@section('content')
    <form action="{{ route('dashboard.products.store') }}" method="POST" enctype="multipart/form-data" class="panel">
        @csrf
        <div class="panel__body form">
            <div class="form-grid">
                <x-field name="title" label="Title" :value="old('title')" placeholder="Consulting hour" required />
                <x-field name="slug" label="Slug" :value="old('slug')" placeholder="consulting-hour"
                    hint="Leave as generated unless you need a specific URL." />
                <x-field name="price" type="number" label="Price" :value="old('price')" placeholder="250" min="0" step="0.01" required />
                <x-field name="quantity" type="number" label="Stock" :value="old('quantity')" placeholder="10" min="0" />
                <x-field name="description" type="textarea" label="Description" :value="old('description')" full />
                <x-field name="image" type="file" label="Image" accept="image/*" full hint="Optional. Shown on the product list." />
            </div>

            <div class="form__actions">
                <button type="submit" class="btn btn-primary">Add product</button>
                <a href="{{ route('dashboard.products.index') }}" class="btn btn--ghost">Cancel</a>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        $('#title').on('input', function() {
            let title = $(this).val();
            let slug = title.toLowerCase().replace(/ /g, '-').replace(/[^\w-]+/g, '');
            $('#slug').val(slug);
        });
    </script>
@endpush
