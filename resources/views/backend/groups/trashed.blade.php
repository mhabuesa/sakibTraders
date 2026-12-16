@extends('backend.layouts.app')

@section('content')
    <div>
        <div class="block block-rounded">
            <div class="block-header d-flex align-items-center">
                <h3 class="block-title">{{ __('Deleted Groups') }}</h3>
                <div class="block-options">
                    <a href="{{ route('groups.index') }}" class="btn btn-primary btn-sm">
                        <i class="fa fa-arrow-left me-1"></i> {{ __('All Groups') }}
                    </a>
                </div>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('Group Name') }}</th>
                                <th>{{ __('Deleted Date') }}</th>
                                <th class="text-center">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody id="trashed-groups-tbody">
                            @forelse($groups as $index => $group)
                                <tr id="row-{{ $group->id }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>{{ $group->name }}</td>
                                    <td>{{ $group->deleted_at->format('d-M-y') }}</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-alt-success restore-group"
                                            data-id="{{ $group->id }}">
                                            <i class="fa fa-undo"></i>
                                        </button>
                                        @can('delete-records')
                                        <button type="button" class="btn btn-sm btn-alt-danger force-delete-group"
                                            data-id="{{ $group->id }}">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr id="empty-row">
                                    <td colspan="4" class="text-center">{{ __('No deleted groups found.') }}</td>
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
            // Restore Group
            $('.restore-group').on('click', function() {
                const id = $(this).data('id');
                const row = $(this).closest('tr');
                Swal.fire({
                    title: @js(__('Restore Group?')),
                    text: @js(__('This will move the group back to the active list.')),
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: @js(__('Yes, restore it!'))
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('groups/restore') }}/${id}`,
                            type: 'PUT',
                            success: function(response) {
                                if (response.success) {
                                    showToast(response.message, 'success');
                                    row.fadeOut(400, function() {
                                        $(this).remove();
                                        if ($('#trashed-groups-tbody tr')
                                            .length === 0) {
                                            $('#trashed-groups-tbody').append(
                                                '<tr id="empty-row"><td colspan="4" class="text-center">' + @js(__('No deleted groups found.')) + '</td></tr>'
                                                );
                                        }
                                    });
                                } else {
                                    Swal.fire(@js(__('Error')), response.message ||
                                        @js(__('Could not restore group.')), 'error');
                                }
                            },
                            error: function() {
                                Swal.fire(@js(__('Error')), @js(__('Could not restore group.')), 'error');
                            }
                        });
                    }
                });
            });

            // Permanent Delete Group
            $('.force-delete-group').on('click', function() {
                const id = $(this).data('id');
                const row = $(this).closest('tr');
                Swal.fire({
                    title: @js(__('Are you ABSOLUTELY sure?')),
                    text: @js(__('This record will be permanently removed from the database and cannot be restored!')),
                    icon: 'error',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: @js(__('Yes, permanently delete it!'))
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('groups/force-delete') }}/${id}`,
                            type: 'DELETE',
                            success: function(response) {
                                if (response.success) {
                                    showToast(response.message, 'success');
                                    row.fadeOut(400, function() {
                                        $(this).remove();
                                        if ($('#trashed-groups-tbody tr')
                                            .length === 0) {
                                            $('#trashed-groups-tbody').append(
                                                '<tr id="empty-row"><td colspan="4" class="text-center">' + @js(__('No deleted groups found.')) + '</td></tr>'
                                                );
                                        }
                                    });
                                } else {
                                    Swal.fire(@js(__('Error')), response.message ||
                                        @js(__('Could not permanently delete group.')),
                                        'error');
                                }
                            },
                            error: function() {
                                Swal.fire(@js(__('Error')),
                                    @js(__('Could not permanently delete group.')), 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
