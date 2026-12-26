<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\LogKonteks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            // Email dan password sengaja tidak dicatat.
            Log::warning('Login ditolak', LogKonteks::buat(
                aksi: 'login',
                sebab: 'kredensial tidak cocok',
            ));

            return response()->json([
                'message' => 'Kredensial yang diberikan salah.'
            ], 422);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        // Token yang baru dibuat sengaja tidak dicatat.
        Log::info('Login berhasil', LogKonteks::buat(
            aksi: 'login',
            sebab: 'kredensial cocok',
            siapa: "user:{$user->id}",
        ));

        return response()->json([
            'message' => 'Login berhasil',
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Berhasil keluar'
        ], 200);
    }
}