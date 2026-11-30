<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Http\Requests\LoginRequest;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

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

    public function login(LoginRequest $request) {
        // Lay thong tin da validate
        $info = $request->validated();

        // Tim user co email trung khop
        $user = User::where('email', $info['email'])->first();

        if (!$user || !Hash::check($info['password'], $user->password)) {
            return response()->json(
                ['message' => 'Email or password is incorrect.'],
                401
            );
        }

        $token = $user->createToken('web')->plainTextToken;

        return response() -> json([
            'message' => 'Login success.',
            'user' => $user,
            'token' => $token,
            'redirect' => route('home')],
            200
        );
    }
}
