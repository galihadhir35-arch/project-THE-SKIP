/* ==========================================================================
   MerchVerse — App (Full PHP/MySQL Backend Version)
   Client-side logic using AJAX/JSON API calls to PHP backend
   Data source: Server-side API (no more localStorage for transactions)
   ========================================================================== */

const MV_BASE = window.MV_BASE || '/merchverse/';
const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
const bind = (target, type, handler) => jQuery(target).on(type, (ev) => handler(ev.originalEvent || ev));

function baseUrl(path = '') {
    return MV_BASE + String(path).replace(/^\/+/, '');
}

function safeNextUrl(rawNext) {
    if (!rawNext || typeof rawNext !== 'string') return null;
    let next = rawNext.trim();
    if (!next || /^([a-z][a-z0-9+.-]*:|\/\/)/i.test(next) || next.includes('\\')) {
        return null;
    }
    if (MV_BASE !== '/' && next.startsWith(MV_BASE)) {
        next = next.slice(MV_BASE.length);
    }
    next = next.replace(/^\/+/, '');
    if (!next || /^([a-z][a-z0-9+.-]*:|\/\/)/i.test(next)) {
        return null;
    }
    return baseUrl(next);
}

function apiUrl(endpoint) {
    return baseUrl('api/' + String(endpoint).replace(/^\/+/, ''));
}

function assetUrl(path = '') {
    return baseUrl('assets/' + String(path).replace(/^\/+/, ''));
}

function imageUrl(path) {
    if (!path) return assetUrl('images/products/placeholder.svg');
    if (/^(https?:|data:|\/)/.test(path)) return encodeURI(path);
    if (path.startsWith('assets/')) return baseUrl(encodeURI(path));
    return assetUrl(encodeURI(path));
}

function formatPrice(n) {
    return 'Rp ' + Number(n).toLocaleString('id-ID');
}

function escapeHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatDate(iso) {
    if (!iso) return "—";
    try {
        return new Intl.DateTimeFormat("id-ID", { dateStyle: "medium", timeStyle: "short" }).format(new Date(iso));
    } catch (e) {
        return iso;
    }
}

function formatDateShort(iso) {
    if (!iso) return "—";
    try {
        return new Intl.DateTimeFormat("id-ID", { dateStyle: "medium" }).format(new Date(iso));
    } catch (e) {
        return iso;
    }
}

/* ---------- API Helper ---------- */
const Api = {
    request(endpoint, options = {}) {
        const url = apiUrl(endpoint);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const method = (options.method || 'GET').toUpperCase();
        const isFormData = options.body instanceof FormData;
        let data = options.body;
        let contentType = false;
        let processData = true;

        if (!isFormData && data && typeof data === 'object') {
            data = JSON.stringify(data);
            contentType = 'application/json';
            processData = false;
        }

        return new Promise((resolve, reject) => {
            jQuery.ajax({
                url,
                method,
                data,
                contentType,
                processData,
                headers: { 'X-CSRF-Token': csrfToken },
                xhrFields: { withCredentials: true },
                dataType: 'json',
                success: (data) => resolve(data),
                error: (xhr) => {
                    const status = xhr.status || 0;
                    let payload = xhr.responseJSON;
                    if (!payload && xhr.responseText) {
                        try { payload = JSON.parse(xhr.responseText); } catch (_) { payload = null; }
                    }
                    if (payload && typeof payload === 'object' && typeof payload.message === 'string') {
                        resolve({ ...payload, success: false });
                        return;
                    }
                    const message = `Server mengembalikan respons tidak valid (HTTP ${status})`;
                    console.error(`API Error (${endpoint}):`, xhr);
                    reject(new Error(message));
                }
            });
        });
    },

    get(endpoint) {
        return this.request(endpoint, { method: 'GET' });
    },

    post(endpoint, data) {
        return this.request(endpoint, { method: 'POST', body: data });
    },

    put(endpoint, data) {
        return this.request(endpoint, { method: 'PUT', body: data });
    },

    delete(endpoint, data) {
        return this.request(endpoint, { method: 'DELETE', body: data });
    },

    // Form data for file uploads
    postForm(endpoint, formData) {
        const url = apiUrl(endpoint);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        formData.append('csrf_token', csrfToken);

        return new Promise((resolve) => {
            jQuery.ajax({
                url,
                method: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                headers: { 'X-CSRF-Token': csrfToken },
                xhrFields: { withCredentials: true },
                dataType: 'json',
                success: (data) => resolve(data),
                error: (xhr) => {
                    const status = xhr.status || 0;
                    let payload = xhr.responseJSON;
                    if (!payload && xhr.responseText) {
                        try { payload = JSON.parse(xhr.responseText); } catch (_) { payload = null; }
                    }
                    const message = payload && typeof payload.message === 'string'
                        ? payload.message
                        : `Server mengembalikan respons tidak valid (HTTP ${status})`;
                    resolve({ success: false, message });
                }
            });
        });
    }
};

/* ---------- Auth State ---------- */
const Auth = {
    user: null,
    listeners: [],

    async load() {
        try {
            const response = await Api.get('auth/me.php');
            if (response.success) {
                this.user = response.data;
                this.notifyListeners();
                return this.user;
            }
        } catch (e) {
            this.user = null;
        }
        this.notifyListeners();
        return null;
    },

    async login(email, password) {
        const response = await Api.post('auth/login.php', { email, password });
        if (response.success) {
            if (response.data?.csrf_token) {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.content = response.data.csrf_token;
            }
            this.user = response.data;
            this.notifyListeners();
            return this.user;
        }
        throw new Error(response.message);
    },

    async register(name, email, password, confirmPassword) {
        const response = await Api.post('auth/register.php', {
            name, email, password, confirm_password: confirmPassword
        });
        if (response.success) {
            if (response.data?.csrf_token) {
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.content = response.data.csrf_token;
            }
            this.user = response.data;
            this.notifyListeners();
            return this.user;
        }
        throw new Error(response.message);
    },

    async logout() {
        await Api.post('auth/logout.php', {});
        this.user = null;
        this.notifyListeners();
    },

    onChange(callback) {
        this.listeners.push(callback);
    },

    notifyListeners() {
        this.listeners.forEach(cb => cb(this.user));
    },

    isAdmin() {
        return !!this.user && this.user.role === 'admin';
    },

    isBuyer() {
        return !!this.user && this.user.role === 'buyer';
    },

    requireAdmin() {
        if (!this.user) {
            const next = location.pathname.replace(MV_BASE, "") + location.search;
            location.href = baseUrl("login.php?next=" + encodeURIComponent(next));
            return false;
        }
        if (this.user.role !== 'admin') {
            alert("Akses admin ditolak. Silakan masuk dengan akun admin.");
            location.href = baseUrl("index.php");
            return false;
        }
        return true;
    },

    requireRole(role) {
        if (!this.user) {
            const next = location.pathname.replace(MV_BASE, "") + location.search;
            location.href = baseUrl("login.php?next=" + encodeURIComponent(next));
            return false;
        }
        if (role && this.user.role !== role && !(role === 'buyer' && this.user.role === 'admin')) {
            location.href = baseUrl("index.php");
            return false;
        }
        return true;
    }
};

/* ---------- Cart (Server-side session) ---------- */
const Cart = {
    items: [],
    loading: false,

    async load() {
        if (this.loading) return;
        if (!Auth.user) {
            this.items = [];
            return;
        }
        this.loading = true;
        try {
            const response = await Api.get('cart/get.php');
            if (response.success) {
                this.items = response.data.items || [];
                this.notifyChange();
            }
        } catch (e) {
            console.error('Failed to load cart:', e);
        } finally {
            this.loading = false;
        }
    },

    async add(productId, variantId, quantity = 1) {
        const response = await Api.post('cart/add.php', { product_id: productId, variant_id: variantId, quantity });
        if (response.success) {
            await this.load();
            return true;
        }
        throw new Error(response.message);
    },

    async update(productId, variantId, quantity) {
        const action = quantity < 1 ? 'remove' : 'update';
        const response = await Api.post('cart/update.php', { product_id: productId, variant_id: variantId, quantity, action });
        if (response.success) {
            await this.load();
            return true;
        }
        throw new Error(response.message);
    },

    async setQuantity(productId, variantId, quantity) {
        return this.update(productId, variantId, quantity);
    },

    async remove(productId, variantId) {
        return this.update(productId, variantId, 0);
    },

    async clear() {
        // Clear by removing all items
        for (const item of this.items) {
            await this.remove(item.product_id, item.variant_id);
        }
    },

    count() {
        return this.items.reduce((sum, i) => sum + i.quantity, 0);
    },

    subtotal() {
        return this.items.reduce((sum, i) => sum + i.unit_price * i.quantity, 0);
    },

    getItems() {
        return this.items;
    },

    listeners: [],
    onChange(callback) {
        this.listeners.push(callback);
    },
    notifyChange() {
        this.listeners.forEach(cb => cb(this));
        // Update badge in header & mobile tab bar
        const total = this.count();
        $$('#navCartBadge, #tabCartBadge').forEach(el => {
            el.textContent = total;
        });
    }
};

/* ---------- UI Helpers ---------- */
function statusBadge(kind, status) {
    const labels = {
        order: {
            awaiting_payment: 'Menunggu Pembayaran',
            payment_review: 'Verifikasi Pembayaran',
            processing: 'Diproses',
            shipped: 'Dikirim',
            completed: 'Selesai',
            cancelled: 'Dibatalkan'
        },
        payment: {
            awaiting_proof: 'Menunggu Bukti',
            pending_verification: 'Menunggu Verifikasi',
            verified: 'Terverifikasi',
            rejected: 'Ditolak'
        },
        custom: {
            submitted: 'Dikirim',
            under_review: 'Ditinjau',
            revision_requested: 'Perlu Revisi',
            approved: 'Disetujui',
            rejected: 'Ditolak',
            ordered: 'Sudah Dipesan'
        }
    };

    const tones = {
        order: {
            awaiting_payment: 'warning',
            payment_review: 'attention',
            processing: 'info',
            shipped: 'success',
            completed: 'success',
            cancelled: 'critical'
        },
        payment: {
            awaiting_proof: 'warning',
            pending_verification: 'attention',
            verified: 'success',
            rejected: 'critical'
        },
        custom: {
            submitted: 'neutral',
            under_review: 'attention',
            revision_requested: 'warning',
            approved: 'success',
            rejected: 'critical',
            ordered: 'success'
        }
    };

    const label = labels[kind]?.[status] || status || '—';
    const tone = tones[kind]?.[status] || 'neutral';
    return `<span class="status-pill status-pill--${tone}">${escapeHtml(label)}</span>`;
}

function statusLabelText(kind, status) {
    const html = statusBadge(kind, status);
    return html.replace(/<[^>]*>/g, '').replace(/&amp;/g, '&');
}

function toast(message, type = 'success') {
    let $el = jQuery('#mv-toast');
    if (!$el.length) $el = jQuery('<div id="mv-toast" class="toast"></div>').appendTo('body');
    $el
        .attr('class', 'toast is-visible ' + (type === 'error' ? 'toast--error' : 'toast--success'))
        .text(message);
    clearTimeout($el.data('timer'));
    $el.data('timer', setTimeout(() => $el.removeClass('is-visible'), 2600));
}

function openModal(html) {
    const $modal = jQuery('#app-modal');
    if (!$modal.length) return;
    jQuery('#app-modal-content').html(html);
    bootstrap.Modal.getOrCreateInstance($modal[0]).show();
}

function closeModal() {
    const $modal = jQuery('#app-modal');
    if (!$modal.length) return;
    bootstrap.Modal.getOrCreateInstance($modal[0]).hide();
}

function compressImage(file, maxDim = 1200, quality = 0.8) {
    return new Promise((resolve, reject) => {
        if (!file || !/^image\//.test(file.type)) {
            reject(new Error('Format file tidak didukung.'));
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            reject(new Error('Ukuran file maksimal 5 MB.'));
            return;
        }
        const reader = new FileReader();
        reader.onerror = () => reject(new Error('Gagal membaca file.'));
        reader.onload = (ev) => {
            const img = new Image();
            img.onerror = () => reject(new Error('Gambar tidak dapat dibaca.'));
            img.onload = () => {
                const scale = Math.min(1, maxDim / Math.max(img.width, img.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(img.width * scale));
                canvas.height = Math.max(1, Math.round(img.height * scale));
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                resolve(canvas.toDataURL('image/jpeg', quality));
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    });
}

function categoryLabel(id) {
    const map = { apparel: 'Apparel', accessories: 'Accessories', collectibles: 'Collectibles', custom: 'Custom' };
    return map[id] || id;
}

function emptyState(iconName, title, text, actionHtml = '') {
    const icons = {
        alert: '<path d="M12 4 2.5 20h19z"/><path d="M12 10v4"/><circle cx="12" cy="17" r="0.6" fill="currentColor" stroke="none"/>',
        palette: '<path d="M12 3a9 9 0 0 0 0 18 2 2 0 0 0 1.6-3.2 2 2 0 0 1 1.6-3.2H18a3 3 0 0 0 3-3 9 9 0 0 0-9-8.6Z"/>',
        lock: '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        box: '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5 12 12l8-4.5M12 12v9"/>',
        search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        cart: '<path d="M3 4h2l2.4 11.2A2 2 0 0 0 9.4 17h8.2a2 2 0 0 0 2-1.6L21 8H6"/><circle cx="9.5" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/>'
    };
    const iconBody = icons[iconName] || icons.box;
    return `
        <div class="empty-state">
            <div class="empty-state__icon"><svg class="icon icon--lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${iconBody}</svg></div>
            <h3>${escapeHtml(title)}</h3>
            <p>${escapeHtml(text)}</p>
            ${actionHtml}
        </div>`;
}

/* ---------- Product Card ---------- */
function productCard(product) {
    const stock = product.total_stock || 0;
    const available = product.in_stock && stock > 0;
    const isCustom = product.product_type === 'custom_base';
    const stockBadge = available
        ? `<span class="card__stock card__stock--ok">Tersedia · ${stock} unit</span>`
        : `<span class="card__stock card__stock--out">Stok habis</span>`;
    const tag = isCustom ? 'Custom' : categoryLabel(product.category);
    const tagClass = isCustom ? 'card__tag card__tag--custom' : 'card__tag';
    const action = isCustom
        ? `<a href="${baseUrl('custom/studio.php')}" class="btn btn--dark btn--sm w-100">Buat Custom</a>`
        : available
            ? `<button class="btn btn--primary btn--sm w-100" data-action="add-to-cart" data-id="${escapeHtml(product.id)}">Tambah ke Keranjang</button>`
            : `<button class="btn btn--outline btn--sm w-100" disabled>Stok Habis</button>`;
    return `
        <div class="col-6 col-md-4 col-xl-3 d-flex">
        <article class="card product-card w-100" data-id="${escapeHtml(product.id)}"${isCustom ? ' data-product-type="custom_base"' : ''}>
            <a class="card__media" href="${baseUrl('shop/detail.php?id=' + encodeURIComponent(product.id))}" aria-label="Lihat ${escapeHtml(product.name)}">
                <img src="${imageUrl(product.cover)}" alt="${escapeHtml(product.name)}" loading="lazy" onerror="this.onerror=null;this.src='${assetUrl('images/products/placeholder.svg')}';">
                <span class="${escapeHtml(tagClass)}">${escapeHtml(tag)}</span>
            </a>
            <div class="card__body">
                <h3 class="card__title">
                    <a href="${baseUrl('shop/detail.php?id=' + encodeURIComponent(product.id))}">${escapeHtml(product.name)}</a>
                </h3>
                <div class="card__price">${formatPrice(product.price)}</div>
                ${stockBadge}
            </div>
            <div class="card__actions">${action}</div>
        </article>
        </div>`;
}

function bindQuickAdd(root = document) {
    jQuery(root).off('click.quickadd').on('click.quickadd', '[data-action="add-to-cart"]', async function () {
        const $btn = jQuery(this);
        if ($btn.prop('disabled')) return;
        const productId = $btn.data('id');

        try {
            // Fetch product to get default variant
            const response = await Api.get(`products.php?id=${encodeURIComponent(productId)}`);
            if (!response.success) throw new Error('Produk tidak ditemukan');

            const product = response.data.product;
            const variants = response.data.variants || [];
            const variant = variants.find(v => v.is_active && v.stock_qty > 0);

            if (!variant) {
                toast('Stok tidak mencukupi.', 'error');
                return;
            }

            if (product.product_type !== 'official') {
                toast('Produk custom dipesan melalui Custom Studio.', 'info');
                return;
            }

            await Cart.add(productId, variant.id, 1);
            toast(`${product.name} ditambahkan ke keranjang.`);

            const original = $btn.text();
            $btn.text('Ditambahkan ✓').prop('disabled', true);
            setTimeout(() => $btn.text(original).prop('disabled', false), 1000);
        } catch (e) {
            toast(e.message || 'Gagal menambahkan ke keranjang.', 'error');
        }
    });
}

/* ---------- Header / Nav ---------- */
async function initHeader() {
    Cart.onChange(() => {
        const count = Cart.count();
        jQuery('#navCartBadge, #tabCartBadge').text(count);
    });
}

/* ---------- Home Page ---------- */
async function initHome() {
    const $grid = jQuery('#featured-grid');
    if (!$grid.length) return;

    try {
        const response = await Api.get('products.php?type=official&limit=4&sort=featured');
        if (response.success) {
            const featured = response.data.filter(p => p.featured);
            $grid.html(featured.map(productCard).join(''));
            bindQuickAdd($grid[0]);
        }
    } catch (e) {
        console.error('Failed to load featured products:', e);
    }

    try {
        const response = await Api.get('products.php?type=official');
        if (response.success) {
            jQuery('#home-product-count').text(response.meta.total);
        }
    } catch (e) {}
}

/* ---------- Catalog ---------- */
function initCatalog() {
    const $grid = jQuery('#product-grid');
    if (!$grid.length) return;

    const $search = jQuery('#search-input');
    const $sort = jQuery('#sort-select');
    const $chips = jQuery('.filter-chip[data-category]');
    const $count = jQuery('#results-count');
    const $empty = jQuery('#empty-state');

    const params = new URLSearchParams(location.search);
    const initialCategory = params.get('category');
    const valid = $chips.filter((_, c) => c.dataset.category === initialCategory).length > 0;
    let category = initialCategory && valid ? initialCategory : 'all';
    if (params.get('q')) $search.val(params.get('q'));
    $chips.each((_, c) => jQuery(c).toggleClass('active', c.dataset.category === category));

    let debounceTimer;
    async function render() {
        try {
            let type = 'all';
            if (category === 'all') type = 'all';

            const query = ($search.val() || '').trim();
            const sort = $sort.val() || 'featured';

            let url = `products.php?type=${type}&sort=${sort}&limit=50`;
            if (category !== 'all') url += `&category=${category}`;
            if (query) url += `&q=${encodeURIComponent(query)}`;

            const response = await Api.get(url);
            if (!response.success) throw new Error('Gagal memuat produk');

            let products = response.data;

            // Client-side sort fallback
            if (sort === 'price-asc') products.sort((a, b) => a.price - b.price);
            else if (sort === 'price-desc') products.sort((a, b) => b.price - a.price);
            else if (sort === 'name') products.sort((a, b) => a.name.localeCompare(b.name));

            $grid.html(products.map(productCard).join(''));
            $count.text(`${response.meta.total} produk ditemukan`);
            $empty.prop('hidden', products.length > 0).css('display', products.length ? 'none' : 'block');
            bindQuickAdd($grid[0]);
        } catch (e) {
            console.error('Catalog render error:', e);
            toast('Gagal memuat katalog.', 'error');
        }
    }

    $chips.on('click', function () {
        $chips.removeClass('active');
        jQuery(this).addClass('active');
        category = this.dataset.category;
        render();
    });

    $search.on('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(render, 300);
    });
    $sort.on('change', render);

    render();
}

/* ---------- Product Detail ---------- */
async function initProductDetail() {
    const root = $('#product-detail-root');
    if (!root) return;

    const id = new URLSearchParams(location.search).get('id');
    if (!id) return;

    try {
        const response = await Api.get(`products.php?id=${encodeURIComponent(id)}`);
        if (!response.success) throw new Error('Produk tidak ditemukan');

        const product = response.data.product;
        const variants = response.data.variants || [];
        const images = response.data.images || [];

        const available = product.in_stock && (product.total_stock || 0) > 0;
        const activeVariants = variants.filter(v => v.is_active);
        const imageList = images.length ? images.map(i => i.file_path) : [product.cover_image];

        const thumbs = imageList
            .map((img, i) => `
                <button type="button" class="gallery__thumb ${i === 0 ? 'is-active' : ''}" data-src="${imageUrl(img)}" aria-label="Gambar ${i + 1}">
                    <img src="${imageUrl(img)}" alt="${escapeHtml(product.name)} ${i + 1}" onerror="this.onerror=null;this.src='${assetUrl('images/products/placeholder.svg')}';">
                </button>`)
            .join('');

        const variantOptions = activeVariants
            .map((v, i) => {
                const unit = product.base_price + (v.price_adjustment || 0);
                return `
                    <label class="variant-option ${v.stock_qty < 1 ? 'is-disabled' : ''}">
                        <input type="radio" name="variant" value="${escapeHtml(v.id)}" ${i === 0 ? 'checked' : ''} ${v.stock_qty < 1 ? 'disabled' : ''}>
                        <span class="variant-option__main">
                            <strong>${escapeHtml(v.size)} · ${escapeHtml(v.color)}</strong>
                            <small>SKU ${escapeHtml(v.sku)} · Stok ${v.stock_qty}</small>
                        </span>
                        <span class="variant-option__price">${formatPrice(unit)}</span>
                    </label>`;
            })
            .join('');

        const relatedResponse = await Api.get(`products.php?category=${product.category_slug}&type=official&limit=3`);
        const related = (relatedResponse.success ? relatedResponse.data : []).filter(p => p.id !== product.id);

        root.innerHTML = `
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="${baseUrl('index.php')}">Home</a> / <a href="${baseUrl('shop.php')}">Shop</a> / <span>${escapeHtml(product.name)}</span>
            </nav>
            <div class="detail-grid row g-4 align-items-start">
                <div class="col-12 col-lg-6">
                <div class="gallery card">
                    <div class="gallery__main">
                        <img id="gallery-main" src="${imageUrl(imageList[0])}" alt="${escapeHtml(product.name)}" onerror="this.onerror=null;this.src='${assetUrl('images/products/placeholder.svg')}';">
                    </div>
                    ${imageList.length > 1 ? `<div class="gallery__thumbs">${thumbs}</div>` : ''}
                </div>
                </div>
                <div class="col-12 col-lg-6">
                <div class="panel detail-panel">
                    <span class="detail-cat">${escapeHtml(categoryLabel(product.category))}</span>
                    <h1>${escapeHtml(product.name)}</h1>
                    <div class="detail-price" id="variant-price">${formatPrice(product.base_price)}</div>
                    ${available ? `<span class="badge badge--success">Tersedia</span>` : `<span class="badge badge--critical">Stok Habis</span>`}
                    <p class="detail-desc">${escapeHtml(product.description)}</p>

                    <form id="detail-form">
                        <div class="form-group">
                            <label>Varian</label>
                            <div class="variant-list">${variantOptions}</div>
                        </div>
                        <div class="form-group">
                            <label for="quantity">Kuantitas</label>
                            <div class="qty-control qty-control--sm">
                                <button type="button" class="qty-btn" data-qty="-1" aria-label="Kurangi">−</button>
                                <input type="number" id="quantity" value="1" min="1" max="${Math.min(activeVariants[0]?.stock_qty || 1, 99)}">
                                <button type="button" class="qty-btn" data-qty="1" aria-label="Tambah">+</button>
                            </div>
                            <p class="form-hint" id="variant-stock">Stok tersedia: ${activeVariants[0]?.stock_qty || 0}</p>
                        </div>
                        <button type="button" class="btn btn--primary w-100" id="add-to-cart-detail" data-id="${escapeHtml(product.id)}" ${available ? '' : 'disabled'}>
                            ${available ? 'Tambah ke Keranjang' : 'Stok Habis'}
                        </button>
                    </form>

                    <div class="detail-meta">
                        <p><strong>Total stok:</strong> ${product.total_stock || 0} unit</p>
                        <p><strong>Pengiriman:</strong> dihitung saat checkout dari tarif yang tersedia.</p>
                        <p><strong>Pembayaran:</strong> simulasi transfer, diverifikasi admin.</p>
                    </div>
                </div>
                </div>
            </div>
            ${related.length ? `<section class="section section--tight"><div class="toolbar"><h2>Produk Serupa</h2></div><div class="product-grid row g-3">${related.map(productCard).join('')}</div></section>` : ''}
        `;

        $$('.gallery__thumb', root).forEach(thumb => {
            bind(thumb, 'click', () => {
                $$('.gallery__thumb', root).forEach(t => t.classList.remove('is-active'));
                thumb.classList.add('is-active');
                $('#gallery-main').src = thumb.dataset.src;
            });
        });

        // Lightbox
        const galleryMain = $('#gallery-main');
        const lightbox = $('#product-lightbox');
        const lightboxImg = $('#lightbox-img');
        const lightboxClose = $('#lightbox-close');
        const lightboxCaption = $('#lightbox-caption');

        if (galleryMain && lightbox && lightboxImg && lightboxClose && lightboxCaption) {
            const openLightbox = () => {
                lightboxImg.src = galleryMain.src;
                lightboxCaption.textContent = galleryMain.alt || '';
                lightbox.classList.add('is-visible');
                lightbox.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            };
            const closeLightbox = () => {
                lightbox.classList.remove('is-visible');
                lightbox.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            };
            galleryMain.style.cursor = 'zoom-in';
            bind(galleryMain, 'click', openLightbox);
            bind(lightboxClose, 'click', closeLightbox);
            bind(lightbox, 'click', (e) => { if (e.target === lightbox) closeLightbox(); });
            bind(document, 'keydown', (e) => { if (e.key === 'Escape' && lightbox.classList.contains('is-visible')) closeLightbox(); });
        }

        const form = $('#detail-form');
        const qtyInput = $('#quantity');
        const addBtn = $('#add-to-cart-detail');
        const priceEl = $('#variant-price');
        const stockEl = $('#variant-stock');

        function selectedVariant() {
            const checked = form.querySelector('input[name="variant"]:checked');
            return checked ? activeVariants.find(v => v.id === checked.value) : null;
        }

        function updateVariantUI() {
            const variant = selectedVariant();
            if (!variant) return;
            if (priceEl) priceEl.textContent = formatPrice(product.base_price + (variant.price_adjustment || 0));
            const max = Math.min(variant.stock_qty, 99);
            if (qtyInput) {
                qtyInput.max = Math.max(1, max);
                if (parseInt(qtyInput.value, 10) > max) qtyInput.value = max;
                if (parseInt(qtyInput.value, 10) < 1) qtyInput.value = 1;
            }
            if (stockEl) stockEl.textContent = variant.stock_qty > 0 ? `Stok tersedia: ${variant.stock_qty}` : 'Stok habis';
            if (addBtn) addBtn.disabled = variant.stock_qty < 1;
        }

        bind(form, 'change', updateVariantUI);
        $$('.qty-btn', form).forEach(btn => {
            bind(btn, 'click', () => {
                const max = parseInt(qtyInput.max, 10) || 1;
                let value = (parseInt(qtyInput.value, 10) || 1) + Number(btn.dataset.qty);
                value = Math.max(1, Math.min(max, value));
                qtyInput.value = value;
            });
        });
        updateVariantUI();

        bind(addBtn, 'click', async () => {
            const variant = selectedVariant();
            if (!variant) return;
            const qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
            try {
                await Cart.add(product.id, variant.id, qty);
                toast(`${qty} × ${product.name} ditambahkan ke keranjang.`);
                addBtn.textContent = 'Ditambahkan ✓';
                setTimeout(() => (addBtn.textContent = 'Tambah ke Keranjang'), 1100);
            } catch (e) {
                toast(e.message || 'Gagal menambahkan. Periksa stok yang tersedia.', 'error');
            }
        });

        const relatedGrid = $('.section .product-grid', root);
        if (relatedGrid) bindQuickAdd(relatedGrid);

    } catch (e) {
        console.error('Product detail error:', e);
        root.innerHTML = emptyState(
            'alert',
            'Produk tidak ditemukan',
            'Produk yang Anda cari tidak tersedia atau sudah dihapus.',
            `<a href="${baseUrl('shop.php')}" class="btn btn--primary mt-m">Kembali ke Katalog</a>`
        );
    }
}

/* ---------- Cart Page ---------- */
async function initCartPage() {
    const $container = jQuery('#cart-items');
    if (!$container.length) return;

    const $summaryItems = jQuery('#cart-summary-items');
    const $subtotals = jQuery('[data-cart-subtotal]');
    const $empty = jQuery('#cart-empty');
    const $body = jQuery('#cart-body');

    async function render() {
        await Cart.load();
        const items = Cart.getItems();

        if (!items.length) {
            $container.empty();
            $empty.prop('hidden', false);
            $body.prop('hidden', true);
            $subtotals.text(formatPrice(0));
            return;
        }

        $empty.prop('hidden', true);
        $body.prop('hidden', false);

        $container.html(
            items
                .map(({ product_id, variant_id, quantity, unit_price, name, size, color, sku, stock, cover }) => {
                    const ids = `data-pid="${escapeHtml(product_id)}" data-vid="${escapeHtml(variant_id)}"`;
                    const href = baseUrl('shop/detail.php?id=' + encodeURIComponent(product_id));
                    return `
                <div class="cart-item card">
                    <a class="cart-item__media" href="${href}">
                        <img src="${imageUrl(cover || 'images/products/placeholder.svg')}" alt="${escapeHtml(name)}" onerror="this.onerror=null;this.src='${assetUrl('images/products/placeholder.svg')}';">
                    </a>
                    <div class="cart-item__info">
                        <a class="cart-item__title" href="${href}">${escapeHtml(name)}</a>
                        <p class="muted">${escapeHtml(size)} · ${escapeHtml(color)} · ${escapeHtml(sku)}</p>
                        <p class="cart-item__unit">${formatPrice(unit_price)} / item</p>
                        <button type="button" class="link-danger" data-action="cart-remove" ${ids}>Hapus</button>
                    </div>
                    <div class="cart-item__qty">
                        <div class="qty-control">
                            <button type="button" class="qty-btn" data-action="cart-dec" ${ids} aria-label="Kurangi">−</button>
                            <input type="number" value="${quantity}" min="1" max="${stock}" ${ids} aria-label="Kuantitas">
                            <button type="button" class="qty-btn" data-action="cart-inc" ${ids} aria-label="Tambah">+</button>
                        </div>
                        <span class="muted">Stok ${stock}</span>
                    </div>
                    <div class="cart-item__total">${formatPrice(unit_price * quantity)}</div>
                </div>`;
                })
                .join('')
        );

        $subtotals.text(formatPrice(Cart.subtotal()));
        $summaryItems.text(`${Cart.count()} item`);
    }

    $container.on('click', 'button[data-action]', async function () {
        const $btn = jQuery(this);
        const pid = String($btn.data('pid'));
        const vid = String($btn.data('vid'));
        const item = Cart.getItems().find(i => i.product_id === pid && i.variant_id === vid);
        if (!item) return;

        const action = $btn.data('action');
        try {
            if (action === 'cart-inc') {
                await Cart.update(pid, vid, item.quantity + 1);
            } else if (action === 'cart-dec') {
                await Cart.update(pid, vid, item.quantity - 1);
            } else if (action === 'cart-remove') {
                await Cart.remove(pid, vid);
                toast('Item dihapus dari keranjang.');
            }
        } catch (e) {
            toast(e.message, 'error');
        }
    });

    $container.on('change', 'input[data-pid]', async function () {
        const $input = jQuery(this);
        const pid = String($input.data('pid'));
        const vid = String($input.data('vid'));
        const current = Cart.getItems().find(i => i.product_id === pid && i.variant_id === vid);
        const prevQty = current ? current.quantity : 1;
        const qty = parseInt($input.val(), 10);
        if (!Number.isFinite(qty) || qty < 1) {
            $input.val(prevQty);
            toast('Kuantitas minimal 1.', 'error');
            return;
        }
        try {
            await Cart.setQuantity(pid, vid, qty);
        } catch (e) {
            $input.val(prevQty);
            toast(e.message, 'error');
        }
    });

    jQuery('#to-checkout').on('click', () => {
        if (!Cart.getItems().length) {
            toast('Keranjang masih kosong.', 'error');
            return;
        }
        if (!Auth.user) {
            location.href = baseUrl('login.php?next=' + encodeURIComponent('checkout/index.php'));
            return;
        }
        location.href = baseUrl('checkout/index.php');
    });

    Cart.onChange(render);
    await render();
}

/* ---------- Checkout ---------- */
async function initCheckout() {
    const $form = jQuery('#checkout-form');
    if (!$form.length) return;
    if (!Auth.requireRole('buyer')) return;

    const $items = jQuery('#checkout-items');
    const $empty = jQuery('#checkout-empty');
    const $shipping = jQuery('#shipping-rate');
    const $subtotal = jQuery('#checkout-subtotal');
    const $shippingFee = jQuery('#checkout-shipping');
    const $total = jQuery('#checkout-total, #checkout-total-mobile');
    const $errorBox = jQuery('#checkout-error');
    const $name = jQuery('#recipient-name');
    const $phone = jQuery('#recipient-phone');
    const $address = jQuery('#recipient-address');
    const $city = jQuery('#recipient-city');
    const $postal = jQuery('#recipient-postal');

    const params = new URLSearchParams(location.search);
    const customId = params.get('custom');
    const customMode = !!customId;

    let items = [];
    if (customMode) {
        // Load custom request details
        try {
            const response = await Api.get(`custom/detail.php?id=${encodeURIComponent(customId)}`);
            if (!response.success || response.data.user_id !== Auth.user.id || response.data.status !== 'approved' || !response.data.quoted_unit_price) {
                throw new Error('Penawaran tidak valid');
            }
            const cr = response.data;
            items = [{
                productId: cr.product_id,
                name: `${cr.product_name} — Custom`,
                size: cr.size,
                color: cr.color,
                quantity: Number(cr.quantity),
                unit: Number(cr.quoted_unit_price),
                variantId: cr.variant_id
            }];
        } catch (e) {
            $empty.prop('hidden', false).html(emptyState(
                'alert',
                'Penawaran tidak dapat diproses',
                'Custom request tidak ditemukan, bukan milik Anda, atau belum disetujui admin.',
                `<a href="${baseUrl('custom/status.php')}" class="btn btn--primary mt-m">Lihat Status Custom</a>`
            ));
            $form.prop('hidden', true);
            return;
        }
    } else {
        await Cart.load();
        items = Cart.getItems().map(({ product_id, variant_id, quantity, unit_price, name, size, color }) => ({
            productId: product_id,
            variantId: variant_id,
            name,
            size,
            color,
            quantity,
            unit: unit_price
        }));
    }

    if (!items.length) {
        $empty.prop('hidden', false);
        $form.prop('hidden', true);
        return;
    }
    $empty.prop('hidden', true);
    $form.prop('hidden', false);

    // Load shipping rates
    let loadedRates = [];
    const $submitBtn = $form.find('button[type="submit"]');
    try {
        const response = await Api.get('cart/get.php'); // includes shipping_rates
        if (response.success) {
            loadedRates = response.data.shipping_rates || [];
            if (!loadedRates.length) {
                $shipping.html('<option value="">Belum ada tarif pengiriman aktif</option>');
                $submitBtn.prop('disabled', true);
                $errorBox.prop('hidden', false).text('Tarif pengiriman belum tersedia. Silakan hubungi admin.');
            } else {
                $shipping.html('<option value="">Pilih area & layanan…</option>');
                loadedRates.forEach(rate => {
                    jQuery('<option>', { value: rate.id, text: `${rate.area} — ${rate.service_name} (${formatPrice(rate.fee)})` }).appendTo($shipping);
                });
                const requestedRate = params.get('rate');
                const preferredRate = loadedRates.find(r => String(r.id) === String(requestedRate)) || loadedRates[0];
                if (preferredRate) $shipping.val(preferredRate.id);
            }
        }
    } catch (e) {
        console.error('Failed to load shipping rates:', e);
    }

    function currentRate() {
        const rateId = $shipping.val();
        const found = loadedRates.find(r => String(r.id) === String(rateId));
        return { id: rateId, fee: found ? Number(found.fee) : 0 };
    }

    function subtotalValue() {
        return items.reduce((sum, item) => sum + item.unit * item.quantity, 0);
    }

    function renderSummary() {
        $items.html(items
            .map(item => `
                <div class="summary-row">
                    <span>${escapeHtml(item.name)}<br><small class="muted">${escapeHtml(item.size)} · ${escapeHtml(item.color)} · ${item.quantity}×</small></span>
                    <strong>${formatPrice(item.unit * item.quantity)}</strong>
                </div>`)
            .join(''));
        const subtotal = subtotalValue();
        const fee = currentRate().fee;
        $subtotal.text(formatPrice(subtotal));
        $shippingFee.text(formatPrice(fee));
        $total.text(formatPrice(subtotal + fee));
    }

    if (Auth.user) $name.val(Auth.user.full_name || Auth.user.name || '');
    $shipping.on('change', renderSummary);
    renderSummary();

    let isSubmittingOrder = false;
    $form.on('submit', async (e) => {
        e.preventDefault();
        if (isSubmittingOrder) return;
        const recipient = {
            name: $name.val().trim(),
            phone: $phone.val().trim(),
            address: $address.val().trim(),
            city: $city.val().trim(),
            postal: $postal.val().trim()
        };
        const rateId = $shipping.val();

        const errors = [];
        if (recipient.name.length < 2) errors.push('Nama penerima wajib diisi.');
        if (!/^[0-9+\-\s]{8,20}$/.test(recipient.phone)) errors.push('Nomor kontak tidak valid (8–20 digit).');
        if (recipient.address.length < 8) errors.push('Alamat pengiriman terlalu singkat.');
        if (recipient.city.length < 2) errors.push('Kota/area wajib diisi.');
        if (!rateId) errors.push('Pilih tarif pengiriman yang tersedia.');
        if (!items.length) errors.push('Tidak ada item untuk diproses.');

        if (errors.length) {
            $errorBox
                .prop('hidden', false)
                .html(`<strong>Periksa kembali data Anda:</strong><ul>${errors.map(er => `<li>${escapeHtml(er)}</li>`).join('')}</ul>`);
            $errorBox[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        isSubmittingOrder = true;
        const origLabel = $submitBtn.text();
        $submitBtn.prop('disabled', true).text('Memproses pesanan...');

        try {
            const orderData = {
                shipping_rate_id: rateId,
                notes: '',
                items: items.map(item => ({
                    product_id: item.productId,
                    variant_id: item.variantId,
                    quantity: item.quantity,
                    unit_price: item.unit
                })),
                recipient
            };

            // For custom orders, we need a different endpoint or include custom_request_id
            if (customMode) {
                orderData.custom_request_id = customId;
            }

            const response = await Api.post('checkout/create-order.php', orderData);

            if (!response.success) throw new Error(response.message);

            if (!customMode) { Cart.items = []; jQuery('#navCartBadge, #tabCartBadge').text(0); }
            toast('Pesanan berhasil dibuat. Silakan kirim bukti pembayaran simulasi.');
            setTimeout(() => {
                location.href = baseUrl(`orders/detail.php?id=${encodeURIComponent(response.data.order_id)}&created=1`);
            }, 500);
        } catch (e) {
            isSubmittingOrder = false;
            $submitBtn.prop('disabled', false).text(origLabel);
            toast(e.message || 'Gagal membuat pesanan. Coba lagi.', 'error');
        }
    });
}

/* ---------- Orders List ---------- */
async function initOrdersPage() {
    const root = $('#orders-list');
    if (!root) return;
    if (!Auth.requireRole('buyer')) return;

    const filterEl = $('#order-filter');
    const emptyEl = $('#orders-empty');

    async function render() {
        try {
            const response = await Api.get('orders/list.php'); // Need to create this endpoint
            if (!response.success) throw new Error('Gagal memuat pesanan');

            const orders = response.data;
            const filter = filterEl ? filterEl.value : 'all';
            const filtered = filter === 'all' ? orders : orders.filter(o => o.status === filter);

            if (!filtered.length) {
                root.replaceChildren();
                if (emptyEl) emptyEl.hidden = false;
                return;
            }
            if (emptyEl) emptyEl.hidden = true;

            root.innerHTML = filtered
                .map(order => `
                    <article class="order-card card">
                        <div class="order-card__head">
                            <div>
                                <p class="order-code">${escapeHtml(order.order_code)}</p>
                                <p class="muted">${formatDate(order.created_at)} · ${order.order_type === 'custom' ? 'Custom Merch' : 'Merchandise Reguler'}</p>
                            </div>
                            <div class="order-card__status">
                                ${statusBadge('order', order.status)}
                                ${order.payment_status ? statusBadge('payment', order.payment_status) : ''}
                            </div>
                        </div>
                        <div class="order-card__items">
                            ${order.items
                                .map(it => `<div class="summary-row"><span>${escapeHtml(it.name)}<br><small class="muted">${escapeHtml(it.size || '')} · ${escapeHtml(it.color || '')} · ${it.quantity}×</small></span><strong>${formatPrice(it.unit_price * it.quantity)}</strong></div>`)
                                .join('')}
                            ${order.order_type === 'custom' ? `<p class="muted" style="margin-top: 0.5rem"><span class="badge badge--info">Custom</span> · <a href="${baseUrl('custom/status.php')}" class="link">Lihat status permintaan</a></p>` : ''}
                        </div>
                        <div class="order-card__foot">
                            <div>
                                <span class="muted">Total</span>
                                <div class="order-total">${formatPrice(order.total)}</div>
                            </div>
                            <a href="${baseUrl(`orders/detail.php?id=${encodeURIComponent(order.id)}`)}" class="btn btn--primary btn--sm">Lihat Detail</a>
                        </div>
                    </article>`)
                .join('');
        } catch (e) {
            root.innerHTML = emptyState('alert', 'Gagal memuat pesanan', e.message);
        }
    }

    if (filterEl) bind(filterEl, 'change', render);
    await render();
}

/* ---------- Order Detail ---------- */
async function initOrderDetail() {
    const root = $('#order-detail-root');
    if (!root) return;
    if (!Auth.requireRole('buyer')) return;

    const id = new URLSearchParams(location.search).get('id');
    if (!id) return;

    try {
        const response = await Api.get(`orders/detail.php?id=${encodeURIComponent(id)}`);
        if (!response.success) throw new Error('Pesanan tidak ditemukan');

        const order = response.data.order;
        const items = response.data.items || [];
        const payments = response.data.payments || [];
        const history = response.data.history || [];

        if (order.user_id !== Auth.user.id && !Auth.isAdmin()) {
            root.innerHTML = emptyState(
                'lock',
                'Akses ditolak',
                'Anda tidak memiliki akses ke pesanan milik pengguna lain.',
                `<a href="${baseUrl('orders.php')}" class="btn btn--primary mt-m">Kembali</a>`
            );
            return;
        }

        const payment = payments[0] || {};
        const canUpload = payment.status !== 'verified' && order.status !== 'cancelled';
        const isNew = new URLSearchParams(location.search).get('created') === '1';

        const paymentPanel = (() => {
            if (payment.status === 'verified') {
                return `
                    <div class="payment-panel payment-panel--success">
                        <h3>Pembayaran Terverifikasi</h3>
                        <p>Pembayaran simulasi telah diverifikasi admin pada ${formatDate(payment.verified_at)}.</p>
                        <p class="muted">Metode: ${escapeHtml(payment.method || 'Transfer (Simulasi)')} · Nominal ${formatPrice(payment.amount)}</p>
                    </div>`;
            }
            if (order.status === 'cancelled') {
                return `<div class="payment-panel payment-panel--muted"><h3>Pesanan Dibatalkan</h3><p>Pembayaran tidak diproses untuk pesanan ini.</p></div>`;
            }
            if (payment.status === 'pending_verification') {
                return `
                    <div class="payment-panel payment-panel--warning">
                        <h3>Bukti Pembayaran Menunggu Verifikasi</h3>
                        <p>Bukti simulasi dikirim pada ${formatDate(payment.submitted_at)}. Admin akan memverifikasi sebelum produksi/pengiriman.</p>
                        <p class="muted">Nominal: ${formatPrice(payment.amount)}</p>
                    </div>`;
            }
            return `
                <div class="payment-panel">
                    <h3>Pembayaran Simulasi</h3>
                    <p class="muted">Transfer simulasi sebesar <strong>${formatPrice(payment.amount || order.total)}</strong>. Unggah bukti demo (bukan data rekening nyata).</p>
                    ${payment.status === 'rejected' && payment.rejection_note
                        ? `<div class="alert alert--error">Ditolak admin: ${escapeHtml(payment.rejection_note)}</div>`
                        : ''}
                    <form id="proof-form">
                        <div class="form-group">
                            <label for="proof-file">Bukti Pembayaran (JPEG/PNG/WebP, maks. 5 MB)</label>
                            <input type="file" id="proof-file" accept="image/jpeg,image/png,image/webp" class="file-input">
                            <p class="form-hint">Gunakan gambar demo. Jangan mengunggah data keuangan sungguhan.</p>
                        </div>
                        <div class="proof-preview" id="proof-preview" hidden><img alt="Pratinjau bukti pembayaran"></div>
                        <button type="submit" class="btn btn--primary" id="submit-proof" disabled>Kirim Bukti Pembayaran</button>
                    </form>
                </div>`;
        })();

        root.innerHTML = `
            <nav class="breadcrumb"><a href="${baseUrl('orders.php')}">Riwayat Pesanan</a> / <span>${escapeHtml(order.order_code)}</span></nav>
            ${isNew ? `<div class="alert alert--success">Pesanan berhasil dibuat. Status saat ini: menunggu pembayaran. Silakan kirim bukti pembayaran simulasi di bawah.</div>` : ''}
            <div class="order-detail-head">
                <div>
                    <h1>${escapeHtml(order.order_code)}</h1>
                    <p class="muted">Dibuat ${formatDate(order.created_at)} · ${order.order_type === 'custom' ? 'Custom Merch' : 'Merchandise Reguler'}</p>
                </div>
                <div class="d-flex gap-s flex-wrap">${statusBadge('order', order.status)} ${payment.status ? statusBadge('payment', payment.status) : ''}</div>
            </div>

            <div class="detail-grid order-detail-grid row g-4 align-items-start">
                <div class="col-12 col-lg-8">
                <div class="stack">
                    <section class="panel">
                        <h2 class="panel__title">Item Pesanan</h2>
                        <div class="summary-list">
                            ${items
                                .map(it => `<div class="summary-row"><span>${escapeHtml(it.name)}<br><small class="muted">${escapeHtml(it.size || '—')} · ${escapeHtml(it.color || '—')} · ${it.quantity}×</small></span><strong>${formatPrice(it.unit_price * it.quantity)}</strong></div>`)
                                .join('')}
                        </div>
                        <div class="summary-total">
                            <div class="summary-row"><span>Subtotal</span><span>${formatPrice(order.subtotal)}</span></div>
                            <div class="summary-row"><span>Ongkir (${escapeHtml(order.shipping_area || '')} - ${escapeHtml(order.shipping_service || '')})</span><span>${formatPrice(order.shipping_fee)}</span></div>
                            <div class="summary-row summary-row--total"><span>Total</span><strong>${formatPrice(order.total)}</strong></div>
                        </div>
                    </section>

                    ${paymentPanel}
                </div>
                </div>

                <div class="col-12 col-lg-4">
                <aside class="stack">
                    <section class="panel">
                        <h2 class="panel__title">Alamat Pengiriman</h2>
                        <p><strong>${escapeHtml(order.recipient_name)}</strong><br>${escapeHtml(order.recipient_phone)}</p>
                        <p class="muted">${escapeHtml(order.recipient_address)}<br>${escapeHtml(order.recipient_city)} ${escapeHtml(order.recipient_postal || '')}</p>
                        <hr>
                        <p><strong>Kurir:</strong> ${escapeHtml(order.courier_name || 'Belum ditentukan')}</p>
                        <p><strong>Resi:</strong> ${escapeHtml(order.tracking_number || 'Belum tersedia')}</p>
                        ${order.order_type === 'custom' && order.custom_request_id ? `<p class="mt-s"><a class="link" href="${baseUrl('custom/status.php')}">Lihat Custom Request</a></p>` : ''}
                        ${order.status === 'shipped' ? `<button class="btn btn--outline btn--sm mt-s" id="mark-completed" data-id="${escapeHtml(order.id)}">Saya Sudah Menerima</button>` : ''}
                    </section>

                    <section class="panel">
                        <h2 class="panel__title">Riwayat Status</h2>
                        <ol class="timeline">
                            ${[...history]
                                .reverse()
                                .map(h => `<li><span class="timeline__dot"></span><div><strong>${escapeHtml(statusLabelText('order', h.new_status))}</strong><p>${escapeHtml(h.note || '')}</p><small class="muted">${formatDate(h.created_at)}</small></div></li>`)
                                .join('')}
                        </ol>
                    </section>
                </aside>
                </div>
            </div>`;

        // Proof upload handler
        const proofInput = $('#proof-file');
        const preview = $('#proof-preview');
        const submitProof = $('#submit-proof');
        let proofData = null;

        if (proofInput) {
            bind(proofInput, 'change', async () => {
                const file = proofInput.files[0];
                if (!file) return;
                try {
                    proofData = await compressImage(file, 900, 0.7);
                    const img = preview.querySelector('img');
                    img.src = proofData;
                    preview.hidden = false;
                    submitProof.disabled = false;
                } catch (err) {
                    toast(err.message || 'File tidak valid.', 'error');
                    proofInput.value = '';
                    submitProof.disabled = true;
                }
            });
        }

        const proofForm = $('#proof-form');
        if (proofForm) {
            bind(proofForm, 'submit', async (e) => {
                e.preventDefault();
                if (!proofData) {
                    toast('Unggah bukti pembayaran terlebih dahulu.', 'error');
                    return;
                }

                const formData = new FormData();
                formData.append('order_id', order.id);
                formData.append('payment_proof', proofInput.files[0]);

                try {
                    const response = await Api.postForm('payments/submit-proof.php', formData);
                    if (!response.success) throw new Error(response.message);

                    toast('Bukti pembayaran terkirim. Menunggu verifikasi admin.');
                    setTimeout(() => location.reload(), 700);
                } catch (err) {
                    toast(err.message || 'Gagal mengirim bukti pembayaran.', 'error');
                }
            });
        }

        const markBtn = $('#mark-completed');
        if (markBtn) {
            bind(markBtn, 'click', async () => {
                if (!confirm('Tandai pesanan ini sebagai selesai diterima?')) return;
                try {
                    const res = await Api.post('orders/complete.php', { order_id: markBtn.dataset.id });
                    if (!res.success) throw new Error(res.message);
                    toast('Pesanan ditandai selesai. Terima kasih!');
                    setTimeout(() => location.reload(), 600);
                } catch (e) {
                    toast(e.message, 'error');
                }
            });
        }

    } catch (e) {
        root.innerHTML = emptyState(
            'alert',
            'Pesanan tidak ditemukan',
            'Pesanan yang Anda cari tidak tersedia.',
            `<a href="${baseUrl('orders.php')}" class="btn btn--primary mt-m">Kembali ke Riwayat</a>`
        );
    }
}

/* ---------- Custom Studio ---------- */
async function initCustomStudio() {
    const productSelect = $('#custom-product');
    if (!productSelect) return;

    const sizeWrap = $('#size-chips');
    const colorWrap = $('#color-chips');
    const qtyInput = $('#custom-qty');
    const notesInput = $('#custom-notes');
    const designInput = $('#design-file');
    const previewArt = $('#mockup-art');
    const previewEmpty = $('#mockup-empty');
    const mockupBase = $('#mockup-base');
    const estimateEl = $('#custom-estimate');
    const variantInfo = $('#custom-variant-info');
    const submitBtn = $('#submit-custom');
    const loginNotice = $('#studio-login-notice');

    let selectedProductId = '';
    let selectedVariant = null;
    let designData = null;
    let designName = '';
    let designFileObj = null;

    try {
        const response = await Api.get('products.php?type=custom_base');
        if (!response.success) throw new Error('Gagal memuat produk');

        const products = response.data;
        if (!products.length) {
            productSelect.innerHTML = '<option value="">Tidak ada produk custom aktif</option>';
            submitBtn.disabled = true;
            return;
        }

        productSelect.innerHTML = products
            .map(p => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.name)} — ${formatPrice(p.base_price)}</option>`)
            .join('');
        selectedProductId = products[0].id;

        if (loginNotice) loginNotice.hidden = !!Auth.user;

        function product() {
            return products.find(p => p.id === selectedProductId);
        }

        async function loadVariants() {
            const p = product();
            if (!p) return;

            const response = await Api.get(`products.php?id=${encodeURIComponent(p.id)}`);
            if (!response.success) return;

            const variants = (response.data.variants || []).filter(v => v.is_active);
            const sizes = [...new Set(variants.map(v => v.size))];
            const colors = [...new Set(variants.map(v => v.color))];

            const currentSize = selectedVariant ? selectedVariant.size : sizes[0];
            sizeWrap.innerHTML = sizes
                .map(size => `<button type="button" class="filter-chip ${size === currentSize ? 'active' : ''}" data-size="${escapeHtml(size)}">${escapeHtml(size)}</button>`)
                .join('');

            const availableColors = variants.filter(v => v.size === currentSize).map(v => v.color);
            const currentColor = selectedVariant && availableColors.includes(selectedVariant.color) ? selectedVariant.color : availableColors[0];
            colorWrap.innerHTML = colors
                .map(color =>
                    `<button type="button" class="filter-chip ${color === currentColor ? 'active' : ''} ${availableColors.includes(color) ? '' : 'is-disabled'}" data-color="${escapeHtml(color)}" ${availableColors.includes(color) ? '' : 'disabled'}>${escapeHtml(color)}</button>`
                )
                .join('');

            selectedVariant = variants.find(v => v.size === currentSize && v.color === currentColor) || variants[0];
            updateVariantInfo();
        }

        function updateVariantInfo() {
            const p = product();
            if (!p || !selectedVariant) return;
            if (variantInfo) {
                variantInfo.textContent = `Varian terpilih: ${selectedVariant.size} · ${selectedVariant.color} — stok ${selectedVariant.stock_qty} unit (${selectedVariant.sku})`;
            }
            if (qtyInput) {
                qtyInput.max = Math.max(1, selectedVariant.stock_qty);
                if (parseInt(qtyInput.value, 10) > selectedVariant.stock_qty) qtyInput.value = selectedVariant.stock_qty;
            }
            if (mockupBase) mockupBase.src = imageUrl(p.cover_image);
            updateEstimate();
        }

        async function updateEstimate() {
            const p = product();
            if (!p) return;
            const qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);

            try {
                const response = await Api.post('custom/estimate.php', {
                    product_id: p.id,
                    variant_id: selectedVariant.id,
                    quantity: qty
                });
                if (response.success) {
                    const d = response.data;
                    estimateEl.innerHTML = `
                        <div><span>Estimasi per unit</span><strong>${formatPrice(d.estimated_per_unit)}</strong></div>
                        <div><span>Total estimasi (${qty} unit, belum termasuk ongkir)</span><strong>${formatPrice(d.estimated_total)}</strong></div>
                        <div><span class="muted" style="font-size: 0.8125rem">Dasar ${formatPrice(d.base_price)} + biaya cetak ${formatPrice(d.print_fee)} per unit</span></div>`;
                }
            } catch (e) {
                // Fallback to client-side calculation
                const basePrice = p.base_price + (selectedVariant?.price_adjustment || 0);
                const perUnit = basePrice + 35000; // custom print fee from config
                estimateEl.innerHTML = `
                    <div><span>Estimasi per unit</span><strong>${formatPrice(perUnit)}</strong></div>
                    <div><span>Total estimasi (${qty} unit, belum termasuk ongkir)</span><strong>${formatPrice(perUnit * qty)}</strong></div>
                    <div><span class="muted" style="font-size: 0.8125rem">Dasar ${formatPrice(basePrice)} + biaya cetak ${formatPrice(35000)} per unit</span></div>`;
            }
        }

        bind(productSelect, 'change', async () => {
            selectedProductId = productSelect.value;
            selectedVariant = null;
            await loadVariants();
            studioSetStep(2);
        });

        bind(sizeWrap, 'click', async (e) => {
            const chip = e.target.closest('[data-size]');
            if (!chip) return;
            await loadVariants();
        });

        bind(colorWrap, 'click', async (e) => {
            const chip = e.target.closest('[data-color]');
            if (!chip || chip.disabled) return;
            await loadVariants();
        });

        bind(qtyInput, 'input', updateEstimate);
        bind(qtyInput, 'change', updateEstimate);

        async function handleDesignFile(file) {
            if (!file) return;
            if (!/^image\//.test(file.type)) {
                toast('Format file tidak didukung. Gunakan JPEG, PNG, atau WebP.', 'error');
                return;
            }
            try {
                designData = await compressImage(file, 1400, 0.82);
                designFileObj = file;
                designName = file.name;
                showDesignSelected(file.name, designData);
                previewArt.src = designData;
                previewArt.hidden = false;
                previewEmpty.hidden = true;
                toast('Desain berhasil dimuat. Periksa preview mockup.');
                studioSetStep(3);
            } catch (err) {
                designData = null;
                designFileObj = null;
                designName = '';
                showDesignEmpty();
                previewArt.hidden = true;
                previewEmpty.hidden = false;
                designInput.value = '';
                toast(err.message || 'File desain tidak valid.', 'error');
            }
        }

        const studioStepperEl = $('#studio-stepper');
        let studioStepCur = 1;
        function studioSetStep(k) {
            if (k < studioStepCur || !studioStepperEl) return;
            studioStepCur = k;
            $$('.studio-stepper__step', studioStepperEl).forEach((el, i) => {
                const n = i + 1;
                el.classList.toggle('studio-stepper__step--done', n < k);
                el.classList.toggle('studio-stepper__step--active', n === k);
            });
        }

        function showDesignSelected(name, dataUrl) {
            const target = $('#design-drop-target');
            const selected = $('#design-selected');
            const nameEl = $('#design-name');
            const thumb = $('#design-thumbnail');
            if (target) target.hidden = true;
            if (selected) selected.hidden = false;
            if (nameEl) nameEl.textContent = name;
            if (thumb && dataUrl) { thumb.src = dataUrl; thumb.hidden = false; }
        }

        function showDesignEmpty() {
            const target = $('#design-drop-target');
            const selected = $('#design-selected');
            const thumb = $('#design-thumbnail');
            if (target) target.hidden = false;
            if (selected) selected.hidden = true;
            if (thumb) { thumb.src = ''; thumb.hidden = true; }
        }

        bind(designInput, 'change', () => {
            handleDesignFile(designInput.files[0]);
        });

        const dropTarget = $('#design-drop-target');
        const dropZone = $('#design-drop');
        if (dropTarget) {
            bind(dropTarget, 'click', () => designInput.click());
            bind(dropTarget, 'keydown', (e) => {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    designInput.click();
                }
            });
        }
        if (dropZone) {
            ['dragenter', 'dragover'].forEach(evt => {
                bind(dropZone, evt, (e) => {
                    e.preventDefault();
                    dropZone.classList.add('is-dragover');
                });
            });
            ['dragleave', 'drop'].forEach(evt => {
                bind(dropZone, evt, (e) => {
                    e.preventDefault();
                    dropZone.classList.remove('is-dragover');
                });
            });
            bind(dropZone, 'drop', (e) => {
                handleDesignFile(e.dataTransfer.files[0]);
            });
        }

        function clearDesignSelection() {
            designInput.value = '';
            designData = null;
            designFileObj = null;
            designName = '';
            showDesignEmpty();
            previewArt.hidden = true;
            previewEmpty.hidden = false;
        }

        const replaceBtn = $('#design-replace');
        if (replaceBtn) {
            bind(replaceBtn, 'click', () => {
                clearDesignSelection();
                designInput.click();
            });
        }

        const removeBtn = $('#design-remove');
        if (removeBtn) {
            bind(removeBtn, 'click', clearDesignSelection);
        }

        let isSubmittingCustom = false;
        bind(submitBtn, 'click', async () => {
            if (isSubmittingCustom) return;
            if (!Auth.user) {
                location.href = baseUrl('login.php?next=' + encodeURIComponent('custom/studio.php'));
                return;
            }
            if (!designData || !designFileObj) {
                toast('Unggah berkas desain terlebih dahulu.', 'error');
                designInput.focus();
                return;
            }
            const p = product();
            if (!selectedVariant || selectedVariant.stock_qty < 1) {
                toast('Varian terpilih tidak tersedia.', 'error');
                return;
            }
            const qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
            if (qty > selectedVariant.stock_qty) {
                toast('Jumlah melebihi stok yang tersedia.', 'error');
                return;
            }

            isSubmittingCustom = true;
            const origLabel = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Mengirim...';

            // Upload design file first
            const formData = new FormData();
            formData.append('design', designFileObj);

            try {
                const uploadResponse = await Api.postForm('custom/upload-design.php', formData);
                if (!uploadResponse.success) throw new Error(uploadResponse.message);

                const designFile = uploadResponse.data.file_path;

                // Submit custom request
                const submitResponse = await Api.post('custom/submit.php', {
                    product_id: p.id,
                    variant_id: selectedVariant.id,
                    quantity: qty,
                    design_file_path: designFile,
                    design_name: uploadResponse.data.original_name || '',
                    notes: notesInput.value.trim(),
                    placement: 'front',
                    estimated_per_unit: 0 // Will be calculated server-side
                });

                if (!submitResponse.success) throw new Error(submitResponse.message);

                toast('Permintaan custom dikirim. Menunggu tinjauan admin.');
                studioSetStep(4);
                setTimeout(() => (location.href = baseUrl('custom/status.php?created=1')), 600);
            } catch (e) {
                isSubmittingCustom = false;
                submitBtn.disabled = false;
                submitBtn.textContent = origLabel;
                toast(e.message || 'Gagal mengirim permintaan custom.', 'error');
            }
        });

        await loadVariants();

    } catch (e) {
        console.error('Custom studio init error:', e);
        productSelect.innerHTML = '<option value="">Gagal memuat produk</option>';
        submitBtn.disabled = true;
    }
}

/* ---------- Custom Status ---------- */
async function initCustomStatus() {
    const root = $('#custom-request-list');
    if (!root) return;
    if (!Auth.requireRole('buyer')) return;

    const created = new URLSearchParams(location.search).get('created') === '1';
    const alertEl = $('#custom-status-alert');

    if (created && alertEl) {
        alertEl.hidden = false;
        alertEl.textContent = 'Permintaan custom berhasil dikirim. Admin akan meninjau desain lalu menetapkan harga final.';
    }

    async function render() {
        try {
            const response = await Api.get('custom/list.php'); // Need this endpoint
            if (!response.success) throw new Error('Gagal memuat custom request');

            const requests = response.data;

            if (!requests.length) {
                root.innerHTML = emptyState(
                    'palette',
                    'Belum ada permintaan custom',
                    'Mulai dari Custom Studio: pilih produk, unggah desain, lalu kirim untuk ditinjau admin.',
                    `<a href="${baseUrl('custom/studio.php')}" class="btn btn--primary mt-m">Buka Custom Studio</a>`
                );
                return;
            }

            root.innerHTML = requests
                .map(r => {
                    const preview = (r.has_design || r.design_file_path)
                        ? `<img src="${apiUrl('custom/file.php?id=' + encodeURIComponent(r.id))}" alt="Desain ${escapeHtml(r.design_file_name || r.code || r.id)}">`
                        : `<div class="design-placeholder"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3a9 9 0 0 0 0 18 2 2 0 0 0 1.6-3.2 2 2 0 0 1 1.6-3.2H18a3 3 0 0 0 3-3 9 9 0 0 0-9-8.6Z"/></svg><span>${escapeHtml(r.design_file_name || 'Desain tersimpan')}</span></div>`;

                    let actionHtml = '';
                    if (r.status === 'approved') {
                        actionHtml = `
                            <div class="request-action">
                                <p class="request-price">Harga final: <strong>${formatPrice(r.quoted_unit_price || 0)}</strong> / unit · Total ${formatPrice((r.quoted_unit_price || 0) * r.quantity)} (belum ongkir)</p>
                                <div class="form-group">
                                    <label for="rate-${escapeHtml(r.id)}">Pilih pengiriman</label>
                                    <select id="rate-${escapeHtml(r.id)}" class="form-control" data-request-rate="${escapeHtml(r.id)}">
                                        <option value="">Memuat...</option>
                                    </select>
                                </div>
                                <div class="d-flex gap-s flex-wrap">
                                    <button type="button" class="btn btn--primary btn--sm" data-accept="${escapeHtml(r.id)}">Terima Penawaran & Bayar</button>
                                    <button type="button" class="btn btn--outline btn--sm" data-decline="${escapeHtml(r.id)}">Tolak Penawaran</button>
                                </div>
                            </div>`;
                    } else if (r.status === 'revision_requested') {
                        actionHtml = `
                            <div class="request-action">
                                <p class="form-hint">Unggah desain baru untuk request yang sama, lalu kirim ulang.</p>
                                <input type="file" class="file-input" accept="image/jpeg,image/png,image/webp" data-revision-file="${escapeHtml(r.id)}">
                                <button type="button" class="btn btn--primary btn--sm mt-s" data-revision-submit="${escapeHtml(r.id)}" disabled>Kirim Ulang Desain</button>
                            </div>`;
                    } else if (r.status === 'ordered') {
                        actionHtml = `<div class="request-action"><a class="btn btn--primary btn--sm" href="${baseUrl('orders.php')}">Lihat Pesanan</a></div>`;
                    } else if (r.status === 'rejected') {
                        actionHtml = `<div class="request-action"><a class="btn btn--outline btn--sm" href="${baseUrl('custom/studio.php')}">Buat Permintaan Baru</a></div>`;
                    }

                    return `
                        <article class="request-card card">
                            <div class="request-card__preview">${preview}</div>
                            <div class="request-card__body">
                                <div class="request-card__head">
                                    <div>
                                        <p class="eyebrow">${escapeHtml(r.code || r.id)}</p>
                                        <h3>${escapeHtml(r.product_name)}</h3>
                                        <p class="muted">${escapeHtml(r.size)} · ${escapeHtml(r.color)} · ${r.quantity} unit · ${formatDate(r.created_at)}</p>
                                    </div>
                                    ${statusBadge('custom', r.status)}
                                </div>
                                ${r.design_notes ? `<p class="request-note"><strong>Catatan Anda:</strong> ${escapeHtml(r.design_notes)}</p>` : ''}
                                ${r.admin_note ? `<div class="alert alert--info"><strong>Catatan admin:</strong> ${escapeHtml(r.admin_note)}</div>` : ''}
                                ${actionHtml}
                            </div>
                        </article>`;
                })
                .join('');

            // Load shipping rates for approved requests
            const approvedRequests = requests.filter(r => r.status === 'approved');
            if (approvedRequests.length > 0) {
                try {
                    const shippingResponse = await Api.get('cart/get.php');
                    if (shippingResponse.success) {
                        const rates = shippingResponse.data.shipping_rates || [];
                        approvedRequests.forEach(r => {
                            const select = root.querySelector(`[data-request-rate="${r.id}"]`);
                            if (select) {
                                select.innerHTML = '';
                                rates.forEach(rate => {
                                    const opt = document.createElement('option');
                                    opt.value = String(rate.id);
                                    opt.textContent = `${rate.area} — ${rate.service_name} (${formatPrice(rate.fee)})`;
                                    select.appendChild(opt);
                                });
                            }
                        });
                    }
                } catch (e) {}
            }
        } catch (e) {
            root.innerHTML = emptyState('alert', 'Gagal memuat data', e.message);
        }
    }

    // Event delegation for actions
    bind(root, 'click', async (e) => {
        const acceptBtn = e.target.closest('[data-accept]');
        if (acceptBtn) {
            const id = acceptBtn.dataset.accept;
            const select = root.querySelector(`[data-request-rate="${id}"]`);
            const rateId = select?.value;
            if (!rateId) {
                toast('Pilih tarif pengiriman terlebih dahulu.', 'error');
                return;
            }
            if (!confirm('Terima penawaran ini dan lanjut ke checkout pembayaran penuh?')) return;
            location.href = baseUrl(`checkout/index.php?custom=${encodeURIComponent(id)}&rate=${encodeURIComponent(rateId)}`);
            return;
        }

        const declineBtn = e.target.closest('[data-decline]');
        if (declineBtn && !declineBtn.disabled) {
            if (!confirm('Tolak penawaran harga ini? Request tidak akan diproses.')) return;
            declineBtn.disabled = true;
            try {
                const res = await Api.post('custom/action.php', { request_id: declineBtn.dataset.decline, action: 'decline' });
                if (!res.success) throw new Error(res.message);
                toast('Penawaran ditolak.');
                render();
            } catch (err) {
                declineBtn.disabled = false;
                toast(err.message || 'Gagal menolak penawaran.', 'error');
            }
            return;
        }

        const revisionBtn = e.target.closest('[data-revision-submit]');
        if (revisionBtn && !revisionBtn.disabled) {
            const id = revisionBtn.dataset.revisionSubmit;
            const input = root.querySelector(`[data-revision-file="${id}"]`);
            if (!input || !input.files[0]) return;

            revisionBtn.disabled = true;
            const formData = new FormData();
            formData.append('design', input.files[0]);
            formData.append('request_id', id);

            try {
                const res = await Api.postForm('custom/revision.php', formData);
                if (!res.success) throw new Error(res.message);
                toast('Desain revisi terkirim.');
                render();
            } catch (err) {
                revisionBtn.disabled = false;
                toast(err.message, 'error');
            }
        }
    });

    bind(root, 'change', (e) => {
        const input = e.target.closest('[data-revision-file]');
        if (!input) return;
        const btn = root.querySelector(`[data-revision-submit="${input.dataset.revisionFile}"]`);
        if (btn) btn.disabled = !input.files.length;
    });

    await render();
}

/* ---------- Auth Forms ---------- */
function initAuthForms() {
    const $login = jQuery('#login-form');
    if ($login.length) {
        const $error = jQuery('#login-error');

        $login.on('submit', async (e) => {
            e.preventDefault();
            const email = jQuery('#login-email').val().trim();
            const password = jQuery('#login-password').val();
            try {
                const user = await Auth.login(email, password);
                const next = new URLSearchParams(location.search).get('next');
                const dest = safeNextUrl(next)
                    || (user.role === 'admin'
                        ? baseUrl('admin/dashboard.php')
                        : baseUrl('index.php'));
                toast(`Selamat datang, ${user.full_name || user.username}.`);
                setTimeout(() => (location.href = dest), 400);
            } catch (err) {
                $error.prop('hidden', false).text(err.message || 'Email atau password salah.');
            }
        });
    }

    const $register = jQuery('#register-form');
    if ($register.length) {
        $register.on('submit', async (e) => {
            e.preventDefault();
            const $error = jQuery('#register-error');
            const name = jQuery('#register-name').val().trim();
            const email = jQuery('#register-email').val().trim();
            const password = jQuery('#register-password').val();
            const confirm = jQuery('#register-confirm').val();
            const errors = [];
            if (name.length < 2) errors.push('Nama minimal 2 karakter.');
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push('Format email tidak valid.');
            if (password.length < 8) errors.push('Password minimal 8 karakter.');
            if (password !== confirm) errors.push('Konfirmasi password tidak sama.');

            if (errors.length) {
                $error.prop('hidden', false).html(errors.map(er => `<div>${escapeHtml(er)}</div>`).join(''));
                return;
            }

            try {
                const user = await Auth.register(name, email, password, confirm);
                toast('Akun berhasil dibuat. Selamat berbelanja!');
                setTimeout(() => (location.href = baseUrl('index.php')), 500);
            } catch (err) {
                $error.prop('hidden', false).text(err.message || 'Registrasi gagal. Coba email lain.');
            }
        });
    }
}

/* ---------- Profile Page ---------- */
async function initProfile() {
    const form = $('#profile-form');
    if (!form) return;
    if (!Auth.requireRole('buyer')) return;

    // Load current user data
    if (Auth.user) {
        $('#profile-name').value = Auth.user.full_name || Auth.user.name || '';
        $('#profile-email').value = Auth.user.email || '';
        $('#profile-username').value = Auth.user.username || Auth.user.name || '';
        $('#profile-role').value = Auth.user.role || '';
    }

    bind(form, 'submit', async (e) => {
        e.preventDefault();
        const $error = $('#profile-error');
        const $success = $('#profile-success');
        $error.hidden = true;
        $success.hidden = true;

        const name = $('#profile-name').value.trim();
        const email = $('#profile-email').value.trim();
        const currentPasswordInput = $('#profile-current-password');
        const currentPassword = currentPasswordInput ? currentPasswordInput.value : '';

        if (name.length < 2 || name.length > 100) {
            $error.hidden = false;
            $error.textContent = 'Nama harus 2–100 karakter.';
            return;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) || email.length > 190) {
            $error.hidden = false;
            $error.textContent = 'Format email tidak valid.';
            return;
        }
        if (Auth.user && email.toLowerCase() !== String(Auth.user.email || '').toLowerCase() && !currentPassword) {
            $error.hidden = false;
            $error.textContent = 'Masukkan password saat ini untuk mengganti email.';
            if (currentPasswordInput) currentPasswordInput.focus();
            return;
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;
        try {
            const payload = { name, email };
            if (currentPassword) payload.current_password = currentPassword;
            const res = await Api.put('auth/profile.php', payload);
            if (!res.success) throw new Error(res.message);
            Auth.user = { ...Auth.user, ...res.data };
            if (currentPasswordInput) currentPasswordInput.value = '';
            $success.hidden = false;
            $success.textContent = res.message || 'Profil berhasil diperbarui.';
        } catch (err) {
            $error.hidden = false;
            $error.textContent = err.message || 'Gagal memperbarui profil.';
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    });

    const passwordForm = $('#password-form');
    if (passwordForm) {
        bind(passwordForm, 'submit', async (e) => {
            e.preventDefault();
            const current = $('#current-password').value;
            const newPass = $('#new-password').value;
            const confirm = $('#confirm-new-password').value;

            if (newPass.length < 8 || newPass.length > 128) {
                toast('Password baru harus 8–128 karakter.', 'error');
                return;
            }
            if (newPass !== confirm) {
                toast('Konfirmasi password tidak sama.', 'error');
                return;
            }

            const submitBtn = passwordForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            try {
                const res = await Api.put('auth/password.php', { current_password: current, new_password: newPass, confirm_password: confirm });
                if (!res.success) throw new Error(res.message);
                if (res.data?.csrf_token) {
                    const meta = document.querySelector('meta[name="csrf-token"]');
                    if (meta) meta.content = res.data.csrf_token;
                }
                passwordForm.reset();
                toast('Password berhasil diubah.');
            } catch (err) {
                toast(err.message || 'Gagal mengubah password.', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }
}

/* ---------- Custom Promo ---------- */
async function initCustomPromo() {
    const grid = $('#custom-base-grid');
    if (!grid) return;

    try {
        const response = await Api.get('products.php?type=custom_base');
        if (!response.success) return;

        const products = response.data;
        if (!products.length) {
            grid.hidden = true;
            return;
        }

        grid.innerHTML = products
            .map(p => {
                const unit = formatPrice(p.base_price);
                const fee = formatPrice(35000);
                return `
                    <article class="base-option">
                        <div class="base-option__thumb"><img src="${imageUrl(p.cover_image)}" alt="${escapeHtml(p.name)}"></div>
                        <div>
                            <strong>${escapeHtml(p.name)}</strong>
                            <span class="base-option__price">${unit} <small style="opacity: 0.8">· biaya cetak ${fee}</small></span>
                        </div>
                    </article>`;
            })
            .join('');
    } catch (e) {
        console.error('Custom promo error:', e);
    }
}

/* ---------- Global Bindings ---------- */
bind(document, 'click', (e) => {
    if (e.target.closest('[data-close-modal]')) closeModal();
});

/* ---------- Init ---------- */
jQuery(() => {
    const pill = document.getElementById('nav-pill');
    if (pill) {
        const onScroll = () => pill.classList.toggle('is-scrolled', window.scrollY > 8);
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }
});

jQuery(async () => {
    await Auth.load();
    if (Auth.user) await Cart.load();
    jQuery('#navCartBadge, #tabCartBadge').text(Cart.count());

    initHeader();
    initHome();
    initCatalog();
    initProductDetail();
    initCartPage();
    initCheckout();
    initOrdersPage();
    initOrderDetail();
    initCustomStudio();
    initCustomStatus();
    initCustomPromo();
    initAuthForms();
    initProfile();

    Cart.onChange(() => {
        const el = $('#cart-count');
        if (el) el.textContent = Cart.count();
    });
});