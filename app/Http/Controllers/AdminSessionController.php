<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthenticatesSession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSessionController extends Controller
{
    use AuthenticatesSession;

    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $this->validateLoginCredentials($request);

        $this->attemptSessionLogin($request, $credentials + ['role' => User::ROLE_ADMIN]);

        return redirect()->route('admin.dashboard');
    }
}
