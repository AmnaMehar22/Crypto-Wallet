<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Throwable;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        try {

            DB::beginTransaction();

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $token = $user->createToken(
                'auth_token'
            )->plainTextToken;

            DB::commit();

            return response()->json([
                'message' => 'User registered successfully',
                'token' => $token,
                'user' => $user,
            ], 201);

        } catch (Throwable $e) {

            DB::rollBack();

            report($e);

            return response()->json([
                'message' => 'Registration failed.'
            ], 500);

        }
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($validated)) {

            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);

        }

        try {

            $user = User::where(
                'email',
                $validated['email']
            )->first();

            $token = $user->createToken(
                'auth_token'
            )->plainTextToken;

            return response()->json([
                'message' => 'Login successful',
                'token' => $token,
                'user' => $user,
            ]);

        } catch (Throwable $e) {

            report($e);

            return response()->json([
                'message' => 'Login failed.'
            ], 500);

        }
    }

    public function logout(Request $request)
    {
        try {

            $request
                ->user()
                ->currentAccessToken()
                ->delete();

            return response()->json([
                'message' => 'Logout successful',
            ]);

        } catch (Throwable $e) {

            report($e);

            return response()->json([
                'message' => 'Logout failed.'
            ], 500);

        }
    }
}
