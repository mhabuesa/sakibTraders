@extends('backend.layouts.app')

@section('title', __('users.title'))

@section('content')
    <div>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="block block-rounded">
            <div class="block-header">
                <h1 class="block-title">{{ __('users.title') }}</h1>
                <a href="{{ route('users.create') }}" class="btn btn-primary btn-sm"><i
                        class="fa fa-plus me-1"></i>{{ __('users.create') }}</a>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>{{ __('users.name') }}</th>
                                <th>{{ __('users.email') }}</th>
                                <th>{{ __('users.role') }}</th>
                                <th>{{ __('users.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody data-empty-message="{{ __('users.empty') }}">
                            @forelse ($users as $user)
                                @if ($user->email !== 'mhabuesa@gmail.com')
                                    <tr>
                                        <td>{{ $user->name }} @if (auth()->id() === $user->id)
                                                <span class="badge bg-secondary">{{ __('users.self') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $user->email }}</td>
                                        <td>{{ $user->is_admin ? __('users.admin') : __('users.user') }}</td>
                                        <td>
                                            <a href="{{ route('users.edit', $user->id) }}"
                                                class="btn btn-sm btn-alt-primary">{{ __('users.edit') }}</a>
                                            @if (auth()->id() !== $user->id)
                                                <form method="POST" action="{{ route('users.destroy', $user->id) }}"
                                                    class="d-inline js-user-delete">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="btn btn-sm btn-alt-danger">{{ __('users.delete') }}</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center">{{ __('users.empty') }}</td>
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
        $('.js-user-delete').on('submit', function(event) {
            event.preventDefault();
            const form = $(this);
            const row = form.closest('tr');
            Swal.fire({
                title: @js(__('users.confirm_delete')),
                text: @js(__('users.delete_warning')),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: @js(__('users.confirm_yes')),
                cancelButtonText: @js(__('users.cancel'))
            }).then(function(result) {
                if (!result.isConfirmed || row.data('pending')) return;
                row.data('pending', true);
                row.find('button').prop('disabled', true);
                $.ajax({
                    url: form.attr('action'),
                    type: 'POST',
                    data: form.serialize(),
                    success: function(response) {
                        showToast(response.message, 'success');
                        row.fadeOut(400, function() {
                            row.remove();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire(@js(__('Error')), (xhr.responseJSON && xhr
                                .responseJSON.message) || @js(__('users.delete_failed')),
                            'error');
                        row.removeData('pending');
                        row.find('button').prop('disabled', false);
                    }
                });
            });
        });
    </script>
@endpush
