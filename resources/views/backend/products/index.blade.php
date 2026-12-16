@extends('backend.layouts.app')

@section('content')
    <div>
        <div class="block block-rounded">
            <div class="block-header d-flex align-items-center">
                <h3 class="block-title">{{ __('All Products') }}</h3>
                <div class="block-options">
                    <a href="{{ route('products.create') }}" class="btn btn-primary btn-sm">
                        <i class="fa fa-plus me-1"></i> {{ __('Add New Product') }}
                    </a>
                </div>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>{{ __('Product Name') }}</th>
                                <th>{{ __('Company') }}</th>
                                <th>{{ __('Group Name') }}</th>
                                <th>{{ __('Created Date') }}</th>
                                <th class="text-center">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $index => $product)
                                <tr id="product-row-{{ $product->id }}">
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        @if ($product->image)
                                            <img src="{{ asset($product->image) }}" alt="{{ $product->name }}"
                                                class="rounded  img-thumbnail " width="60" height="60" style="object-fit: cover;">
                                        @endif
                                        {{ $product->name }}
                                    </td>
                                    <td>{{ $product->company->name ?? 'N/A' }}</td>
                                    <td>{{ $product->group->name ?? 'N/A' }}</td>
                                    <td>{{ $product->created_at->format('d-M-y') }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('products.show', $product->id) }}"
                                            class="btn btn-sm btn-alt-info" title="{{ __('Product details') }}">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-alt-primary edit-product"
                                            data-id="{{ $product->id }}" title="{{ __('Edit') }}">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        @can('delete-records')
                                        <button type="button" class="btn btn-sm btn-alt-danger delete-product"
                                            data-id="{{ $product->id }}" title="{{ __('Delete') }}">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center">{{ __('No products found.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="editProductForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title" id="editProductModalLabel">{{ __('Edit Product') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_product_id">
                        <div class="mb-3">
                            <label class="form-label">{{ __('Product Name') }}</label>
                            <input type="text" name="name" id="edit_name" class="form-control" required>
                            <div id="error-name" class="text-danger small"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Company') }}</label>
                            <select name="company_id" id="edit_company_id" class="form-select" required>
                                <option value="">{{ __('Select Company') }}</option>
                            </select>
                            <div id="error-company_id" class="text-danger small"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Group') }}</label>
                            <select name="group_id" id="edit_group_id" class="form-select" required>
                                <!-- Options loaded dynamically -->
                            </select>
                            <div id="error-group_id" class="text-danger small"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">{{ __('Image') }} <small class="text-muted">{{ __('(Optional)') }}</small></label>
                            <input type="file" name="image" id="edit_image" accept="image/*" class="form-control">
                            <div id="error-image" class="text-danger small"></div>
                            <div class="mt-2 text-center">
                                <img id="edit_previewImage" src="{{ asset('images/preview.png') }}" alt="Preview"
                                    class="img-fluid rounded border" width="160">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-alt-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Save Changes') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('footer_scripts')
    <script>
        $(document).ready(function() {
            const editModal = new bootstrap.Modal(document.getElementById('editProductModal'));

            // Edit Button Click
            $('.edit-product').on('click', function() {
                const id = $(this).data('id');
                $('#editProductForm').attr('action', `{{ url('products/update') }}/${id}`);

                // Clear previous errors
                $('.text-danger').text('');

                // Load active companies and groups first to populate dropdowns.
                $.get(`{{ url('products/create') }}`, function(html) {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const companyOptions = doc.querySelectorAll('select[name="company_id"] option');
                    const groupOptions = doc.querySelectorAll('select[name="group_id"] option');

                    $('#edit_company_id').empty().append(
                        Array.from(companyOptions, opt => $(opt).clone())
                    );
                    $('#edit_group_id').empty().append(
                        Array.from(groupOptions, opt => $(opt).clone())
                    );

                    $.get(`{{ url('products/edit') }}/${id}`, function(data) {
                        if (data.company && data.company.deleted_at && !$('#edit_company_id option').filter(function() {
                            return $(this).val() == data.company_id;
                        }).length) {
                            $('#edit_company_id').append(new Option(data.company.name + ' (Deleted)', data.company_id));
                        }
                        $('#edit_product_id').val(data.id);
                        $('#edit_name').val(data.name);
                        $('#edit_company_id').val(data.company_id);
                        $('#edit_group_id').val(data.group_id);
                        $('#edit_image').val('');

                        const imageUrl = data.image_url ||
                            `{{ asset('images/preview.png') }}`;

                        $('#edit_previewImage').attr('src', imageUrl);

                        editModal.show();
                    }).fail(function() {
                        Swal.fire(@js(__('Error')), @js(__('Could not fetch product data.')), 'error');
                    });
                }).fail(function() {
                    Swal.fire(@js(__('Error')), @js(__('Could not load options.')), 'error');
                });
            });

            $('#edit_image').on('change', function() {
                const file = this.files[0];
                if (!file) {
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#edit_previewImage').attr('src', e.target.result);
                };
                reader.readAsDataURL(file);
            });

            // Submit Edit Form via AJAX
            $('#editProductForm').on('submit', function(e) {
                e.preventDefault();
                const form = $(this);
                const url = form.attr('action');
                const data = new FormData(this);

                $.ajax({
                    url: url,
                    type: 'POST',
                    data: data,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        if (response.success) {
                            editModal.hide();
                            showToast(response.message, 'success');
                            location.reload();
                        } else {
                            Swal.fire(@js(__('Error')), response.message || @js(__('Could not update product.')),
                                'error');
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
                            Swal.fire(@js(__('Error')), @js(__('Something went wrong.')), 'error');
                        }
                    }
                });
            });

            // Delete Button Click
            $('.delete-product').on('click', function() {
                const id = $(this).data('id');
                const row = $(this).closest('tr');

                Swal.fire({
                    title: @js(__('Are you sure?')),
                    text: @js(__('This product will be moved to the Deleted Products list.')),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: @js(__('Yes, delete it!'))
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: `{{ url('products/destroy') }}/${id}`,
                            type: 'DELETE',
                            success: function(response) {
                                if (response.success) {
                                    showToast(response.message, 'success');
                                    row.fadeOut(400, function() {
                                        $(this).remove();
                                        if ($('tbody tr').length === 0) {
                                            $('tbody').append(
                                                '<tr id="empty-row"><td colspan="6" class="text-center">' + @js(__('No products found.')) + '</td></tr>'
                                            );
                                        }
                                    });
                                } else {
                                    Swal.fire(@js(__('Error')), response.message ||
                                        @js(__('Could not delete product.')), 'error');
                                }
                            },
                            error: function(xhr) {
                                Swal.fire(@js(__('Error')), xhr.responseJSON?.message ||
                                    @js(__('Could not delete product.')), 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
@endpush
