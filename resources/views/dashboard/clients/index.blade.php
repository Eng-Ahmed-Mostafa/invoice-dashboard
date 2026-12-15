@extends('layouts.dashboard')

@section('page-title', 'Clients')
@section('page-sub', 'The people and companies you invoice.')

@section('page-actions')
    <a href="{{ route('dashboard.clients.create') }}" class="btn btn-primary">
        <i class="fa-solid fa-plus" aria-hidden="true"></i>
        <span>New client</span>
    </a>
@endsection

@section('content')
    <section class="panel">
        <div class="table-wrap">
            <table class="table data-table">
                <thead>
                    <tr>
                        <th scope="col" class="num">#</th>
                        <th scope="col" class="col-client">Client</th>
                        <th scope="col" class="hide-sm">Email</th>
                        <th scope="col" class="hide-sm">Phone</th>
                        <th scope="col" class="hide-sm">Address</th>
                        <th scope="col" class="hide-sm">Owner</th>
                        <th scope="col" class="actions-cell col-actions"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clients as $client)
                        <tr>
                            <th scope="row" class="num">{{ $loop->iteration + $clients->firstItem() - 1 }}</th>
                            <td class="name cell-primary">{{ $client->username }}</td>
                            <td class="muted hide-sm">{{ $client->email }}</td>
                            <td class="mono hide-sm">{{ $client->phone }}</td>
                            <td class="muted hide-sm">
                                <span class="truncate" title="{{ $client->address }}">{{ $client->address }}</span>
                            </td>
                            <td class="muted hide-sm">{{ $client->user->name ?? '-' }}</td>
                            <td class="actions-cell">
                                <div class="row-actions">
                                    <a href="{{ route('dashboard.clients.show', ['client' => $client->id]) }}" class="btn"
                                       title="View {{ $client->username }}" aria-label="View {{ $client->username }}">
                                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                    </a>
                                    <a href="{{ route('dashboard.clients.edit', ['client' => $client->id]) }}" class="btn"
                                       title="Edit {{ $client->username }}" aria-label="Edit {{ $client->username }}">
                                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                    </a>
                                    <button type="button" class="btn btn-danger openDeleteModal"
                                        data-url="{{ route('dashboard.clients.destroy', ['client' => $client->id]) }}"
                                        data-title="Delete client"
                                        data-body="Delete {{ $client->username }}? This cannot be undone from here."
                                        title="Delete {{ $client->username }}" aria-label="Delete {{ $client->username }}">
                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty icon="fa-regular fa-address-book" title="No clients yet"
                                    text="Add your first client and you can start issuing invoices.">
                                    <a href="{{ route('dashboard.clients.create') }}" class="btn btn--ghost">Add a client</a>
                                </x-empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            @include('dashboard.partials.pager', ['paginator' => $clients])
        </div>
    </section>

    @include('dashboard.partials.delete-modal')
@endsection
