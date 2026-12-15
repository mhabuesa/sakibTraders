@push('footer_scripts')
    <script>
        $('.js-invoice-confirm').on('submit', function(event) {
            event.preventDefault();
            const form = $(this);
            const row = form.closest('tr');
            const body = row.closest('tbody');
            const restoring = form.find('input[name="_method"]').val() === 'PUT';

            Swal.fire({
                title: form.data('confirm'),
                text: restoring ? @js(__('invoices.restore_warning')) : @js(__('invoices.delete_warning')),
                icon: restoring ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonColor: restoring ? '#3085d6' : '#d33',
                confirmButtonText: restoring ? @js(__('invoices.restore')) : @js(__('invoices.confirm_action')),
                cancelButtonText: @js(__('invoices.cancel'))
            }).then(function(result) {
                if (!result.isConfirmed || row.data('pending')) return;
                row.data('pending', true);
                row.find('button').prop('disabled', true);
                let succeeded = false;
                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        if (!response.success) {
                            Swal.fire(@js(__('Error')), response.message || @js(__('invoices.action_failed')), 'error');
                            return;
                        }
                        succeeded = true;
                        showToast(response.message, 'success');
                        row.fadeOut(400, function() {
                            row.remove();
                            if (body.find('tr').length === 0) {
                                $('<tr>').append($('<td>').attr('colspan', body.data('colspan'))
                                    .addClass('text-center').text(body.data('empty-message'))).appendTo(body);
                            }
                        });
                    },
                    error: function(xhr) {
                        const message = xhr.responseJSON && xhr.responseJSON.message;
                        Swal.fire(@js(__('Error')), message || @js(__('invoices.action_failed')), 'error');
                    },
                    complete: function() {
                        if (!succeeded) {
                            row.removeData('pending');
                            row.find('button').prop('disabled', false);
                        }
                    }
                });
            });
        });
    </script>
@endpush
