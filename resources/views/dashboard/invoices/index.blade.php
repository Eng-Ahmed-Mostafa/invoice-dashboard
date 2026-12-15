@extends('layouts.dashboard')

@section('page-title', 'Invoices')
@section('page-sub', 'Every invoice you have issued, with the status and the amount still on the table.')

@section('page-actions')
    <a href="{{ route('dashboard.invoices.create') }}" class="btn btn-primary">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span>New invoice</span>
    </a>
@endsection

@section('content')
    <div class="toolbar">
        <label class="search" for="searchInput">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" id="searchInput" placeholder="Search invoice number or client" autocomplete="off">
        </label>
    </div>

    <section class="panel">
        <div class="table-wrap">
            <table class="table data-table">
                <thead>
                    <tr>
                        <th scope="col" class="num">#</th>
                        <th scope="col" class="col-invoice">Invoice</th>
                        <th scope="col" class="col-client">Client</th>
                        <th scope="col" class="hide-sm">Address</th>
                        <th scope="col" class="hide-sm">Issued</th>
                        <th scope="col" class="hide-sm">Due</th>
                        <th scope="col" class="amount col-amount">Amount</th>
                        <th scope="col" class="col-status">Status</th>
                        <th scope="col" class="actions-cell col-actions"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody id="invoicesTableBody">
                    @include('dashboard.invoices.data-invoice')
                </tbody>
            </table>
        </div>

        <div class="panel__foot" id="paginationWrapper">
            @include('dashboard.invoices.invoices-pagination')
        </div>
    </section>

    <!-- Delete modal -->
    <div class="modal" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="deleteClientForm" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deleteModalTitle">Delete invoice</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        This invoice will be removed from the list. This cannot be undone from here.
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete invoice</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {

            // Handle search
            $('#searchInput').on('keyup', function() {
                fetchInvoices($(this).val());
            });

            // Handle pagination (needs event delegation)
            $(document).on('click', '.pagination a', function(event) {
                event.preventDefault();
                const pageUrl = $(this).attr('href');
                fetchInvoices($('#searchInput').val(), pageUrl);
            });

            function fetchInvoices(query = '', pageUrl = '{{ route('dashboard.invoices.index') }}') {
                $.ajax({
                    url: pageUrl,
                    type: 'GET',
                    data: {
                        query: query
                    },
                    success: function(response) {
                        $('#invoicesTableBody').html(response.table);
                        $('#paginationWrapper').html(response.pagination);
                    },
                    error: function(err) {
                        console.log(err.status);
                        console.log(err.responseText);
                    }

                });

            }

            let deleteUrl;
            // Open delete modal (event delegation)
            $(document).on('click', '.openDeleteModal', function() {
                deleteUrl = $(this).data('url');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteModal')).show();
            });

            // Confirm delete
            $(document).on('click', '#deleteClientForm button[type="submit"]', function(e) {
                e.preventDefault();
                if (!deleteUrl) return;

                $.ajax({
                    url: deleteUrl,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteModal')).hide();
                        fetchInvoices($('#searchInput').val());
                    }
                });
            });
        });
    </script>
@endpush
