import { ref, computed, watch } from 'vue';

/**
 * Port of the beranda.blade.php client-side logic:
 * cart ("nota"), custom blend, shipping lookup, invoice modal, customer persistence.
 */
export function useBeranda(props) {
    const productsData = computed(() => props.products || []);
    const defaultShippingCost = computed(() => props.shippingCost ?? 10000);
    const adminWhatsapp = computed(() => props.adminWhatsapp || '');

    const CART_STORAGE_KEY = 'kopi_anom_cart_v1';
    const CUSTOMER_STORAGE_KEY = 'kopi_anom_customer_v1';

    // ---- Cart ---------------------------------------------------------------
    const loadSavedCart = () => {
        try {
            const raw = localStorage.getItem(CART_STORAGE_KEY);
            if (!raw) return [];
            const parsed = JSON.parse(raw);
            return Array.isArray(parsed)
                ? parsed.filter((item) => item && item.key && item.name && Number(item.qty) > 0 && Number(item.price) >= 0)
                : [];
        } catch {
            return [];
        }
    };
    const saveCart = (items) => {
        try {
            localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(items));
        } catch {
            /* ignore */
        }
    };

    const cart = ref(loadSavedCart());

    // selected grind per product
    const selectedGrinds = ref({});
    (props.products || []).forEach((p) => {
        selectedGrinds.value[p.id] = p.default_grind;
    });
    function syncProductGrindUI(productId, grind) {
        selectedGrinds.value = { ...selectedGrinds.value, [productId]: grind };
    }

    // ---- Blend --------------------------------------------------------------
    const blendArabica = ref(70);
    const blendGrind = ref('Halus');
    const blendRobusta = computed(() => 100 - blendArabica.value);

    const arabicaBlendPrice = computed(() => {
        const found = (props.products || []).find((p) => String(p.name || '').toLowerCase().includes('arabica'));
        return Number(found?.price) || 85000;
    });
    const blendPrice = computed(() => arabicaBlendPrice.value);

    const blendFlavor = computed(() => {
        const arabica = blendArabica.value;
        if (arabica >= 80) {
            return { title: 'Wangi Floral & Sweet Citrus yang Cerah', desc: 'Cocok untuk V60, French Press, atau Kopi Hitam tanpa gula.' };
        }
        if (arabica >= 60) {
            return { title: 'Aroma Karamel & Citrus dengan Body Creamy', desc: 'Pas untuk Americano, V60 manis, maupun Es Kopi Susu.' };
        }
        if (arabica >= 40) {
            return { title: 'Seimbang: Manis Gula Aren & Cokelat Susu', desc: 'Andalan untuk Kopi Tubruk harian dan Es Kopi Susu Gula Aren.' };
        }
        return { title: 'Dark Cocoa Pekat dengan Body Tebal & Nendang', desc: 'Juara untuk Kopi Susu kekinian & seduhan Tubruk kental.' };
    });

    const blendSliderPct = computed(() => ((blendArabica.value - 10) / (90 - 10)) * 100);
    const blendSliderBg = computed(
        () => `linear-gradient(to right, #10B981 0%, #10B981 ${blendSliderPct.value}%, #D97706 ${blendSliderPct.value}%, #D97706 100%)`
    );

    function syncBlendUI(arabica) {
        blendArabica.value = Number(arabica);
    }

    // ---- Nota (cart summary) & Voucher --------------------------------------
    const voucherCodeInput = ref('');
    const appliedVoucher = ref(null);
    const voucherLoading = ref(false);
    const voucherError = ref('');
    const voucherSuccess = ref('');

    const totalQty = computed(() => cart.value.reduce((s, i) => s + i.qty, 0));
    const subtotal = computed(() => cart.value.reduce((s, i) => s + i.price * i.qty, 0));
    const discountAmount = computed(() => {
        if (!appliedVoucher.value || totalQty.value === 0) return 0;
        return Math.min(subtotal.value, Number(appliedVoucher.value.discount_amount) || 0);
    });
    const grandTotal = computed(() => (totalQty.value > 0 ? Math.max(0, subtotal.value + shippingCost.value - discountAmount.value) : 0));

    async function applyVoucher() {
        const code = (voucherCodeInput.value || '').trim().toUpperCase();
        voucherError.value = '';
        voucherSuccess.value = '';
        if (!code) {
            voucherError.value = 'Masukkan kode redeem terlebih dahulu.';
            return;
        }
        voucherLoading.value = true;
        try {
            let authToken = null;
            try {
                authToken = localStorage.getItem('kopi_anom_token');
            } catch {
                authToken = null;
            }
            const headers = { 'Content-Type': 'application/json', Accept: 'application/json' };
            if (authToken) {
                headers.Authorization = `Bearer ${authToken}`;
            }
            const res = await fetch('/api/vouchers/validate', {
                method: 'POST',
                headers,
                body: JSON.stringify({ code, subtotal: subtotal.value }),
            });
            const data = await res.json();
            if (!res.ok || !data?.valid) {
                appliedVoucher.value = null;
                voucherError.value = data?.message || 'Kode redeem tidak valid.';
                return;
            }
            appliedVoucher.value = {
                ...(data.voucher || { code }),
                discount_amount: Number(data.discount_amount ?? data.voucher?.discount_amount ?? 0),
            };
            voucherCodeInput.value = appliedVoucher.value.code;
            voucherSuccess.value = `${appliedVoucher.value.title || appliedVoucher.value.code} diterapkan (-${formatRupiah(discountAmount.value)})`;
        } catch {
            voucherError.value = 'Gagal memverifikasi kode redeem. Coba lagi.';
        } finally {
            voucherLoading.value = false;
        }
    }

    function removeVoucher() {
        appliedVoucher.value = null;
        voucherCodeInput.value = '';
        voucherError.value = '';
        voucherSuccess.value = '';
    }

    const formError = ref('');

    function addItemToCart(itemObj, qtyToAdd = 1) {
        const existing = cart.value.find((i) => i.key === itemObj.key);
        if (existing) {
            existing.qty += qtyToAdd;
        } else {
            cart.value.push({ ...itemObj, qty: qtyToAdd });
        }
        cart.value = [...cart.value];
        saveCart(cart.value);
        formError.value = '';
        maybeRefreshRates();
    }

    function addProduct(productId) {
        const product = (props.products || []).find((p) => p.id === productId);
        if (!product) return;
        const grind = selectedGrinds.value[productId] || product.default_grind;
        addItemToCart({
            key: `${product.id}__${grind}`,
            name: product.name,
            grind,
            weight: product.weight,
            price: product.price,
        });
    }

    function addCustomBlend() {
        const robusta = 100 - blendArabica.value;
        addItemToCart({
            key: `custom-blend-${blendArabica.value}-${robusta}__${blendGrind.value}`,
            name: `Racik Sendiri (${blendArabica.value}:${robusta})`,
            grind: blendGrind.value,
            weight: '200g',
            price: blendPrice.value,
        });
    }

    function decQty(idx) {
        const item = cart.value[idx];
        if (!item) return;
        if (item.qty > 1) item.qty -= 1;
        else cart.value.splice(idx, 1);
        cart.value = [...cart.value];
        saveCart(cart.value);
    }
    function incQty(idx) {
        const item = cart.value[idx];
        if (!item) return;
        item.qty += 1;
        cart.value = [...cart.value];
        saveCart(cart.value);
    }
    function removeItem(idx) {
        cart.value.splice(idx, 1);
        cart.value = [...cart.value];
        saveCart(cart.value);
    }

    // ---- Shipping -----------------------------------------------------------
    const shippingCost = ref(defaultShippingCost.value);
    const shippingLabel = ref('Ongkir (Malang)');
    const shippingEtd = ref('Estimasi pengiriman 2-3 hari kerja');
    const shippingStatusText = ref('Opsional: pilih tujuan untuk menghitung ongkir otomatis dari Malang.');
    const shippingServices = ref([]);
    const shippingServiceIndex = ref('');
    const destinationSearch = ref('');
    const destinationId = ref('');
    const destinationResults = ref([]);
    const showDestinationResults = ref(false);
    let lastFetchedWeight = null;

    function resetShippingToDefault(message = 'Opsional: pilih tujuan untuk menghitung ongkir otomatis dari Malang.') {
        shippingCost.value = defaultShippingCost.value;
        shippingLabel.value = 'Ongkir (Malang)';
        shippingEtd.value = 'Estimasi pengiriman 2-3 hari kerja';
        shippingServices.value = [];
        shippingServiceIndex.value = '';
        lastFetchedWeight = null;
        shippingStatusText.value = message;
    }

    function applySelectedService(idx) {
        const chosen = shippingServices.value[idx];
        if (!chosen) return;
        shippingCost.value = Number(chosen.cost) || defaultShippingCost.value;
        const codeLabel = (chosen.code || '').toUpperCase();
        shippingLabel.value = `Ongkir (${codeLabel} ${chosen.service})`.trim();
        shippingEtd.value = chosen.etd ? `Estimasi pengiriman ${chosen.etd}` : 'Estimasi mengikuti layanan kurir';
    }

    async function refreshShippingRates(weightOverride = null) {
        const destId = (destinationId.value || '').trim();
        if (!destId) return;
        const qty = totalQty.value;
        const weight = weightOverride || Math.max(200, qty * 200);
        lastFetchedWeight = weight;
        shippingStatusText.value = `Menghitung ongkir (${weight}g) dari Malang...`;
        try {
            const response = await fetch('/api/shipping/cost', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ destination_id: destId, weight }),
            });
            if (!response.ok) {
                resetShippingToDefault('Gagal mengambil tarif kurir, menggunakan ongkir default.');
                return;
            }
            const payload = await response.json();
            const rates = Array.isArray(payload?.data) ? payload.data : [];
            if (rates.length === 0) {
                resetShippingToDefault('Tarif kurir tidak ditemukan untuk tujuan ini, menggunakan ongkir default.');
                return;
            }
            shippingServices.value = rates;
            shippingServiceIndex.value = 0;
            shippingStatusText.value = `Tarif otomatis aktif (${weight}g) dari Malang.`;
            applySelectedService(0);
        } catch {
            resetShippingToDefault('Koneksi cek ongkir bermasalah, menggunakan ongkir default.');
        }
    }

    let destinationSearchTimer = null;
    function onDestinationInput(query) {
        destinationSearch.value = query;
        destinationId.value = '';
        clearTimeout(destinationSearchTimer);
        const q = query.trim();
        if (q.length < 2) {
            showDestinationResults.value = false;
            if (q.length === 0) resetShippingToDefault();
            return;
        }
        destinationSearchTimer = setTimeout(async () => {
            try {
                const res = await fetch(`/api/shipping/destinations?search=${encodeURIComponent(q)}`, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) return;
                const payload = await res.json();
                const list = Array.isArray(payload?.data) ? payload.data : [];
                destinationResults.value = list;
                showDestinationResults.value = true;
            } catch {
                /* ignore */
            }
        }, 300);
    }

    function pickDestination(loc) {
        destinationSearch.value = loc.label;
        destinationId.value = loc.id;
        if (loc.zip_code) {
            customer.value.postalCode = loc.zip_code;
            saveCustomer();
        }
        showDestinationResults.value = false;
        refreshShippingRates();
    }

    function onServiceChange(value) {
        shippingServiceIndex.value = value;
        const idx = Number(value);
        if (!Number.isNaN(idx)) applySelectedService(idx);
    }

    function maybeRefreshRates() {
        const totalWeightGrams = Math.max(200, totalQty.value * 200);
        if (destinationId.value && lastFetchedWeight !== totalWeightGrams) {
            refreshShippingRates(totalWeightGrams);
        }
    }

    // ---- Customer persistence ----------------------------------------------
    const customer = ref({ name: '', address: '', postalCode: '', phone: '' });
    function loadSavedCustomer() {
        try {
            const raw = localStorage.getItem(CUSTOMER_STORAGE_KEY);
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (parsed && typeof parsed === 'object') {
                if (typeof parsed.name === 'string') customer.value.name = parsed.name;
                if (typeof parsed.address === 'string') customer.value.address = parsed.address;
                if (typeof parsed.postalCode === 'string') customer.value.postalCode = parsed.postalCode;
                if (typeof parsed.phone === 'string') customer.value.phone = parsed.phone;
            }
        } catch {
            /* ignore */
        }
    }
    function saveCustomer() {
        try {
            localStorage.setItem(CUSTOMER_STORAGE_KEY, JSON.stringify({
                name: customer.value.name || '',
                address: customer.value.address || '',
                postalCode: customer.value.postalCode || '',
                phone: customer.value.phone || '',
            }));
        } catch {
            /* ignore */
        }
    }
    loadSavedCustomer();

    // ---- Invoice / checkout -------------------------------------------------
    const showInvoice = ref(false);
    const invoice = ref({
        code: '',
        name: '',
        address: '',
        postalCode: '',
        phone: '',
        subtotal: 0,
        shippingLabel: '',
        shippingCost: 0,
        voucherCode: '',
        discountAmount: 0,
        grandTotal: 0,
        items: [],
        whatsappHref: '#',
    });
    const invoiceSubmitting = ref(false);

    const formatRupiah = (amount) => 'Rp ' + Number(amount).toLocaleString('id-ID');

    async function checkout() {
        if (cart.value.length === 0) {
            formError.value = 'Tambahkan minimal 1 varian kopi ke Nota Pesanan terlebih dahulu.';
            return;
        }
        const name = (customer.value.name || '').trim();
        const address = (customer.value.address || '').trim();
        const postalCode = (customer.value.postalCode || '').trim();
        const phone = (customer.value.phone || '').trim();
        if (!name || !address || !postalCode || !phone) {
            formError.value = 'Mohon lengkapi Nama Penerima, Alamat Lengkap, Kode Pos, dan Nomor Telepon.';
            return;
        }
        saveCustomer();
        formError.value = '';

        const sub = cart.value.reduce((sum, item) => sum + item.price * item.qty, 0);
        const appliedDiscount = discountAmount.value;
        const appliedCode = appliedVoucher.value?.code || null;
        const total = Math.max(0, sub + shippingCost.value - appliedDiscount);
        let invoiceCode = 'ANM-' + String(Math.floor(1000 + Math.random() * 9000));

        invoiceSubmitting.value = true;
        try {
            let authToken = null;
            try {
                authToken = localStorage.getItem('kopi_anom_token');
            } catch {
                authToken = null;
            }
            const chosenRate = shippingServices.value[Number(shippingServiceIndex.value)] || null;
            const courierName = chosenRate
                ? `${String(chosenRate.code || '').toUpperCase()} ${chosenRate.service}`.trim()
                : null;
            const etdText = chosenRate?.etd || null;

            const headers = { 'Content-Type': 'application/json', Accept: 'application/json' };
            if (authToken) {
                headers.Authorization = `Bearer ${authToken}`;
            }

            const response = await fetch('/api/orders', {
                method: 'POST',
                headers,
                body: JSON.stringify({
                    customer_name: name,
                    customer_phone: phone,
                    customer_address: address,
                    customer_postal_code: postalCode,
                    shipping_cost: shippingCost.value,
                    courier: courierName,
                    estimated_arrival: etdText,
                    voucher_code: appliedCode,
                    source: 'beranda',
                    items: cart.value.map((item) => ({
                        name: item.name,
                        grind: item.grind || null,
                        weight: item.weight || '200g',
                        price: Number(item.price),
                        qty: Number(item.qty),
                        batch_code: item.batch_code || null,
                    })),
                }),
            });
            if (response.status === 422) {
                const errData = await response.json();
                const firstError = errData?.errors ? Object.values(errData.errors).flat()[0] : null;
                formError.value = firstError || errData?.message || 'Data pesanan tidak valid.';
                return;
            }
            if (response.ok) {
                const result = await response.json();
                if (result?.data?.invoice_number) {
                    invoiceCode = String(result.data.invoice_number).replace(/^#/, '');
                }
            }
        } catch {
            /* ignore network error, still show invoice */
        } finally {
            invoiceSubmitting.value = false;
        }

        const waLines = [
            `Halo Tim Roastery *Kopi Anom*, saya ingin konfirmasi pesanan:`,
            `No. Invoice: *#${invoiceCode}*`,
            ``,
            `*Rincian Pesanan:*`,
            ...cart.value.map((item) => `- ${item.qty}x ${item.name} (${item.grind}, ${item.weight}) = ${formatRupiah(item.price * item.qty)}`),
            ``,
            `Subtotal: ${formatRupiah(sub)}`,
            `${shippingLabel.value}: ${formatRupiah(shippingCost.value)}`,
            ...(appliedDiscount > 0 ? [`Diskon Voucher (${appliedCode}): -${formatRupiah(appliedDiscount)}`] : []),
            `*Total Bayar: ${formatRupiah(total)}*`,
            ``,
            `*Data Pengiriman:*`,
            `Nama: ${name}`,
            `Alamat: ${address}`,
            `Kode Pos: ${postalCode}`,
            `Telepon: ${phone}`,
        ];

        invoice.value = {
            code: invoiceCode,
            name,
            address,
            postalCode,
            phone,
            subtotal: sub,
            shippingLabel: shippingLabel.value,
            shippingCost: shippingCost.value,
            voucherCode: appliedCode || '',
            discountAmount: appliedDiscount,
            grandTotal: total,
            items: cart.value.map((item) => ({ ...item })),
            whatsappHref: `https://wa.me/${adminWhatsapp.value}?text=${encodeURIComponent(waLines.join('\n'))}`,
        };
        showInvoice.value = true;
    }

    function closeInvoice() {
        showInvoice.value = false;
    }

    return {
        // cart/grind
        cart, selectedGrinds, syncProductGrindUI, addProduct, addCustomBlend,
        decQty, incQty, removeItem, totalQty, subtotal, discountAmount, grandTotal, formError,
        // voucher
        voucherCodeInput, appliedVoucher, voucherLoading, voucherError, voucherSuccess,
        applyVoucher, removeVoucher,
        // blend
        blendArabica, blendGrind, blendRobusta, blendPrice, blendFlavor,
        blendSliderPct, blendSliderBg, syncBlendUI,
        // shipping
        shippingCost, shippingLabel, shippingEtd, shippingStatusText,
        shippingServices, shippingServiceIndex, destinationSearch, destinationId,
        destinationResults, showDestinationResults, onDestinationInput,
        pickDestination, onServiceChange, refreshShippingRates,
        // customer
        customer, saveCustomer,
        // invoice
        showInvoice, invoice, invoiceSubmitting, checkout, closeInvoice,
        formatRupiah,
    };
}
