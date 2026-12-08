<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class InitialPasswordGenerator
{
    /**
     * Unambiguous alphanumeric alphabet (excludes 0/O, 1/l/I) for easy typing by students.
     */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';

    /**
     * Generate a random initial password that is safe yet readable for first-time login.
     */
    public static function generate(int $length = 10): string
    {
        $maxIndex = strlen(self::ALPHABET) - 1;
        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return $password;
    }

    /**
     * Check whether a candidate manual password equals the student's identifier (NIS/NISN).
     */
    public static function matchesIdentifier(?string $password, ?string $identifier): bool
    {
        if ($password === null || $identifier === null) {
            return false;
        }

        $trimmedPassword = trim($password);
        $trimmedIdentifier = trim($identifier);

        return $trimmedPassword !== '' && $trimmedIdentifier !== '' && strcasecmp($trimmedPassword, $trimmedIdentifier) === 0;
    }

    /**
     * Store one-time initial credentials in cache (10 minutes) and return a single-use .xlsx download URL.
     *
     * @param  array<int, array{classroom?: string|null, name: string, email: string, identifier_number?: string|null, role?: string|null, initial_password: string}>  $credentials
     */
    public static function issueOneTimeDownloadUrl(int $actorId, array $credentials): string
    {
        $token = (string) Str::uuid();
        Cache::put('import_credentials_'.$token, [
            'user_id' => $actorId,
            'credentials' => $credentials,
        ], now()->addMinutes(10));

        return route('users.import.credentials', ['token' => $token]);
    }
}
