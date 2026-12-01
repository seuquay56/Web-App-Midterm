<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function show_register() {
        return view('authentications.register');
    }

    public function show_login() {
        return view('authentications.login');
    }

    public function register(RegisterRequest $request){
        // validated() only the fields that have rules,
        // The confirmation field isn't included
        // User::create, create the user and inserts the row
        $user = User::create($request->validated());

        return response() -> json(
            ['user' => $user,
            // createToken('web')->plainTextToken: issues the token
             'token' => $user->createToken('web')->plainTextToken,
             'redirect' => route('home')]
             , 201
        );
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email or password is incorrect.'
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'user' => $user,
            'token' => $token,
            'redirect' => route('home'),
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully.'
        ], 200);
    }
}
