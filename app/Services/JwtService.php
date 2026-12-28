<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

class JwtService
{
    /**
     * Generate an HS256 JSON Web Token for the given user.
     */
    public function generateToken(User $user): string
    {
        $now = now()->timestamp;
        $ttl = max(1, (int) config('auth.jwt.ttl', 3600));

        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $payload = [
            'sub' => $user->id,
            'userId' => $user->id,
            'email' => $user->email,
            'role' => $user->role ?? 'pelanggan',
            'iat' => $now,
            'exp' => $now + $ttl,
        ];

        $headerSegment = $this->base64UrlEncode((string) json_encode($header, JSON_THROW_ON_ERROR));
        $payloadSegment = $this->base64UrlEncode((string) json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha256', "{$headerSegment}.{$payloadSegment}", $this->resolveSecret(), true);

        // shortcut: stateless token has no server-side revocation list, upgrade to jti blacklist if instant logout revocation is needed
        return "{$headerSegment}.{$payloadSegment}.{$this->base64UrlEncode($signature)}";
    }

    /**
     * Verify an HS256 JWT and return its decoded payload when valid.
     *
     * @return array{sub: int, userId: int, email: string, role: string, iat: int, exp: int}|null
     */
    public function verifyToken(string $token): ?array
    {
        $segments = explode('.', trim($token));

        if (count($segments) !== 3) {
            return null;
        }

        [$headerSegment, $payloadSegment, $signatureSegment] = $segments;

        if ($headerSegment === '' || $payloadSegment === '' || $signatureSegment === '') {
            return null;
        }

        $expectedSignature = $this->base64UrlEncode(
            hash_hmac('sha256', "{$headerSegment}.{$payloadSegment}", $this->resolveSecret(), true),
        );

        if (! hash_equals($expectedSignature, $signatureSegment)) {
            return null;
        }

        $headerJson = $this->base64UrlDecode($headerSegment);
        $payloadJson = $this->base64UrlDecode($payloadSegment);

        if ($headerJson === null || $payloadJson === null) {
            return null;
        }

        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);

        if (! is_array($header) || ! is_array($payload)) {
            return null;
        }

        if (($header['alg'] ?? null) !== 'HS256' || ($header['typ'] ?? null) !== 'JWT') {
            return null;
        }

        if (! isset($payload['sub'], $payload['exp']) || ! is_numeric($payload['exp'])) {
            return null;
        }

        if ((int) $payload['exp'] < now()->timestamp) {
            return null;
        }

        return $payload;
    }

    private function resolveSecret(): string
    {
        $secret = (string) (config('auth.jwt.secret') ?: config('app.key'));

        if (str_starts_with($secret, 'base64:')) {
            $decoded = base64_decode(substr($secret, 7), true);
            if ($decoded !== false && $decoded !== '') {
                return $decoded;
            }
        }

        if ($secret === '') {
            throw new RuntimeException('JWT secret or APP_KEY must be configured.');
        }

        return $secret;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): ?string
    {
        $remainder = strlen($data) % 4;
        if ($remainder === 1) {
            return null;
        }

        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
