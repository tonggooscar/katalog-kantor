<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    /**
     * Verify user credentials without coupling to HTTP transport (Web or API).
     */
    public function attemptCredentials(string $email, string $password): ?User
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }

    /**
     * Issue a Sanctum personal access token for API consumers.
     */
    public function createApiToken(User $user, string $tokenName = 'auth_token'): string
    {
        return $user->createToken($tokenName)->plainTextToken;
    }

    /**
     * Revoke the user's currently active API token.
     */
    public function revokeCurrentToken(?User $user): void
    {
        $token = $user?->currentAccessToken();

        // Login lewat session memakai TransientToken yang tidak punya delete().
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }
}
