<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class LoginController extends Controller
{
    public function show_login_view()
    {
        return view('admin.auth.login');
    }

    public function login(LoginRequest $request)
    {
        if (! auth('admin')->attempt($request->validated())) {
            return back()->withErrors(['username' => __('auth.failed')])->onlyInput('username');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        auth('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.showlogin');
    }

    public function editlogin(int $id)
    {
        abort_unless(auth('admin')->id() === $id, 403);

        return view('admin.auth.edit', ['data' => auth('admin')->user()]);
    }

    public function updatelogin(Request $request, int $id)
    {
        abort_unless(auth('admin')->id() === $id, 403);
        $data = $request->validate([
            'username' => ['required', 'string', 'max:100', Rule::unique('admins')->ignore($id)],
            'current_password' => 'required|current_password:admin',
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);

        auth('admin')->user()->update([
            'username' => $data['username'], 'password' => Hash::make($data['password']),
        ]);

        return $this->logout($request);
    }
}
