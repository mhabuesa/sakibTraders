@extends('backend.layouts.app')

@section('content')
<div class="content">
    <div class="block block-rounded">
        <div class="block-header d-flex align-items-center">
            <h3 class="block-title">Deleted Products</h3>
            <div class="block-options">
                <a href="{{ route('products.index') }}" class="btn btn-alt-secondary btn-sm">Back to List</a>
            </div>
        </div>
        <div class="block-content">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product Name</th>
                            <th>Company</th>
                            <th>Group Name</th>
                            <th>Image</th>
                            <th>Deleted Date</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($products as $index => $product)
                            <tr id="product-row-{{ $product->id }}">
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->company->name ?? 'N/A' }}</td>
                                <td>{{ $product->group->name ?? 'N/A' }}</td>
                                <td>
                                    @if ($product->image)
                                        <img src="{{ asset($product->image) }}" alt="{{ $product->name }}"
                                            class="rounded" width="60" height="60" style="object-fit: cover;">
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td>{{ $product->deleted_at->format('d-M-y') }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-alt-primary restore-product" data-id="{{ $product->id }}" title="Restore">
                                        <i class="fa fa-undo"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-alt-danger force-delete-product" data-id="{{ $product->id }}" title="Permanently Delete">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center">No deleted products found.</td>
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
        // Restore Button Click
        $('.restore-product').on('click', function() {
            const id = $(this).data('id');
            const row = $(this).closest('tr');

            Swal.fire({
                title: 'Restore Product?',
                text: "This product will be moved back to the active list.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, restore it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ url('products/restore') }}/${id}`,
                        type: 'PUT',
                        success: function(response) {
                            if (response.success) {
                                showToast(response.message, 'success');
                                row.fadeOut(400, function() {
                                    $(this).remove();
                                    if ($('tbody tr').length === 0) {
                                        $('tbody').append('<tr><td colspan="7" class="text-center">No deleted products found.</td></tr>');
                                    }
                                });
                            } else {
                                Swal.fire('Error', response.message || 'Could not restore product.', 'error');
                            }
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Could not restore product.', 'error');
                        }
                    });
                }
            });
        });

        // Force Delete Button Click
        $('.force-delete-product').on('click', function() {
            const id = $(this).data('id');
            const row = $(this).closest('tr');

            Swal.fire({
                title: 'Permanent Delete?',
                text: "This action cannot be undone. The product will be permanently removed from the database.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#aaa',
                confirmButtonText: 'Yes, permanently delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: `{{ url('products/force-delete') }}/${id}`,
                        type: 'DELETE',
                        success: function(response) {
                            if (response.success) {
                                showToast(response.message, 'success');
                                row.fadeOut(400, function() {
                                    $(this).remove();
                                    if ($('tbody tr').length === 0) {
                                        $('tbody').append('<tr><td colspan="7" class="text-center">No deleted products found.</td></tr>');
                                    }
                                });
                            } else {
                                Swal.fire('Error', response.message || 'Could not permanently delete product.', 'error');
                            }
                        },
                        error: function(xhr) {
                            Swal.fire('Error', xhr.responseJSON?.message || 'Could not permanently delete product.', 'error');
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
