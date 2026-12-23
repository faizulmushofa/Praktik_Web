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
     * Allow admin panel and Swagger access only to authenticated admin users.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user() instanceof User ? Auth::user() : null;

        if ($user === null) {
            $token = $request->bearerToken()
                ?: $request->string('jwt_token')->toString()
                ?: (string) $request->cookie('kopi_anom_token', '');

            if ($token !== '') {
                $payload = $this->jwtService->verifyToken($token);

                if ($payload !== null) {
                    $user = User::find($payload['sub']);
                }
            }
        }

        if ($user === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect()
                ->route('login')
                ->withErrors([
                    'auth' => 'Silakan masuk sebagai Admin untuk mengakses halaman tersebut.',
                ]);
        }

        if (! $user->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Forbidden. Akses khusus admin.',
                ], 403);
            }

            abort(403, 'Akses ditolak. Halaman ini khusus Admin Kopi Anom.');
        }

        Auth::setUser($user);
        $request->setUserResolver(fn (): User => $user);

        return $next($request);
    }
}
