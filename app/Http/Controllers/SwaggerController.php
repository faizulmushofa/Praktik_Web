<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SwaggerController extends Controller
{
    /**
     * Serve the Swagger UI page (same SPA shell as /swagger).
     */
    public function index(): Response
    {
        return app(SpaShellController::class)->swagger();
    }
}
