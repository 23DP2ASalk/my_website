<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('login');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'role' => ['required', Rule::in(User::REGISTRABLE_ROLES)],
            'analyzer_description' => 'required_if:role,analyzer|nullable|string|max:5000',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $requestedRole = $validated['role'];
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $requestedRole === User::ROLE_ANALYZER ? User::ROLE_PLAYER : $requestedRole,
                'is_admin' => false,
            ]);

            if ($requestedRole === User::ROLE_ANALYZER) {
                $user->analyzerApplications()->create([
                    'description' => $validated['analyzer_description'],
                ]);
            }

            return $user;
        });

        Auth::login($user);

        return redirect('/dashboard');
    }
}