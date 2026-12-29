<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthenticatesSession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    use AuthenticatesSession;

    private const ROLES = [
        User::ROLE_JOB_SEEKER => 'Pencari kerja',
        User::ROLE_EMPLOYER => 'Pemberi kerja',
    ];

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()) {
            return redirect()->to($this->destination($request));
        }

        $role = $request->query('role');
        $role = is_string($role) && isset(self::ROLES[$role]) ? $role : null;

        return view('auth.login', ['role' => $role, 'roles' => self::ROLES]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $this->validateLoginCredentials($request, [
            'role' => ['required', 'string', Rule::in(array_keys(self::ROLES))],
        ]);

        $this->attemptSessionLogin($request, $credentials);

        return redirect()->to($this->destination($request));
    }

    public function destination(Request $request): string
    {
        $role = $request->user()->getAttribute('role');
        $route = is_string($role) ? config('auth.role_home_routes.'.$role) : null;

        return is_string($route) && Route::has($route) ? route($route) : route('account');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($request->input('return_to') === 'admin-login' ? 'admin.login' : 'login')
            ->with('status', 'Anda berhasil keluar.');
    }
}
