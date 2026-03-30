<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    public function register(array $data): array
    {
        $user = User::create($data);
        $token = Auth::guard('api')->login($user);

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function login(array $credentials): array
    {
        $token = Auth::guard('api')->attempt($credentials);

        if (! $token) {
            throw new AuthenticationException('Invalid credentials.');
        }

        return [
            'user' => Auth::guard('api')->user(),
            'token' => $token,
        ];
    }

    public function logout(): void
    {
        Auth::guard('api')->logout();
    }

    public function me(): ?Authenticatable
    {
        return Auth::guard('api')->user();
    }
}
