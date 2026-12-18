@if (session('success'))
    <div class="flash flash--ok" role="status">
        <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if (session('error'))
    <div class="flash flash--bad" role="alert">
        <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

{{-- Validation errors are not printed here. Every form prints each message next to
     the field that owns it: <x-field> renders its own error, and the few controls
     that are not fields (the client select, the line items) print theirs beside the
     control. A summary banner on top of that is how one error used to show twice. --}}
