@extends('backend.layouts.app')

@section('content')
<div class="content">
    <div class="block block-rounded">
        <div class="block-header d-flex align-items-center">
            <h3 class="block-title">Deleted Dealers</h3>
            <div class="block-options">
                <a href="{{ route('dealers.index') }}" class="btn btn-primary btn-sm">
                    <i class="fa fa-arrow-left me-1"></i> All Dealers
                </a>
            </div>
        </div>
        <div class="block-content">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Dealer Name</th>
                            <th>Phone Number</th>
                            <th>Address</th>
                            <th>Deleted Date</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="trashed-dealers-tbody">
                        @forelse($dealers as $index => $dealer)
                            <tr id="row-{{ $dealer->id }}">
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $dealer->name }}</td>
                                <td>{{ $dealer->phone }}</td>
                                <td>{{ $dealer->address }}</td>
                                <td>{{ $dealer->deleted_at->format('d-M-y') }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-alt-success restore-dealer" title="Restore" data-id="{{ $dealer->id }}">
                                        <i class="fa fa-undo"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-alt-danger force-delete-dealer" title="Permanent Delete" data-id="{{ $dealer->id }}">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr id="empty-row">
                                <td colspan="6" class="text-center">No deleted dealers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('footer_scripts')
<script>
    $(document).ready(function() {
        // Restore Dealer
        $('.restore-dealer').on('click', function() {
            const id = $(this).data('id');
            const row = $(this).closest('tr');
            Swal.fire({
                title: 'Restore Dealer?',
                text: "This will move the dealer back to the active list.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, restore it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ url('dealers/restore') }}/${id}`,
                        type: 'PUT',
                        success: function(response) {
                            if (response.success) {
                                showToast(response.message, 'success');
                                row.fadeOut(400, function() {
                                    $(this).remove();
                                    if ($('#trashed-dealers-tbody tr').length === 0) {
                                        $('#trashed-dealers-tbody').append('<tr id="empty-row"><td colspan="6" class="text-center">No deleted dealers found.</td></tr>');
                                    }
                                });
                            } else {
                                Swal.fire('Error', response.message || 'Could not restore dealer.', 'error');
                            }
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Could not restore dealer.', 'error');
                        }
                    });
                }
            });
        });

        // Permanent Delete Dealer
        $('.force-delete-dealer').on('click', function() {
            const id = $(this).data('id');
            const row = $(this).closest('tr');
            Swal.fire({
                title: 'Are you ABSOLUTELY sure?',
                text: "This record will be permanently removed from the database and cannot be restored!",
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, permanently delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ url('dealers/force-delete') }}/${id}`,
                        type: 'DELETE',
                        success: function(response) {
                            if (response.success) {
                                showToast(response.message, 'success');
                                row.fadeOut(400, function() {
                                    $(this).remove();
                                    if ($('#trashed-dealers-tbody tr').length === 0) {
                                        $('#trashed-dealers-tbody').append('<tr id="empty-row"><td colspan="6" class="text-center">No deleted dealers found.</td></tr>');
                                    }
                                });
                            } else {
                                Swal.fire('Error', response.message || 'Could not permanently delete dealer.', 'error');
                            }
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Could not permanently delete dealer.', 'error');
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
