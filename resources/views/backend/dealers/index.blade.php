@extends('backend.layouts.app')

@section('content')
<div class="content">
    <div class="block block-rounded">
        <div class="block-header d-flex align-items-center">
            <h3 class="block-title">All Dealers</h3>
            <div class="block-options">
                <a href="{{ route('dealers.create') }}" class="btn btn-primary btn-sm">
                    <i class="fa fa-plus me-1"></i> Add New Dealer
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
                            <th>Created Date</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($dealers as $index => $dealer)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $dealer->name }}</td>
                                <td>{{ $dealer->phone }}</td>
                                <td>{{ $dealer->address }}</td>
                                <td>{{ $dealer->created_at->format('d-M-y') }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-alt-primary edit-dealer" data-id="{{ $dealer->id }}" title="Edit">
                                        <i class="fa fa-edit"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-alt-danger delete-dealer" data-id="{{ $dealer->id }}" title="Delete">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">No dealers found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Edit Dealer Modal -->
<div class="modal fade" id="editDealerModal" tabindex="-1" aria-labelledby="editDealerModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="editDealerForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="editDealerModalLabel">Edit Dealer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit_dealer_id">
                    <div class="mb-3">
                        <label class="form-label">Dealer Name</label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                        <div id="error-name" class="text-danger small"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" id="edit_phone" class="form-control" required>
                        <div id="error-phone" class="text-danger small"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" id="edit_address" class="form-control" rows="3" required></textarea>
                        <div id="error-address" class="text-danger small"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-alt-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('footer_scripts')
<script>
    $(document).ready(function() {
        const editModal = new bootstrap.Modal(document.getElementById('editDealerModal'));

        // Edit Button Click
        $('.edit-dealer').on('click', function() {
            const id = $(this).data('id');
            $('#editDealerForm').attr('action', `{{ url('dealers/update') }}/${id}`);

            // Clear previous errors
            $('.text-danger').text('');

            $.get(`{{ url('dealers/edit') }}/${id}`, function(data) {
                $('#edit_name').val(data.name);
                $('#edit_phone').val(data.phone);
                $('#edit_address').val(data.address);
                editModal.show();
            }).fail(function() {
                Swal.fire('Error', 'Could not fetch dealer data.', 'error');
            });
        });

        // Submit Edit Form via AJAX
        $('#editDealerForm').on('submit', function(e) {
            e.preventDefault();
            const form = $(this);
            const url = form.attr('action');
            const data = form.serialize();

            $.ajax({
                url: url,
                type: 'PUT',
                data: data,
                success: function(response) {
                    if (response.success) {
                        editModal.hide();
                        showToast(response.message, 'success');
                        location.reload();
                    } else {
                        Swal.fire('Error', response.message || 'Could not update dealer.', 'error');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        const errors = xhr.responseJSON.errors;
                        $('.text-danger').text('');
                        $.each(errors, function(key, value) {
                            $(`#error-${key}`).text(value[0]);
                        });
                    } else {
                        Swal.fire('Error', 'Something went wrong.', 'error');
                    }
                }
            });
        });

        // Delete Button Click
        $('.delete-dealer').on('click', function() {
            const id = $(this).data('id');
            const row = $(this).closest('tr');

            Swal.fire({
                title: 'Are you sure?',
                text: "This dealer will be moved to the Deleted Dealers list.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ url('dealers/destroy') }}/${id}`,
                        type: 'DELETE',
                        success: function(response) {
                            if (response.success) {
                                // Swal.fire('Deleted!', response.message, 'success');
                                showToast(response.message, 'success');
                                row.fadeOut(400, function() {
                                    $(this).remove();
                                    if ($('tbody tr').length === 0) {
                                        $('tbody').append('<tr id="empty-row"><td colspan="6" class="text-center">No dealers found.</td></tr>');
                                    }
                                });
                            } else {
                                Swal.fire('Error', response.message || 'Could not delete dealer.', 'error');
                            }
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Could not delete dealer.', 'error');
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
