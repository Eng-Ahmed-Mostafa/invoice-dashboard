@extends('layouts.dashboard')

@section('page-title', 'Products')
@section('page-sub', 'What you sell, and what it costs on an invoice line.')

@section('page-actions')
    <a href="{{ route('dashboard.products.create') }}" class="btn btn-primary">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span>New product</span>
    </a>
@endsection

@section('content')
    <section class="panel">
        <div class="table-wrap">
            <table class="table data-table">
                <thead>
                    <tr>
                        <th scope="col" class="num">#</th>
                        <th scope="col" class="hide-sm"></th>
                        <th scope="col" class="col-client">Product</th>
                        <th scope="col" class="amount col-amount">Price</th>
                        <th scope="col" class="hide-sm">Stock</th>
                        <th scope="col" class="hide-sm">Owner</th>
                        <th scope="col" class="actions-cell col-actions"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <th scope="row" class="num">{{ $loop->iteration + $products->firstItem() - 1 }}</th>
                            <td class="hide-sm">
                                @if ($product->image)
                                    <img class="thumb" src="{{ asset('storage/' . $product->image) }}" alt="">
                                @else
                                    <span class="thumb thumb--empty" aria-hidden="true"><i class="fa-regular fa-image"></i></span>
                                @endif
                            </td>
                            <td class="cell-primary cell-inline">
                                <span class="name">{{ $product->title }}</span>
                                <span class="mono cell-secondary">{{ $product->slug }}</span>
                            </td>
                            <td class="amount">${{ number_format($product->price, 2) }}</td>
                            <td class="mono hide-sm">{{ $product->quantity }}</td>
                            <td class="muted hide-sm">{{ $product->user->name ?? '-' }}</td>
                            <td class="actions-cell">
                                <div class="row-actions">
                                    <a href="{{ route('dashboard.products.show', ['product' => $product]) }}" class="btn"
                                       title="View {{ $product->title }}" aria-label="View {{ $product->title }}">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('dashboard.products.edit', ['product' => $product]) }}" class="btn"
                                       title="Edit {{ $product->title }}" aria-label="Edit {{ $product->title }}">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </a>
                                    <button type="button" class="btn btn-danger openDeleteModal"
                                        data-url="{{ route('dashboard.products.destroy', ['product' => $product]) }}"
                                        data-title="Delete product"
                                        data-body="Delete {{ $product->title }}? This cannot be undone from here."
                                        title="Delete {{ $product->title }}" aria-label="Delete {{ $product->title }}">
                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty icon="fa-regular fa-image" title="No products yet"
                                    text="Add a product and it becomes available on every invoice line.">
                                    <a href="{{ route('dashboard.products.create') }}" class="btn btn--ghost">Add a product</a>
                                </x-empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            @include('dashboard.partials.pager', ['paginator' => $products])
        </div>
    </section>

    @include('dashboard.partials.delete-modal')
@endsection
