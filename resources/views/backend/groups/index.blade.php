@extends('backend.layouts.app')

@section('content')
    <div class="content">
        <div class="block block-rounded">
            <div class="block-header d-flex align-items-center">
                <h3 class="block-title">All Groups</h3>
                <div class="block-options">
                    <a href="{{ route('groups.create') }}" class="btn btn-primary btn-sm">
                        <i class="fa fa-plus me-1"></i> Add New Group
                    </a>
                </div>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Group Name</th>
                                <th>Created Date</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($groups as $index => $group)
                                <tr id="row-{{ $group->id }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $group->name }}</td>
                                    <td>{{ $group->created_at->format('d-M-y') }}</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-alt-primary edit-group"
                                            data-id="{{ $group->id }}">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-alt-danger delete-group"
                                            data-id="{{ $group->id }}">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr id="empty-row">
                                    <td colspan="4" class="text-center">No groups found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Group Modal -->
    <div class="modal fade" id="editGroupModal" tabindex="-1" aria-labelledby="editGroupModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="editGroupForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title" id="editGroupModalLabel">Edit Group</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_group_id">
                        <div class="mb-3">
                            <label class="form-label">Group Name</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                            <div id="error-name" class="text-danger small"></div>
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
            const editModal = new bootstrap.Modal(document.getElementById('editGroupModal'));

            // Edit Button Click
            $('.edit-group').on('click', function() {
                const id = $(this).data('id');
                $('#editGroupForm').attr('action', `{{ url('groups/update') }}/${id}`);

                $('.text-danger').text('');

                $.get(`{{ url('groups/edit') }}/${id}`, function(data) {
                    $('#edit_name').val(data.name);
                    editModal.show();
                }).fail(function() {
                    Swal.fire('Error', 'Could not fetch group data.', 'error');
                });
            });

            // Submit Edit Form via AJAX
            $('#editGroupForm').on('submit', function(e) {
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
                            showToast('Something went wrong.', 'error');
                        }
                    }
                });
            });

            // Delete Button Click
            $('.delete-group').on('click', function() {
                const id = $(this).data('id');
                const row = $(this).closest('tr');
                Swal.fire({
                    title: 'Are you sure?',
                    text: "This group will be moved to the Deleted Groups list.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, delete it!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('groups/destroy') }}/${id}`,
                            type: 'DELETE',
                            success: function(response) {
                                if (response.success) {
                                    showToast(response.message, 'success');
                                    row.fadeOut(400, function() {
                                        $(this).remove();
                                        if ($('tbody tr').length === 0) {
                                            $('tbody').append(
                                                '<tr id="empty-row"><td colspan="4" class="text-center">No groups found.</td></tr>'
                                                );
                                        }
                                    });
                                } else {
                                    Swal.fire('Error', response.message ||
                                        'Could not delete group.', 'error');
                                }
                            },
                            error: function() {
                                Swal.fire('Error', 'Could not delete group.', 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
