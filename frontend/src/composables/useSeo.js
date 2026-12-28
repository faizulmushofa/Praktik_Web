import { useHead } from '@unhead/vue';

/**
 * Apply per-page SEO metadata via @unhead/vue.
 * Mirrors the server-rendered shell so client-side navigation keeps tags fresh.
 */
export function useSeo({ title, description, canonical, robots = 'index, follow', ogImage, jsonLd } = {}) {
    const head = {
        title: title || 'Kopi Anom',
        meta: [
            { name: 'description', content: description || '' },
            { name: 'robots', content: robots },
            { property: 'og:title', content: title || 'Kopi Anom' },
            { property: 'og:description', content: description || '' },
            { property: 'og:url', content: canonical || '' },
            { property: 'og:type', content: 'website' },
            { property: 'og:locale', content: 'id_ID' },
            { property: 'og:site_name', content: 'Kopi Anom' },
        ],
        link: canonical ? [{ rel: 'canonical', href: canonical }] : [],
    };

    if (ogImage) {
        head.meta.push({ property: 'og:image', content: ogImage });
    }

    if (jsonLd) {
        head.script = [
            {
                type: 'application/ld+json',
                innerHTML: JSON.stringify(jsonLd),
            },
        ];
    }

    useHead(head);
}
