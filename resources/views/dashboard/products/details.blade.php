@extends('layouts.dashboard')

@section('page-title', $product->title)
@section('page-sub', 'Product details')

@section('page-actions')
    <a href="{{ route('dashboard.products.edit', ['product' => $product]) }}" class="btn btn--ghost">
        <i class="fa-solid fa-pen" aria-hidden="true"></i>
        <span>Edit product</span>
    </a>
@endsection

@section('content')
    <div class="detail">
        <section class="panel">
            <header class="panel__head">
                <h2 class="panel__title">Description</h2>
            </header>
            <div class="panel__body">
                <p class="page__sub" style="margin:0">
                    {{ $product->description ?: 'No description yet.' }}
                </p>
            </div>
        </section>

        <aside class="detail-side">
            <section class="panel">
                <header class="panel__head">
                    <h2 class="panel__title">Product</h2>
                </header>
                <div class="panel__body">
                    @if ($product->image)
                        <img src="{{ asset('storage/' . $product->image) }}" alt=""
                             style="width:100%;max-height:220px;object-fit:cover;border-radius:10px;margin-bottom:16px">
                    @endif
                    <div class="detail-grid" style="grid-template-columns: 1fr">
                        <div class="detail-item">
                            <p class="detail-item__label">Price</p>
                            <p class="detail-item__value">${{ number_format($product->price, 2) }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Stock</p>
                            <p class="detail-item__value">{{ $product->quantity }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Slug</p>
                            <p class="detail-item__value mono">{{ $product->slug }}</p>
                        </div>
                        <div class="detail-item">
                            <p class="detail-item__label">Owner</p>
                            <p class="detail-item__value">{{ $product->user->name ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </aside>
    </div>
@endsection
