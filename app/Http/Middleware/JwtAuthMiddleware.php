<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthMiddleware
{
    public function __construct(
        private JwtService $jwtService,
    ) {}

    /**
     * Verify the Bearer JWT on incoming API requests.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authorization = trim((string) $request->header('Authorization', ''));

        if ($authorization === '') {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $token = $request->bearerToken();

        if ($token === null || trim($token) === '') {
            return response()->json([
                'message' => 'Token is invalid.',
            ], 401);
        }

        $payload = $this->jwtService->verifyToken($token);

        if ($payload === null) {
            return response()->json([
                'message' => 'Token is invalid.',
            ], 401);
        }

        $user = User::find($payload['sub']);

        if (! $user) {
            return response()->json([
                'message' => 'Token is invalid.',
            ], 401);
        }

        Auth::setUser($user);
        $request->setUserResolver(fn (): User => $user);

        return $next($request);
    }
}
