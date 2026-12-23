<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Swagger API Docs — Kopi Anom (JWT Week 11)</title>
    <meta name="description" content="Dokumentasi interaktif OpenAPI / Swagger REST API Kopi Anom untuk pengujian endpoint dan autentikasi JWT.">
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
    <style>
        body {
            margin: 0;
            background: #fafafa;
        }
        .topbar-banner {
            background: #141413;
            color: #faf9f6;
            padding: 10px 20px;
            font-family: ui-sans-serif, system-ui, -apple-system, sans-serif;
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .topbar-banner a {
            color: #eae6de;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="topbar-banner">
        <div>
            <strong>Kopi Anom REST API — Week 11 JWT Authentication</strong>
            <span style="opacity: 0.75; margin-left: 8px;">Login di <code>POST /api/login</code> &rarr; copy <code>access_token</code> &rarr; klik tombol hijau <strong>Authorize</strong></span>
        </div>
        <a href="{{ route('beranda') }}">&larr; Beranda</a>
    </div>

    <div id="swagger-ui"></div>

    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
        window.onload = () => {
            window.ui = SwaggerUIBundle({
                url: '/openapi.json',
                dom_id: '#swagger-ui',
                deepLinking: true,
                persistAuthorization: true,
                docExpansion: 'list',
                defaultModelsExpandDepth: -1,
            });
        };
    </script>
</body>
</html>
