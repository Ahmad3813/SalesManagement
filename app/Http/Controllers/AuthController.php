<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the login form.
     */
    public function index(): View
    {
        return view('auth.login');
    }

    /**
     * Handle the login form submission.
     */
    // public function login(Request $request): RedirectResponse
    // {
    //     $credentials = $request->validate([
    //         'email' => ['required', 'email'],
    //         'password' => ['required'],
    //     ]);

    //     if (Auth::attempt($credentials, $request->boolean('remember'))) {
    //         $request->session()->regenerate();

    //         $isCustomer = $request->user()->getRoleNames()
    //             ->contains(fn (string $role): bool => strtolower($role) === 'customer');
    //         $isEmployee = $request->user()->hasRole('employee') && ! $request->user()->hasRole('admin');

    //         if ($isEmployee) {
    //             return redirect()->route('sales-view.create');
    //         }

    //         $route = $isCustomer
    //             ? 'customer.dashboard'
    //             : 'dashboard';

    //         return redirect()->intended(route($route));
    //     }

    //     return back()
    //         ->withInput($request->only('email', 'remember'))
    //         ->withErrors(['email' => 'These credentials do not match our records.']);
    // }

    /**
     * Log the user out of the application.
     */
    public function login(Request $request): RedirectResponse
    {

        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
        if (Auth::attempt($credentials)) {
            $isCustomer = $request->user()->getRoleNames()->contains(fn (string $role): bool => strtolower($role) === 'customer');
            $isEmployee = $request->user()->hasRole('employee') && ! $request->user()->hasRole('admin');
            $isAdmin = $request->user()->hasRole('admin');

            if ($isEmployee) {
                return redirect()->route('sales-view.create');
            } elseif ($isCustomer) {

                return redirect()->route('customer.dashboard');
            } elseif ($isAdmin) {
                return redirect()->route('dashboard');
            }
        }

        return back()->withErrors([
            'email' => 'Email or password is incorrect.',
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        return redirect()->route('login');
    }
}
