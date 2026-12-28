<script setup>
import { onMounted } from 'vue';
import { useSeo } from '../composables/useSeo';
import { getBootstrap } from '../bootstrap';
import SiteHeader from '../components/SiteHeader.vue';
import SiteFooter from '../components/SiteFooter.vue';

useSeo({
    title: 'Halaman tidak ditemukan — Kopi Anom',
    description: 'Halaman yang Anda cari tidak tersedia.',
    robots: 'noindex, nofollow',
});

// Reuse the same nav links the home payload provides, so the 404 keeps the
// site chrome (header + footer) identical to the rest of the SPA.
const boot = getBootstrap();
const navLinks = (boot?.data?.navLinks || []).map((l) => ({ ...l }));
const adminWhatsapp = boot?.data?.adminWhatsapp || '';

onMounted(() => {
    document.documentElement.classList.add('anom-anim-ready');
});
</script>

<template>
    <div class="min-h-screen bg-[#FBF9F5] text-[#181512] flex flex-col">
        <SiteHeader :nav-links="navLinks" />

        <main class="flex-1">
            <section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-24 sm:py-32 text-center">
                <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-[#8C7A66]">Halaman tidak ditemukan</p>
                <h1 class="mt-4 text-[64px] sm:text-[88px] font-extrabold leading-none tracking-tight text-[#181512]">404</h1>
                <p class="mt-5 text-sm sm:text-[15px] text-[#5C534A] leading-relaxed max-w-lg mx-auto">
                    Halaman yang Anda cari tidak tersedia atau sudah dipindahkan. Cek kembali alamatnya,
                    atau lanjutkan menjelajah katalog kopi kami.
                </p>

                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    <a
                        href="/"
                        class="inline-flex items-center gap-1.5 bg-[#141413] text-white text-sm font-bold px-6 py-3 rounded-lg hover:opacity-90 transition"
                    >
                        Kembali ke Beranda
                    </a>
                    <a
                        href="/batch"
                        class="inline-flex items-center gap-1.5 border border-[#D9D5CC] bg-white text-[#141413] text-sm font-bold px-6 py-3 rounded-lg hover:bg-[#F4F3EF] transition"
                    >
                        Lacak Batch
                    </a>
                </div>
            </section>
        </main>

        <SiteFooter :admin-whatsapp="adminWhatsapp" />
    </div>
</template>
