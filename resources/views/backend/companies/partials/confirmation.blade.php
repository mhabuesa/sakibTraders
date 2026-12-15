@push('footer_scripts')
    <script>
        $('.js-company-confirm').on('submit', function(event) {
            event.preventDefault();
            const form = $(this);
            const row = form.closest('tr');
            const body = row.closest('tbody');

            Swal.fire({
                title: form.data('title'),
                text: form.data('text'),
                icon: form.data('icon'),
                showCancelButton: true,
                confirmButtonColor: form.data('icon') === 'question' ? '#3085d6' : '#d33',
                cancelButtonColor: form.data('icon') === 'question' ? '#d33' : '#3085d6',
                confirmButtonText: form.data('confirm-text')
            }).then(function(result) {
                if (!result.isConfirmed || row.data('pending')) {
                    return;
                }

                row.data('pending', true);
                row.find('button').prop('disabled', true);
                let succeeded = false;
                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        if (!response.success) {
                            Swal.fire(@js(__('Error')), response.message || @js(__('Could not update company.')), 'error');
                            return;
                        }

                        succeeded = true;
                        showToast(response.message, 'success');
                        row.fadeOut(400, function() {
                            row.remove();
                            if (body.find('tr').length === 0) {
                                $('<tr>').append(
                                    $('<td>').attr('colspan', body.data('colspan'))
                                        .addClass('text-center').text(body.data('empty-message'))
                                ).appendTo(body);
                            }
                        });
                    },
                    error: function(xhr) {
                        const message = xhr.responseJSON && xhr.responseJSON.message;
                        Swal.fire(@js(__('Error')), message || @js(__('Could not update company.')), 'error');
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
