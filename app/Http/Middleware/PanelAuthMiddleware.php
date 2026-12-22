<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PanelAuthMiddleware
{
    public function __construct(
        private JwtService $jwtService,
    ) {}

    /**
     * Allow panel write requests authenticated via web session or a valid JWT.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::user() instanceof User) {
            return $next($request);
        }

        $token = $request->bearerToken()
            ?: $request->string('jwt_token')->toString()
            ?: (string) $request->cookie('kopi_anom_token', '');

        if ($token !== '') {
            $payload = $this->jwtService->verifyToken($token);

            if ($payload !== null) {
                $user = User::find($payload['sub']);

                if ($user !== null) {
                    Auth::setUser($user);
                    $request->setUserResolver(fn (): User => $user);

                    return $next($request);
                }
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return redirect()
            ->route('login')
            ->withErrors([
                'auth' => 'Silakan masuk terlebih dahulu untuk mengelola katalog produk.',
            ]);
    }
}
