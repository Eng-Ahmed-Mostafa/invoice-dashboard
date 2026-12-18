@extends('layouts.dashboard')

@section('page-title', 'Edit product')
@section('page-sub', $product->title)

@section('content')
    <form action="{{ route('dashboard.products.update', ['product' => $product]) }}" method="POST"
        enctype="multipart/form-data" class="panel">
        @method('PUT')
        @csrf
        <div class="panel__body form">
            <div class="form-grid">
                <x-field name="title" label="Title" :value="$product->title" required />
                <x-field name="slug" label="Slug" :value="$product->slug" />
                <x-field name="price" type="number" label="Price" :value="$product->price" min="0" step="0.01" required />
                <x-field name="quantity" type="number" label="Stock" :value="$product->quantity" min="0" />
                <x-field name="description" type="textarea" label="Description" :value="$product->description" full />
                <div class="field field--full">
                    <span class="field__label">Current image</span>
                    <div class="d-flex align-items-center gap-2">
                        @if ($product->image)
                            <img class="thumb" src="{{ asset('storage/' . $product->image) }}" alt="">
                            <span class="field__hint">Upload a new file to replace it.</span>
                        @else
                            <span class="thumb thumb--empty" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                            <span class="field__hint">No image yet.</span>
                        @endif
                    </div>
                </div>
                <x-field name="image" type="file" label="Replace image" accept="image/*" full />
            </div>

            <div class="form__actions">
                <button type="submit" class="btn btn-primary">Save changes</button>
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
