<script setup>
import { computed } from 'vue';

const props = defineProps({
    adminWhatsapp: { type: String, default: '' },
});

// Encode the WhatsApp consultation message exactly like the Blade rawurlencode().
const waHref = computed(() => {
    const text = `Halo Tim Roastery Kopi Anom, saya ingin konsultasi pasokan biji kopi rutin / harga khusus mitra kedai.\n\nNama: \nNama Kedai/Usaha: \nKota: \nKebutuhan (kg/bulan): `;
    return `https://wa.me/${props.adminWhatsapp}?text=${encodeURIComponent(text)}`;
});
</script>

<template>
    <footer class="bg-[#111111] text-white">
        <div class="border-b border-[#242422]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <p class="text-xs text-[#C8C2BA]">
                    Punya kedai kopi atau butuh pasokan biji rutin dari Malang? Dapatkan harga khusus mitra kedai.
                </p>
                <a
                    :href="waHref"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-1.5 bg-white text-[#111111] text-xs font-bold px-5 py-2.5 rounded-full hover:bg-[#F3EFE8] transition shrink-0"
                >
                    <span>Hubungi Tim Roastery via WhatsApp</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-8 lg:gap-10">
                <div class="sm:col-span-2 lg:col-span-4">
                    <h2 class="text-sm font-extrabold uppercase tracking-wider text-white">
                        KOPI ANOM
                    </h2>
                    <p class="mt-3 text-xs text-[#8C857E] leading-relaxed max-w-xs">
                        Kopi satu desa dari lereng Malang. Dipetik merah, dijemur di atas para-para bersih, dan disangrai segar per batch kecil.
                    </p>
                </div>

                <div class="lg:col-span-3">
                    <h2 class="text-[11px] font-bold uppercase tracking-widest text-[#8C857E]">
                        Halaman Utama
                    </h2>
                    <ul class="mt-3.5 space-y-2.5 text-xs text-[#C8C2BA]">
                        <li>
                            <a href="/" class="hover:text-white transition-colors">
                                Beranda
                            </a>
                        </li>
                        <li>
                            <a href="/batch" class="hover:text-white transition-colors">
                                Lacak Batch
                            </a>
                        </li>
                        <li>
                            <a href="/login" class="hover:text-white transition-colors">
                                Masuk Akun
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="lg:col-span-2">
                    <h2 class="text-[11px] font-bold uppercase tracking-widest text-[#8C857E]">
                        Pintasan Cepat
                    </h2>
                    <ul class="mt-3.5 space-y-2.5 text-xs text-[#C8C2BA]">
                        <li>
                            <a href="/#katalog" class="hover:text-white transition-colors">
                                Katalog &amp; Custom Mix
                            </a>
                        </li>
                        <li>
                            <a href="/#seduh" class="hover:text-white transition-colors">
                                Panduan Seduh
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <h2 class="text-[11px] font-bold uppercase tracking-widest text-[#8C857E]">
                        ASAL &amp; KONTAK
                    </h2>
                    <ul class="mt-3.5 space-y-2.5 text-xs text-[#C8C2BA]">
                        <li>Kebun &amp; Roastery: Kabupaten Malang, Jawa Timur</li>
                        <li>Setiap kemasan dilengkapi QR Code pelacak batch.</li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>
</template>
