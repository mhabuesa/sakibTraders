<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index()
    {
        return view('backend.users.index', ['users' => User::orderBy('name')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('backend.users.form');
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = new User();
        $user->fill(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->is_admin = $data['role'] === 'admin';
        $user->save();

        return redirect()->route('users.index')->with('success', __('users.created'));
    }

    public function edit(int $id)
    {
        return view('backend.users.form', ['user' => User::findOrFail($id)]);
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);
        $data = $this->validated($request, $user);

        DB::transaction(function () use ($user, $data) {
            $admins = User::where('is_admin', true)->orderBy('id')->lockForUpdate()->get();
            $user = User::lockForUpdate()->findOrFail($user->id);
            if ($user->is_admin && $data['role'] !== 'admin' && $admins->count() <= 1) {
                throw ValidationException::withMessages(['role' => __('users.last_admin')]);
            }
            if ($user->email !== $data['email']) {
                $user->email_verified_at = null;
            }
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->is_admin = $data['role'] === 'admin';
            $user->save();
        });

        return redirect()->route('users.index')->with('success', __('users.updated'));
    }

    public function destroy(Request $request, int $id)
    {
        if ($request->user()->id === $id && $request->ajax()) {
            return response()->json(['success' => false, 'message' => __('users.self_delete_forbidden')], 403);
        }

        DB::transaction(function () use ($request, $id) {
            $admins = User::where('is_admin', true)->orderBy('id')->lockForUpdate()->get();
            $user = User::lockForUpdate()->findOrFail($id);
            if ($request->user()->is($user)) {
                throw ValidationException::withMessages(['user' => __('users.self_delete_forbidden')]);
            }
            if ($user->is_admin && $admins->count() <= 1) {
                throw ValidationException::withMessages(['user' => __('users.last_admin')]);
            }
            $user->delete();
        });

        if ($request->ajax()) {
            return response()->json(['success' => true, 'message' => __('users.deleted')]);
        }

        return redirect()->route('users.index')->with('success', __('users.deleted'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::defaults()],
        ]);
    }
}
