<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** POST /api/login: yönetici girişi, karşılığında bir erişim anahtarı (token) verir. */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            // E-postanın kayıtlı olup olmadığını belli etmeyen tek bir mesaj.
            throw ValidationException::withMessages(['email' => 'E-posta veya şifre hatalı.']);
        }

        return response()->json([
            'token' => $user->createToken('yonetim', ['*'], now()->addDays(7))->plainTextToken,
            'user' => $user->only(['id', 'name', 'email']),
        ]);
    }

    /** POST /api/logout: yalnız bu cihazın anahtarını siler. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(null, 204);
    }
}
