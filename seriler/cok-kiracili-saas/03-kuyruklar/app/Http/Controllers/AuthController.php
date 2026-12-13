<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // User modeli kiracıya ait: bu sorgu yalnızca isteğin geldiği kiracının
        // kullanıcıları arasında arar. Başka kiracıdaki aynı e-posta bulunmaz.
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'E-posta ya da şifre hatalı.',
            ]);
        }

        $token = $user->createToken('api', ['*'], now()->addDays(7));

        return response()->json(['token' => $token->plainTextToken]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->only('id', 'name', 'email'),
            'tenant' => $request->user()->tenant->only('id', 'name', 'slug'),
        ]);
    }
}
