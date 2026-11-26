<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\GenerationFlow;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function show(Request $request)
    {
        return Inertia::render('Auth', ['mode' => $request->routeIs('register') ? 'register' : 'login']);
    }

    public function register(Request $request, GenerationFlow $flow)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users', 'password' => ['required', 'confirmed', Password::min(10)]]);
        $user = User::create($data);
        $flow->credit($user, 'welcome:'.$user->id, Money::units('5'));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('studio');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => 'Those details did not match an account. Please try again.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('studio'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
