@extends('layouts.dashboard')

@section('page-title', 'Edit invoice ' . $invoice->invoice_number)
@section('page-sub', $invoice->client->username ?? 'Deleted client')

@section('content')
    @if (session('warning'))
        <div class="flash flash--bad" role="alert">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ session('warning') }}</span>
        </div>
    @endif

    <form id="invoiceForm" action="{{ route('dashboard.invoices.update', ['invoice' => $invoice->id]) }}" method="POST" class="panel">
        @method('PUT')
        @csrf
        <div class="panel__body form">
            <div class="form-grid form-grid--3">
                <x-field name="invoice_number" label="Invoice number" :value="old('invoice_number', $invoice->invoice_number)" placeholder="20260042" required />
                <x-field name="invoice_date" type="date" label="Issued" :value="old('invoice_date', $invoice->invoice_date?->toDateString())" required />
                <x-field name="due_date" type="date" label="Due" :value="old('due_date', $invoice->due_date?->toDateString())" required />
                <div class="field">
                    <label class="field__label" for="client_id">Client<span class="field__req" aria-hidden="true">*</span></label>
                    <select class="form-select @error('client_id') is-invalid @enderror" name="client_id" id="client_id" required @if ($errors->has('client_id')) aria-describedby="client_id-error" @endif>
                        <option value="">Select a client</option>
                        @foreach ($clients as $client)
                            <option value="{{ $client->id }}" @selected(old('client_id', $invoice->client_id) == $client->id) data-terms="{{ $client->payment_terms }}">{{ $client->username }}</option>
                        @endforeach
                    </select>
                    @error('client_id')
                        <p class="field__error" id="client_id-error"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span>{{ $message }}</span></p>
                    @enderror
                </div>
            </div>

            <div>
                <div class="d-flex align-items-center justify-content-between gap-3 mb-2">
                    <div>
                        <p class="form-section__title">Line items</p>
                        <p class="form-section__sub">Products come from your own catalogue only.</p>
                    </div>
                    <button type="button" class="btn btn--ghost" data-bs-toggle="modal" data-bs-target="#addProductModal">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Add product</span>
                    </button>
                </div>

                @error('products_json')
                    <p class="field__error" id="products_json-error" role="alert">
                        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                        <span>{{ $message }}</span>
                    </p>
                @enderror

                <div class="table-wrap">
                    <table class="line-items">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Product</th>
                                <th class="hide-sm">Base price</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="tbody"></tbody>
                    </table>
                </div>

                <div class="totals">
                    <span class="totals__label">Total</span>
                    <span class="totals__value">$<span id="totalAmountValue">0.00</span></span>
                </div>
            </div>

            <input type="hidden" name="products_json" id="products_json">

            <div class="form__actions">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <a href="{{ route('dashboard.invoices.show', $invoice->id) }}" class="btn btn--ghost">Cancel</a>
            </div>
        </div>
    </form>

    <div class="modal" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addProductModalLabel">Add a product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formAddProduct">
                    <div class="modal-body">
                        @if ($products->isEmpty())
                            <x-empty icon="fa-regular fa-image" title="No products yet"
                                text="An invoice line comes from your product catalogue, and it is empty.">
                                <a href="{{ route('dashboard.products.create') }}" class="btn btn--ghost">Add a product</a>
                            </x-empty>
                        @else
                        <div class="form-grid">
                            <div class="field field--full">
                                <label class="field__label" for="productSelect">Product</label>
                                <input list="productInput" id="productSelect" class="form-control" autocomplete="off">
                                <datalist id="productInput">
                                    @foreach ($products as $product)
                                        <option value="{{ $product->title }}" data-list="{{ $product->id }}"
                                            data-price="{{ $product->price }}" data-base-quantity="{{ $product->quantity }}">
                                    @endforeach
                                </datalist>
                                <p class="field__hint" id="priceDisplay">Base price shows once you pick a product.</p>
                            </div>
                            <div class="field">
                                <label class="field__label" for="priceInput">Price</label>
                                <input id="priceInput" type="text" class="form-control" inputmode="decimal">
                            </div>
                            <div class="field">
                                <label class="field__label" for="quantityInput">Quantity</label>
                                <input id="quantityInput" type="number" value="1" min="1" class="form-control">
                            </div>
                            <div class="field field--full">
                                <label class="field__label" for="descriptionInput">Description</label>
                                <textarea id="descriptionInput" rows="3" class="form-control"></textarea>
                            </div>
                            <p class="field__error d-none" id="productPickerError" role="alert">
                                <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
                                <span></span>
                            </p>
                        </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        @unless ($products->isEmpty())
                            <button type="submit" class="btn btn-primary">Add to invoice</button>
                        @endunless
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            let selectedProducts = @json($selectedProducts ?? []);

            // Money is grouped the way the rest of the app prints it ($1,281.48), so the
            // total on the form matches the total on the invoice it saves.
            const amount = (value) => Number(value || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
            const money = (value) => '$' + amount(value);
            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;',
            }[c]));

            function showProductError(message) {
                $('#productPickerError span').text(message);
                $('#productPickerError').removeClass('d-none');
            }

            function clearProductError() {
                $('#productPickerError').addClass('d-none');
            }

            function closeProductModal() {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('addProductModal')).hide();
            }

            // show the base price of the picked product
            $(document).on('change keyup', '#productSelect', function() {
                let value = $(this).val();
                clearProductError();
                if (value === "") {
                    $('#priceDisplay').text('Base price shows once you pick a product.');
                    return;
                }
                let option = $('#productInput option[value="' + value + '"]');
                let price = option.data('price');
                let baseQuantity = option.data('base-quantity');

                // Text that does not match a product is not a product yet; do not
                // pretend its base price is zero.
                if (price === undefined) {
                    $('#priceDisplay').text('Base price shows once you pick a product.');
                    return;
                }

                $('#quantityInput').attr('max', baseQuantity);
                $('#priceDisplay').text('Base price ' + money(price));
            });

            $(document).on('submit', '#formAddProduct', function(e) {
                e.preventDefault();

                let value = $('#productSelect').val();
                let option = $('#productInput option[value="' + value + '"]');
                let basePrice = option.data('price');
                let id = option.data('list');
                let baseQuantity = option.data('base-quantity');

                if (!id) {
                    showProductError('Pick a product from the list: start typing its name and choose it from the suggestions.');
                    return;
                }

                if (baseQuantity !== undefined && Number($('#quantityInput').val()) > Number(baseQuantity)) {
                    showProductError('Only ' + baseQuantity + ' of ' + value + ' in stock.');
                    return;
                }

                clearProductError();

                selectedProducts[id] = {
                    product_id: id,
                    title: value,
                    basePrice: basePrice,
                    price: $('#priceInput').val() || basePrice,
                    description: $('#descriptionInput').val(),
                    quantity: $('#quantityInput').val(),
                    baseQuantity: baseQuantity,
                };

                closeProductModal();
                $('#productSelect').val('');
                $('#priceDisplay').text('Base price shows once you pick a product.');
                $('#descriptionInput').val('');
                $('#priceInput').val('');
                $('#quantityInput').val('1');

                renderProducts();
            });

            function renderProducts() {
                let rows = '';
                for (let key in selectedProducts) {
                    let product = selectedProducts[key];
                    rows += `
                        <tr>
                            <td class="num">${Object.keys(selectedProducts).indexOf(key) + 1}</td>
                            <td>${escapeHtml(product.title)}</td>
                            <td class="hide-sm">${money(product.basePrice)}</td>
                            <td>${money(product.price)}</td>
                            <td class="qty"><input min="1" max="${product.baseQuantity}" class="form-control quantityEditInput" type="number" value="${Number(product.quantity)}" data-id="${key}" aria-label="Quantity"></td>
                            <td>
                                <div class="row-actions">
                                    <button type="button" class="btn btn-danger removeProduct" data-id="${key}" aria-label="Remove product">
                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                }

                if (!rows) {
                    rows = '<tr class="line-items__empty"><td colspan="6">No products on this invoice yet.</td></tr>';
                }

                $('#tbody').html(rows);
                calculateTotal();
            }

            $(document).on('click', '.removeProduct', function() {
                delete selectedProducts[$(this).data('id')];
                renderProducts();
            });

            $(document).on('change', '.quantityEditInput', function() {
                let id = $(this).data('id');
                selectedProducts[id].quantity = $(this).val();
                calculateTotal();
            });

            function calculateTotal() {
                let products = [];
                for (let id in selectedProducts) {
                    products.push(selectedProducts[id]);
                }
                $('#products_json').val(JSON.stringify(products));

                let total = 0;
                for (let id in selectedProducts) {
                    let price = parseFloat(selectedProducts[id].price) || selectedProducts[id].basePrice;
                    let quantity = parseInt(selectedProducts[id].quantity);
                    total += price * quantity;
                }
                $('#totalAmountValue').text(amount(total));
            }

            // The due date is the issue date plus the client's payment terms, filled
            // in for him. Once he types his own due date, nothing here moves it again.
            let dueOverridden = false;
            const terms = () => {
                let value = $('#client_id option:selected').data('terms');
                return value === undefined || value === '' ? 30 : Number(value);
            };
            const addDays = (value, days) => {
                let date = new Date(value + 'T00:00:00');
                if (isNaN(date.getTime())) return '';
                date.setDate(date.getDate() + days);
                return [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
            };
            function syncDueDate() {
                if (dueOverridden) return;
                let issue = $('#invoice_date').val();
                if (!issue) return;
                $('#due_date').val(addDays(issue, terms()));
            }
            $(document).on('change', '#invoice_date, #client_id', syncDueDate);
            $(document).on('change input', '#due_date', function() {
                dueOverridden = true;
            });
            // An invoice that already carries its own due date keeps it.
            dueOverridden = !!$('#due_date').val() && $('#due_date').val() !== addDays($('#invoice_date').val(), terms());

            renderProducts();
        });
    </script>
@endpush
