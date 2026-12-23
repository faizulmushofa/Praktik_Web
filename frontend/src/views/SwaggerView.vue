<script setup>
import { onMounted, onBeforeUnmount } from 'vue';
import { useSeo } from '../composables/useSeo';

useSeo({
    title: 'Swagger API Docs — Kopi Anom (JWT Week 11)',
    description: 'Dokumentasi interaktif OpenAPI / Swagger REST API Kopi Anom untuk pengujian endpoint dan autentikasi JWT.',
    robots: 'noindex, nofollow',
});

// Port of resources/views/swagger.blade.php: it injects the Swagger UI
// stylesheet + bundle from unpkg, then initialises SwaggerUIBundle against
// /openapi.json (deepLinking, persistAuthorization, docExpansion: 'list',
// defaultModelsExpandDepth: -1).
let cssEl = null;
let scriptEl = null;

function initSwagger() {
    if (!window.SwaggerUIBundle) return;
    window.ui = window.SwaggerUIBundle({
        url: '/openapi.json',
        dom_id: '#swagger-ui',
        deepLinking: true,
        persistAuthorization: true,
        docExpansion: 'list',
        defaultModelsExpandDepth: -1,
    });
}

onMounted(() => {
    cssEl = document.createElement('link');
    cssEl.rel = 'stylesheet';
    cssEl.href = 'https://unpkg.com/swagger-ui-dist@5/swagger-ui.css';
    document.head.appendChild(cssEl);

    scriptEl = document.createElement('script');
    scriptEl.src = 'https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js';
    scriptEl.onload = () => initSwagger();
    document.body.appendChild(scriptEl);
});

onBeforeUnmount(() => {
    cssEl?.remove();
    scriptEl?.remove();
});
</script>

<template>
    <div class="swagger-page">
        <div class="topbar-banner">
            <div>
                <strong>Kopi Anom REST API — Week 11 JWT Authentication</strong>
                <span style="opacity: 0.75; margin-left: 8px;">
                    Login di <code>POST /api/login</code> &rarr; copy <code>access_token</code> &rarr; klik tombol hijau <strong>Authorize</strong>
                </span>
            </div>
            <a href="/">&larr; Beranda</a>
        </div>

        <div id="swagger-ui"></div>
    </div>
</template>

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
