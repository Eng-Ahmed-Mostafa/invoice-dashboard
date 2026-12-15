{{-- Shared delete confirmation. Any button with class openDeleteModal and a
     data-url / data-title drives this one dialog. --}}
<div class="modal" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="deleteForm" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Delete</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="deleteModalBody">
                    This cannot be undone from here.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        document.addEventListener('click', function(event) {
            const trigger = event.target.closest('.openDeleteModal');
            if (!trigger) return;

            const form = document.getElementById('deleteForm');
            form.action = trigger.dataset.url;
            document.getElementById('deleteModalLabel').textContent = trigger.dataset.title || 'Delete';
            if (trigger.dataset.body) {
                document.getElementById('deleteModalBody').textContent = trigger.dataset.body;
            }

            bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteModal')).show();
        });
    </script>
@endpush
