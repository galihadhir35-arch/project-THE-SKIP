/* ==========================================================================
   MerchVerse — Admin
   Dimuat SETELAH app.js. Seluruh helper bersama (MV_BASE, $, $$, bind, Api,
   Auth, statusBadge, toast, openModal, emptyState, baseUrl, escapeHtml, ...)
   berasal dari app.js. JANGAN mendeklarasikan ulang const/let yang sama di sini:
   redeklarasi membuat browser menolak seluruh file ini (SyntaxError).
   ========================================================================== */

function adminTableEmpty(cols, message) {
    return `<tr><td colspan="${cols}" class="table-empty">${escapeHtml(message)}</td></tr>`;
}

function renderAdminPager(anchorEl, meta, onPageChange) {
    if (!anchorEl) return;
    const host = anchorEl.closest('.table-wrap') || anchorEl;
    const parent = host.parentElement;
    if (!parent) return;
    let pager = parent.querySelector(':scope > .admin-pager');
    const totalPages = Number(meta?.total_pages || 1);
    const page = Number(meta?.page || 1);
    if (totalPages <= 1) {
        if (pager) pager.remove();
        return;
    }
    if (!pager) {
        pager = document.createElement('div');
        pager.className = 'admin-pager d-flex justify-content-between align-items-center mt-s flex-wrap gap-s';
        host.insertAdjacentElement('afterend', pager);
    }
    pager.innerHTML = `
        <span class="muted">Halaman ${page} dari ${totalPages} (${Number(meta?.total || 0)} data)</span>
        <div class="d-flex gap-s">
            <button type="button" class="btn btn--outline btn--sm" data-pager-prev ${page <= 1 ? 'disabled' : ''}>Sebelumnya</button>
            <button type="button" class="btn btn--outline btn--sm" data-pager-next ${page >= totalPages ? 'disabled' : ''}>Berikutnya</button>
        </div>`;
    const prevBtn = pager.querySelector('[data-pager-prev]');
    const nextBtn = pager.querySelector('[data-pager-next]');
    if (prevBtn) prevBtn.onclick = () => page > 1 && onPageChange(page - 1);
    if (nextBtn) nextBtn.onclick = () => page < totalPages && onPageChange(page + 1);
}

/* ---------- Responsive Table Labels ---------- */
function initResponsiveTableLabels() {
    function labelTables() {
        $$(".table-wrap table").forEach((table) => {
            const headers = $$("thead th", table).map((th) => th.textContent.trim());
            if (!headers.length) return;
            $$("tbody tr", table).forEach((tr) => {
                const cells = $$("td", tr);
                if (cells.length === 1 && cells[0].hasAttribute("colspan")) {
                    cells[0].removeAttribute("data-label");
                    return;
                }
                cells.forEach((cell, index) => {
                    cell.setAttribute("data-label", headers[index] || "");
                });
            });
        });
    }

    labelTables();
    let frame = null;
    const observer = new MutationObserver(() => {
        if (frame) return;
        frame = requestAnimationFrame(() => {
            frame = null;
            labelTables();
        });
    });
    observer.observe(document.body, { childList: true, subtree: true });
}

/* ---------- Dashboard ---------- */
async function initAdminDashboard() {
    const root = $('#admin-dashboard');
    if (!root) return;
    if (!Auth.requireAdmin()) return;

    try {
        // Get stats via multiple API calls or create a dedicated endpoint
        // For now, we'll fetch data from existing endpoints
        const [ordersRes, pendingPayRes, customRes, productsRes] = await Promise.all([
            Api.get('admin/orders.php?limit=20'),
            Api.get('admin/orders.php?payment_status=pending_verification&limit=50'),
            Api.get('admin/custom-requests.php?limit=50'),
            Api.get('admin/products.php?limit=50')
        ]);

        const orders = ordersRes.success ? ordersRes.data : [];
        const pendingOrdersList = pendingPayRes.success ? pendingPayRes.data : orders.filter((o) => o.payment_status === 'pending_verification');
        const requests = customRes.success ? customRes.data : [];
        const products = productsRes.success ? productsRes.data : [];

        const revenue = orders
            .filter((o) => o.payment_status === 'verified')
            .reduce((sum, o) => sum + Number(o.total), 0);

        // Angka ringkasan dihitung server (daftar pesanan di atas hanya halaman pertama).
        const statsRes = await Api.get('admin/stats.php');
        const t = statsRes.success ? statsRes.data.totals : null;
        const stats = {
            orders: t ? t.orders : orders.length,
            revenue: formatPrice(t ? t.revenue : orders.filter((o) => o.payment_status === 'verified').reduce((sum, o) => sum + Number(o.total), 0)),
            pendingPayments: t ? t.pending_payments : orders.filter((o) => o.payment_status === 'pending_verification').length,
            pendingCustom: t ? t.pending_custom : requests.filter((r) => ['submitted', 'under_review'].includes(r.status)).length,
            products: t ? t.products : products.length,
        };

        if (statsRes.success) {
            const chart = $('#admin-revenue-chart');
            if (chart) {
                const days = statsRes.data.revenue_7d;
                const max = Math.max(1, ...days.map((d) => d.total));
                chart.innerHTML = days.map((d) => {
                    const h = Math.round((d.total / max) * 100);
                    const label = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric' }).format(new Date(d.date + 'T00:00:00'));
                    return `<div class="mini-bars__col" title="${escapeHtml(label)}: ${escapeHtml(formatPrice(d.total))}">
                        <span class="mini-bars__val">${d.total ? escapeHtml(formatPrice(d.total).replace('Rp ', '')) : ''}</span>
                        <span class="mini-bars__bar" style="height:${Math.max(h, d.total ? 4 : 1)}%"></span>
                        <span class="mini-bars__lbl">${escapeHtml(label)}</span>
                    </div>`;
                }).join('');
            }
            const top = $('#admin-top-products');
            if (top) {
                const items = statsRes.data.top_products;
                top.innerHTML = items.length
                    ? items.map((p) => `<li><span>${escapeHtml(p.name)}</span><strong>${p.qty} pcs</strong><small class="muted">${escapeHtml(formatPrice(p.revenue))}</small></li>`).join('')
                    : '<li class="muted">Belum ada penjualan terverifikasi.</li>';
            }
        }

        $('#stat-orders') && ($('#stat-orders').textContent = stats.orders);
        $('#stat-revenue') && ($('#stat-revenue').textContent = stats.revenue);
        $('#stat-pending-payments') && ($('#stat-pending-payments').textContent = stats.pendingPayments);
        $('#stat-pending-custom') && ($('#stat-pending-custom').textContent = stats.pendingCustom);
        $('#stat-products') && ($('#stat-products').textContent = stats.products);

        const recent = [...orders]
            .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
            .slice(0, 6);

        const recentBody = $('#admin-recent-orders');
        if (recentBody) {
            recentBody.innerHTML = recent.length
                ? recent
                    .map(
                        (o) => `
                        <tr>
                            <td><strong>${escapeHtml(o.order_code)}</strong><br><small class="muted">${escapeHtml(o.recipient_name || 'N/A')}</small></td>
                            <td>${o.order_type === 'custom' ? 'Custom' : 'Reguler'}</td>
                            <td>${formatPrice(o.total)}</td>
                            <td>${statusBadge('payment', o.payment_status)}</td>
                            <td>${statusBadge('order', o.status)}</td>
                            <td class="table-actions"><a class="link" href="${baseUrl(`admin/orders.php?highlight=${encodeURIComponent(o.id)}`)}">Kelola</a></td>
                        </tr>`
                    )
                    .join("")
                : adminTableEmpty(6, "Belum ada pesanan.");
        }

        const queue = $('#admin-queue');
        if (queue) {
            const pendingCustom = requests.filter((r) => ['submitted', 'under_review'].includes(r.status));
            const pendingPayments = pendingOrdersList;
            const rows = [];

            pendingCustom.forEach((r) => {
                rows.push(`
                    <div class="queue-item">
                        <div>
                            <strong>${escapeHtml(r.id)} — ${escapeHtml(r.product_name)}</strong>
                            <p class="muted">${escapeHtml(r.size)} / ${escapeHtml(r.color)} · ${r.quantity} unit · ${formatDateShort(r.created_at)}</p>
                        </div>
                        <div class="d-flex gap-s align-center">
                            ${statusBadge('custom', r.status)}
                            <a class="btn btn--primary btn--sm" href="${baseUrl("admin/custom-requests.php")}">Tinjau</a>
                        </div>
                    </div>`);
            });

            pendingPayments.forEach((o) => {
                rows.push(`
                    <div class="queue-item">
                        <div>
                            <strong>${escapeHtml(o.order_code)} — ${formatPrice(o.total)}</strong>
                            <p class="muted">Bukti pembayaran menunggu verifikasi.</p>
                        </div>
                        <div class="d-flex gap-s align-center">
                            ${statusBadge('payment', o.payment_status)}
                            <a class="btn btn--primary btn--sm" href="${baseUrl("admin/payments.php")}">Verifikasi</a>
                        </div>
                    </div>`);
            });

            queue.innerHTML = rows.length ? rows.join("") : `<p class="muted">Tidak ada item yang menunggu tindakan.</p>`;
        }

    } catch (e) {
        console.error('Dashboard error:', e);
        toast('Gagal memuat dashboard', 'error');
    }
}

/* ---------- Products ---------- */
function productFormHtml(product) {
    const isNew = !product;
    const p = product || {
        id: "",
        name: "",
        category: "apparel",
        product_type: "official",
        price: 0,
        description: "",
        cover: "images/products/tshirt-classic.jpg",
        active: true,
        featured: false,
        variants: [{ id: "", sku: "", size: "—", color: "—", price_adjustment: 0, stock: 0, active: true }],
    };

    const variantRows = (p.variants || [])
        .map(
            (v) => `
            <tr>
                <td><input class="form-control form-control--sm" data-variant-field="sku" data-variant-id="${escapeHtml(v.id || '')}" value="${escapeHtml(v.sku)}"></td>
                <td><input class="form-control form-control--sm" data-variant-field="size" data-variant-id="${escapeHtml(v.id || '')}" value="${escapeHtml(v.size)}"></td>
                <td><input class="form-control form-control--sm" data-variant-field="color" data-variant-id="${escapeHtml(v.id || '')}" value="${escapeHtml(v.color)}"></td>
                <td><input type="number" min="0" class="form-control form-control--sm" data-variant-field="stock" data-variant-id="${escapeHtml(v.id || '')}" value="${v.stock_qty || 0}"></td>
                <td><input type="number" min="0" step="1000" class="form-control form-control--sm" data-variant-field="price_adjustment" data-variant-id="${escapeHtml(v.id || '')}" value="${v.price_adjustment || 0}"></td>
            </tr>`
        )
        .join("");

    return `
        <h2 class="modal__title">${isNew ? "Tambah Produk" : "Ubah Produk"}</h2>
        <form id="product-form" data-product-id="${escapeHtml(p.id || '')}" novalidate>
            <div class="modal-body-scroll">
            <div class="form-group">
                <label for="pf-name">Nama produk</label>
                <input id="pf-name" class="form-control" value="${escapeHtml(p.name)}" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="pf-category">Kategori</label>
                    <select id="pf-category" class="form-control">
                        ${["apparel", "accessories", "collectibles"].map((c) => `<option value="${c}" ${p.category === c ? "selected" : ""}>${c}</option>`).join("")}
                    </select>
                </div>
                <div class="form-group">
                    <label for="pf-type">Tipe</label>
                    <select id="pf-type" class="form-control">
                        <option value="official" ${p.product_type === "official" ? "selected" : ""}>Resmi</option>
                        <option value="custom_base" ${p.product_type === "custom_base" ? "selected" : ""}>Dasar Custom</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="pf-price">Harga dasar (Rp)</label>
                    <input id="pf-price" type="number" min="0" step="1000" class="form-control" value="${p.price || 0}" required>
                </div>
                <div class="form-group">
                    <label for="pf-featured">Unggulan</label>
                    <select id="pf-featured" class="form-control">
                        <option value="0" ${!p.featured ? "selected" : ""}>Tidak</option>
                        <option value="1" ${p.featured ? "selected" : ""}>Ya</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="pf-cover">Path gambar</label>
                <input id="pf-cover" class="form-control" value="${escapeHtml(p.cover)}">
                <p class="form-hint">Contoh: images/products/tshirt-classic.svg</p>
            </div>
            <div class="form-group">
                <label for="pf-cover-file">Unggah foto produk</label>
                <input id="pf-cover-file" type="file" accept="image/jpeg,image/png,image/webp" class="form-control">
                <p class="form-hint">Opsional. JPG/PNG/WebP maks 5 MB. Jika dipilih, path gambar di atas akan diganti otomatis.</p>
            </div>
            <div class="form-group">
                <label for="pf-description">Deskripsi</label>
                <textarea id="pf-description" class="form-control" rows="3">${escapeHtml(p.description)}</textarea>
            </div>
            <div class="form-group">
                <label>Varian & stok</label>
                <div class="table-wrap">
                    <table class="table-compact">
                        <thead><tr><th>SKU</th><th>Ukuran</th><th>Warna</th><th>Stok</th><th>+Harga</th></tr></thead>
                        <tbody>${variantRows}</tbody>
                    </table>
                </div>
                <button type="button" class="btn btn--outline btn--sm mt-s" id="add-variant-btn">+ Tambah Varian</button>
            </div>
            <div class="form-group">
                <label for="pf-active">Status</label>
                <select id="pf-active" class="form-control">
                    <option value="1" ${p.active !== false ? "selected" : ""}>Aktif</option>
                    <option value="0" ${p.active === false ? "selected" : ""}>Nonaktif</option>
                </select>
            </div>
            </div>
            <div id="pf-error" class="alert alert-danger" role="alert" hidden></div>
            <div class="modal__actions">
                <button type="button" class="btn btn--outline" data-close-modal>Batal</button>
                <button type="submit" class="btn btn--primary">Simpan Produk</button>
            </div>
        </form>`;
}

function openProductModal(product) {
    openModal(productFormHtml(product));
    const form = $('#product-form');

    bind('#add-variant-btn', 'click', () => {
        const tbody = $('#product-form tbody');
        if (!tbody) return;
        const tr = document.createElement("tr");
        tr.innerHTML = `
            <td><input class="form-control form-control--sm" data-variant-field="sku" data-variant-id="" value=""></td>
            <td><input class="form-control form-control--sm" data-variant-field="size" data-variant-id="" value="—"></td>
            <td><input class="form-control form-control--sm" data-variant-field="color" data-variant-id="" value="—"></td>
            <td><input type="number" min="0" class="form-control form-control--sm" data-variant-field="stock" data-variant-id="" value="0"></td>
            <td><input type="number" min="0" step="1000" class="form-control form-control--sm" data-variant-field="price_adjustment" data-variant-id="" value="0"></td>`;
        tbody.appendChild(tr);
    });

    const errorBox = $('#pf-error');
    const submitBtn = form.querySelector('button[type="submit"]');
    const saveLabel = submitBtn ? submitBtn.textContent : '';

    function clearProductError() {
        if (errorBox) {
            errorBox.textContent = '';
            errorBox.hidden = true;
        }
        $$('#product-form .is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    }

    function showProductError(message, field) {
        if (errorBox) {
            errorBox.textContent = message;
            errorBox.hidden = false;
        }
        $$('#product-form .is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        if (field) {
            field.classList.add('is-invalid');
            if (typeof field.focus === 'function') field.focus();
            if (typeof field.scrollIntoView === 'function') {
                field.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
        toast(message, 'error');
    }

    bind(form, 'submit', async (e) => {
        e.preventDefault();
        clearProductError();

        const nameInput = $('#pf-name');
        const priceInput = $('#pf-price');
        const name = nameInput.value.trim();
        const price = Number(priceInput.value);

        const rows = $$('#product-form tbody tr');
        const variants = [];
        rows.forEach((row) => {
            const inputs = row.querySelectorAll('[data-variant-field]');
            if (!inputs.length) return;
            const variant = { id: inputs[0].dataset.variantId || "" };
            inputs.forEach((input) => {
                const field = input.dataset.variantField;
                variant[field] = field === "stock" || field === "price_adjustment" ? Number(input.value) || 0 : input.value.trim();
            });
            variants.push(variant);
        });

        if (!name) {
            showProductError('Nama produk wajib diisi.', nameInput);
            return;
        }
        if (!(price > 0)) {
            showProductError('Harga dasar harus lebih dari 0.', priceInput);
            return;
        }
        if (!variants.length) {
            showProductError('Minimal satu varian diperlukan.', $('#add-variant-btn'));
            return;
        }
        for (let i = 0; i < variants.length; i++) {
            const v = variants[i];
            const row = rows[i];
            if (!v.size) {
                showProductError(`Ukuran varian baris ${i + 1} wajib diisi.`, row.querySelector('[data-variant-field="size"]'));
                return;
            }
            if (!v.color) {
                showProductError(`Warna varian baris ${i + 1} wajib diisi.`, row.querySelector('[data-variant-field="color"]'));
                return;
            }
            if (v.stock < 0) {
                showProductError(`Stok varian baris ${i + 1} tidak boleh negatif.`, row.querySelector('[data-variant-field="stock"]'));
                return;
            }
        }

        const productData = {
            name,
            category: $('#pf-category').value,
            product_type: $('#pf-type').value,
            price,
            featured: $('#pf-featured').value === "1",
            cover: $('#pf-cover').value.trim() || "images/products/tshirt-classic.jpg",
            description: $('#pf-description').value.trim(),
            active: $('#pf-active').value === "1",
            variants
        };

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan…';
        }

        try {
            let response;
            const productId = form.dataset.productId;
            const coverInput = $('#pf-cover-file');
            const coverFile = coverInput && coverInput.files ? coverInput.files[0] : null;

            if (coverFile) {
                const uploadData = new FormData();
                uploadData.append('cover_image', coverFile);
                const uploadRes = await Api.postForm('admin/upload-product-image.php', uploadData);
                if (!uploadRes || uploadRes.success === false) {
                    throw new Error((uploadRes && uploadRes.message) || 'Gagal mengunggah gambar produk.');
                }
                const coverPath = uploadRes.data && uploadRes.data.path;
                if (!coverPath) throw new Error('Server upload tidak mengembalikan path gambar.');
                productData.cover = coverPath;
                $('#pf-cover').value = coverPath;
            }

            if (productId) {
                response = await Api.put(`admin/products.php?id=${encodeURIComponent(productId)}`, productData);
            } else {
                response = await Api.post('admin/products.php', productData);
            }

            if (!response || response.success === false) {
                throw new Error((response && response.message) || 'Gagal menyimpan produk.');
            }

            closeModal();
            toast("Produk tersimpan.");
            setTimeout(() => location.reload(), 400);
        } catch (err) {
            showProductError(err.message || 'Gagal menyimpan produk.');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = saveLabel;
            }
        }
    });
}

async function initAdminProducts() {
    const body = $('#admin-products-body');
    if (!body) return;
    if (!Auth.requireAdmin()) return;

    const search = $('#admin-product-search');
    let currentPage = 1;

    async function render(page = currentPage) {
        currentPage = page;
        const term = (search ? search.value : "").trim();
        try {
            const qs = new URLSearchParams({ page: String(currentPage), limit: '50' });
            if (term) qs.set('q', term);
            const response = await Api.get('admin/products.php?' + qs.toString());
            if (!response.success) throw new Error('Gagal memuat produk');

            const products = response.data;

            body.innerHTML = products.length
                ? products
                    .map(
                        (p) => `
                        <tr class="${p.active === false || Number(p.active) === 0 ? "row-muted" : ""}">
                            <td><img class="table-thumb" src="${imageUrl(p.cover)}" alt="${escapeHtml(p.name)}" onerror="this.onerror=null;this.src='${baseUrl('assets/images/products/placeholder.svg')}';"></td>
                            <td><strong>${escapeHtml(p.name)}</strong><br><small class="muted">${escapeHtml(p.slug)}</small></td>
                            <td>${escapeHtml(p.category)}</td>
                            <td>${p.product_type === "custom_base" ? "Custom Base" : "Official"}</td>
                            <td>${formatPrice(p.price)}</td>
                            <td>${p.total_stock || 0}</td>
                            <td>${p.active === false || Number(p.active) === 0 ? '<span class="badge badge--critical">Nonaktif</span>' : '<span class="badge badge--success">Aktif</span>'}</td>
                            <td class="table-actions">
                                <button type="button" class="btn btn--outline btn--sm" data-edit="${escapeHtml(p.id)}">Ubah</button>
                                <button type="button" class="btn btn--outline btn--sm ${p.active === false || Number(p.active) === 0 ? "" : "text-critical"}" data-toggle="${escapeHtml(p.id)}">${p.active === false || Number(p.active) === 0 ? "Aktifkan" : "Nonaktifkan"}</button>
                                <button type="button" class="btn btn--outline btn--sm text-critical" data-delete="${escapeHtml(p.id)}" data-name="${escapeHtml(p.name)}">Hapus</button>
                            </td>
                        </tr>`
                    )
                    .join("")
                : adminTableEmpty(8, term ? "Tidak ada produk yang cocok dengan pencarian." : "Belum ada produk.");

            renderAdminPager(body, response.meta, (nextPage) => render(nextPage));
        } catch (e) {
            console.error('Products render error:', e);
            body.innerHTML = adminTableEmpty(8, 'Gagal memuat produk');
        }
    }

    bind('#btn-add-product', 'click', () => openProductModal(null));
    if (search) bind(search, 'input', () => render(1));

    bind(body, 'click', async (e) => {
        const editBtn = e.target.closest("[data-edit]");
        if (editBtn) {
            try {
                const response = await Api.get(`admin/products.php?id=${encodeURIComponent(editBtn.dataset.edit)}`);
                if (response.success && response.data) {
                    const payload = response.data.product || response.data;
                    if (response.data.variants) payload.variants = response.data.variants;
                    openProductModal(payload);
                }
            } catch (err) {
                toast('Gagal memuat produk', 'error');
            }
            return;
        }

        const toggleBtn = e.target.closest("[data-toggle]");
        if (toggleBtn) {
            const productId = toggleBtn.dataset.toggle;
            try {
                const response = await Api.get(`admin/products.php?id=${encodeURIComponent(productId)}`);
                if (!response.success || !response.data) return;

                const product = response.data.product || response.data;
                const newActive = !product.active && product.active !== 0;

                if (!confirm(`${newActive ? "Aktifkan" : "Nonaktifkan"} produk "${product.name}"?`)) return;

                const updateRes = await Api.put(`admin/products.php?id=${encodeURIComponent(productId)}`, { active: newActive });
                if (!updateRes.success) throw new Error(updateRes.message);

                toast("Status produk diperbarui.");
                render();
            } catch (err) {
                toast(err.message || 'Gagal mengubah status', 'error');
            }
            return;
        }

        const deleteBtn = e.target.closest("[data-delete]");
        if (deleteBtn) {
            const productId = deleteBtn.dataset.delete;
            const productName = deleteBtn.dataset.name || 'ini';
            if (!confirm(`Hapus produk "${productName}"? Produk yang sudah dipakai pesanan atau custom request tidak dapat dihapus.`)) return;

            try {
                const response = await Api.delete(`admin/products.php?id=${encodeURIComponent(productId)}`);
                if (!response.success) throw new Error(response.message);

                toast("Produk dihapus.");
                render();
            } catch (err) {
                toast(err.message || 'Gagal menghapus produk', 'error');
            }
        }
    });

    await render();
}

/* ---------- Orders ---------- */
function orderManageModal(order) {
    return `
        <h2 class="modal__title">Kelola Pesanan ${escapeHtml(order.order_code)}</h2>
        <div class="modal__meta">
            <p><strong>${escapeHtml(order.recipient_name)}</strong> · ${order.order_type === "custom" ? "Custom Merch" : "Reguler"}</p>
            <p class="muted">Total ${formatPrice(order.total)} · ${statusBadge("payment", order.payment_status)}</p>
        </div>
        <form id="order-manage-form" data-order-id="${escapeHtml(order.id)}">
            <div class="form-group">
                <label for="of-status">Status pesanan</label>
                <select id="of-status" class="form-control">
                    ${Object.entries({
                        awaiting_payment: 'Menunggu Pembayaran',
                        payment_review: 'Verifikasi Pembayaran',
                        processing: 'Diproses',
                        shipped: 'Dikirim',
                        completed: 'Selesai',
                        cancelled: 'Dibatalkan'
                    }).map(([key, label]) => `<option value="${key}" ${order.status === key ? "selected" : ""}>${label}</option>`).join("")}
                </select>
                <p class="form-hint">Status processing/shipped/completed hanya setelah pembayaran terverifikasi.</p>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="of-courier">Kurir / layanan</label>
                    <input id="of-courier" class="form-control" value="${escapeHtml(order.courier_name || "")}" placeholder="Contoh: JNE Reguler">
                </div>
                <div class="form-group">
                    <label for="of-tracking">Nomor resi</label>
                    <input id="of-tracking" class="form-control" value="${escapeHtml(order.tracking_number || "")}" placeholder="Opsional sebelum dikirim">
                </div>
            </div>
            <div class="form-group">
                <label for="of-note">Catatan perubahan status</label>
                <textarea id="of-note" class="form-control" rows="2" placeholder="Contoh: Paket diserahkan ke kurir."></textarea>
            </div>
            <div class="modal__actions">
                <button type="button" class="btn btn--outline" data-close-modal>Batal</button>
                <button type="submit" class="btn btn--primary">Simpan Perubahan</button>
            </div>
        </form>`;
}

async function initAdminOrders() {
    const body = $('#admin-orders-body');
    if (!body) return;
    if (!Auth.requireAdmin()) return;

    const filter = $('#admin-order-filter');
    const search = $('#admin-order-search');
    const from = $('#admin-order-from');
    const to = $('#admin-order-to');
    const exportLink = $('#admin-order-export');
    const highlight = new URLSearchParams(location.search).get("highlight");
    let currentPage = 1;
    let searchTimer;

    async function render(page = currentPage) {
        currentPage = page;
        try {
            const qs = new URLSearchParams();
            if (search && search.value.trim() !== "") qs.set('q', search.value.trim());
            if (filter && filter.value !== "all") qs.set('status', filter.value);
            if (from && from.value) qs.set('from', from.value);
            if (to && to.value) qs.set('to', to.value);
            qs.set('page', String(currentPage));
            qs.set('limit', '50');
            if (exportLink) {
                const ex = new URLSearchParams(qs);
                ex.delete('limit');
                ex.delete('page');
                ex.set('export', 'csv');
                exportLink.href = apiUrl('admin/orders.php?' + ex.toString());
            }
            const url = 'admin/orders.php' + (qs.toString() ? '?' + qs.toString() : '');

            const response = await Api.get(url);
            if (!response.success) throw new Error('Gagal memuat pesanan');

            const orders = response.data;

            body.innerHTML = orders.length
                ? orders
                    .map(
                        (o) => `
                        <tr class="${highlight === o.id ? "row-highlight" : ""}">
                            <td><strong>${escapeHtml(o.order_code)}</strong><br><small class="muted">${formatDateShort(o.created_at)}</small></td>
                            <td>${escapeHtml(o.recipient_name)}</td>
                            <td>${o.order_type === "custom" ? "Custom" : "Reguler"}</td>
                            <td>${formatPrice(o.total)}</td>
                            <td>${statusBadge("payment", o.payment_status)}</td>
                            <td>${statusBadge("order", o.status)}</td>
                            <td>${escapeHtml(o.tracking_number || "—")}</td>
                            <td class="table-actions"><button type="button" class="btn btn--outline btn--sm" data-manage="${escapeHtml(o.id)}">Kelola</button></td>
                        </tr>`
                    )
                    .join("")
                : adminTableEmpty(8, "Tidak ada pesanan pada filter ini.");

            renderAdminPager(body, response.meta, (nextPage) => render(nextPage));
        } catch (e) {
            console.error('Orders render error:', e);
            body.innerHTML = adminTableEmpty(8, 'Gagal memuat pesanan');
        }
    }

    if (filter) bind(filter, 'change', () => render(1));
    if (search) bind(search, 'input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => render(1), 300);
    });
    if (from) bind(from, 'change', () => render(1));
    if (to) bind(to, 'change', () => render(1));

    bind(body, 'click', (e) => {
        const btn = e.target.closest("[data-manage]");
        if (!btn) return;
        const orderId = btn.dataset.manage;

        // Fetch full order details
        Api.get(`admin/orders.php?id=${encodeURIComponent(orderId)}`)
        .then(response => {
            if (response.success && response.data) {
                openModal(orderManageModal({ ...response.data.order, payment_status: (response.data.payments || [])[0]?.status }));
            }
        })
        .catch(err => {
            console.error(err);
            toast('Gagal memuat detail pesanan', 'error');
        });
    });

    // Handle form submission via event delegation on modal
    jQuery(document).on('submit', '#order-manage-form', async function (ev) {
        ev.preventDefault();
        const form = this;
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn && submitBtn.disabled) return;
        const origLabel = submitBtn ? submitBtn.textContent : '';
        const orderId = form.dataset.orderId;

        const nextStatus = $('#of-status').value;
        const courier = $('#of-courier').value.trim();
        const tracking = $('#of-tracking').value.trim();
        const note = $('#of-note').value.trim();

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan…';
        }

        try {
            const checkRes = await Api.get(`admin/orders.php?id=${encodeURIComponent(orderId)}`);
            if (!checkRes.success) throw new Error('Pesanan tidak ditemukan');

            const current = { ...checkRes.data.order, payment_status: (checkRes.data.payments || [])[0]?.status };
            const needsPaid = ["processing", "shipped", "completed"].includes(nextStatus);
            if (needsPaid && current.payment_status !== "verified") {
                toast("Pembayaran belum terverifikasi. Verifikasi bukti pembayaran terlebih dahulu.", "error");
                return;
            }

            const response = await Api.put('admin/orders.php', {
                id: orderId,
                status: nextStatus,
                courier_name: courier,
                tracking_number: tracking,
                notes: note
            });

            if (!response.success) throw new Error(response.message);

            closeModal();
            toast("Pesanan diperbarui.");
            render();
        } catch (err) {
            toast(err.message || 'Gagal memperbarui pesanan', 'error');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = origLabel;
            }
        }
    });

    await render();
    if (highlight) {
        const row = body.querySelector(".row-highlight");
        if (row) row.scrollIntoView({ behavior: "smooth", block: "center" });
    }
}

/* ---------- Custom requests ---------- */
function customReviewModal(request) {
    const preview = request.design_file_path
        ? `<img class="review-preview" src="${apiUrl('custom/file.php?id=' + encodeURIComponent(request.id))}" alt="Desain custom">`
        : `<div class="design-placeholder">${icon("palette")}<span>${escapeHtml(request.design_file_path || "Tidak ada file")}</span></div>`;

    return `
        <h2 class="modal__title">Tinjauan ${escapeHtml(request.code || request.id)}</h2>
        <form id="custom-review-form" data-request-id="${escapeHtml(request.id)}" novalidate>
            <div class="modal-body-scroll">
                <div class="review-layout">
                    <div class="review-preview-wrap">${preview}</div>
                    <div>
                        <p><strong>${escapeHtml(request.product_name)}</strong></p>
                        <p class="muted">${escapeHtml(request.size)} · ${escapeHtml(request.color)} · ${request.quantity} unit</p>
                        <p class="muted">Pemohon: ${escapeHtml(request.username || request.user_id)}</p>
                        ${request.design_notes ? `<p class="request-note"><strong>Catatan pembeli:</strong> ${escapeHtml(request.design_notes)}</p>` : ""}
                    </div>
                </div>
                <div class="form-group">
                    <label for="cr-status">Keputusan</label>
                    <select id="cr-status" class="form-control">
                        <option value="under_review" ${request.status === "under_review" ? "selected" : ""}>Sedang Ditinjau</option>
                        <option value="approved" ${request.status === "approved" ? "selected" : ""}>Setujui Desain</option>
                        <option value="revision_requested" ${request.status === "revision_requested" ? "selected" : ""}>Minta Revisi</option>
                        <option value="rejected" ${request.status === "rejected" ? "selected" : ""}>Tolak</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="cr-price">Harga final per unit (Rp)</label>
                    <input id="cr-price" type="number" min="0" step="1" class="form-control" value="${request.quoted_unit_price || ""}" placeholder="Wajib saat menyetujui">
                    <p class="form-hint">Harga estimasi studio bukan harga final. Total = harga final × jumlah + ongkir.</p>
                </div>
                <div class="form-group">
                    <label for="cr-note">Catatan admin</label>
                    <textarea id="cr-note" class="form-control" rows="3" placeholder="Alasan revisi/penolakan atau catatan produksi">${escapeHtml(request.admin_note || "")}</textarea>
                </div>
            </div>
            <div class="modal__actions">
                <button type="button" class="btn btn--outline" data-close-modal>Batal</button>
                <button type="submit" class="btn btn--primary">Simpan Keputusan</button>
            </div>
        </form>`;
}

async function initAdminCustomRequests() {
    const root = $('#admin-custom-requests');
    if (!root) return;
    if (!Auth.requireAdmin()) return;
    const filter = $('#admin-custom-filter');
    let currentPage = 1;

    async function render(page = currentPage) {
        currentPage = page;
        try {
            const qs = new URLSearchParams({ page: String(currentPage), limit: '50' });
            if (filter && filter.value !== "all") {
                qs.set('status', filter.value);
            }
            const url = 'admin/custom-requests.php?' + qs.toString();

            const response = await Api.get(url);
            if (!response.success) throw new Error('Gagal memuat custom request');

            const requests = response.data;

            root.innerHTML = requests.length
                ? requests
                    .map((r) => {
                        const canReview = r.status !== "ordered";
                        const preview = r.design_file_path
                            ? `<img src="${apiUrl('custom/file.php?id=' + encodeURIComponent(r.id))}" alt="Desain ${escapeHtml(r.code || r.id)}">`
                            : `<div class="design-placeholder">${icon("palette")}<span>${escapeHtml(r.design_file_path || "Tidak ada file")}</span></div>`;

                        return `
                            <article class="admin-request card">
                                <div class="admin-request__preview">${preview}</div>
                                <div class="admin-request__body">
                                    <div class="d-flex justify-between gap-s flex-wrap">
                                        <div>
                                            <p class="eyebrow">${escapeHtml(r.code || r.id)} · ${formatDateShort(r.created_at)}</p>
                                            <h3>${escapeHtml(r.product_name)}</h3>
                                            <p class="muted">Pemohon: ${escapeHtml(r.username || r.user_id)} · ${escapeHtml(r.size)} / ${escapeHtml(r.color)} · ${r.quantity} unit</p>
                                        </div>
                                        ${statusBadge("custom", r.status)}
                                    </div>
                                    ${r.design_notes ? `<p class="request-note"><strong>Catatan pembeli:</strong> ${escapeHtml(r.design_notes)}</p>` : ""}
                                    ${r.admin_note ? `<p class="muted"><strong>Catatan admin:</strong> ${escapeHtml(r.admin_note)}</p>` : ""}
                                    ${r.quoted_unit_price ? `<p><strong>Harga final:</strong> ${formatPrice(r.quoted_unit_price)} / unit</p>` : ""}
                                    <div class="d-flex gap-s flex-wrap mt-s">
                                        ${canReview ? `<button type="button" class="btn btn--primary btn--sm" data-review="${escapeHtml(r.id)}">Tinjau / Ubah Keputusan</button>` : `<span class="badge badge--neutral">Sudah menjadi pesanan</span>`}
                                    </div>
                                </div>
                            </article>`;
                    })
                    .join("")
                : emptyState("palette", "Tidak ada custom request", "Belum ada permintaan pada filter ini.");

            renderAdminPager(root, response.meta, (nextPage) => render(nextPage));
        } catch (e) {
            console.error('Custom requests render error:', e);
            root.innerHTML = emptyState("alert", "Gagal memuat data", e.message);
        }
    }

    if (filter) bind(filter, 'change', () => render(1));

    bind(root, 'click', (e) => {
        const btn = e.target.closest("[data-review]");
        if (!btn) return;
        const requestId = btn.dataset.review;

        Api.get(`admin/custom-requests.php?id=${encodeURIComponent(requestId)}`)
        .then(response => {
            if (response.success && response.data) {
                openModal(customReviewModal(response.data));
            }
        })
        .catch(err => {
            console.error(err);
            toast('Gagal memuat detail custom request', 'error');
        });
    });

    // Handle form submission via event delegation on modal
    jQuery(document).off('submit.customReview').on('submit.customReview', '#custom-review-form', async function (ev) {
        ev.preventDefault();
        const form = this;
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn && submitBtn.disabled) return;
        const origLabel = submitBtn ? submitBtn.textContent : '';
        const requestId = form.dataset.requestId;

        const status = $('#cr-status').value;
        const price = Number($('#cr-price').value) || 0;
        const note = $('#cr-note').value.trim();

        if (status === "approved" && price <= 0) {
            toast("Harga final per unit wajib diisi saat menyetujui desain.", "error");
            return;
        }
        if (["revision_requested", "rejected"].includes(status) && !note) {
            toast("Catatan admin wajib diisi untuk revisi atau penolakan.", "error");
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan…';
        }

        try {
            const response = await Api.put('admin/custom-requests.php', {
                id: requestId,
                status,
                quoted_unit_price: status === "approved" ? price : 0,
                admin_note: note
            });

            if (!response.success) throw new Error(response.message);

            closeModal();
            toast("Keputusan custom request disimpan.");
            render();
        } catch (err) {
            toast(err.message || 'Gagal menyimpan keputusan', 'error');
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = origLabel;
            }
        }
    });

    await render();
}

/* ---------- Payments ---------- */
async function initAdminPayments() {
    const root = $('#admin-payments');
    if (!root) return;
    if (!Auth.requireAdmin()) return;

    async function render() {
        try {
            const [pendingRes, rejectedRes, awaitingRes] = await Promise.all([
                Api.get('admin/orders.php?payment_status=pending_verification&limit=50'),
                Api.get('admin/orders.php?payment_status=rejected&limit=50'),
                Api.get('admin/orders.php?payment_status=awaiting_proof&limit=50')
            ]);
            if (!pendingRes.success || !rejectedRes.success || !awaitingRes.success) {
                throw new Error('Gagal memuat pesanan');
            }

            const byUpdatedDesc = (a, b) => new Date(b.updated_at) - new Date(a.updated_at);
            const pending = [...(pendingRes.data || [])].sort(byUpdatedDesc);
            const rejected = [...(rejectedRes.data || [])].sort(byUpdatedDesc);
            const awaiting = [...(awaitingRes.data || [])].filter((o) => o.status !== "cancelled").sort(byUpdatedDesc);

            const renderRow = (o) => {
                const proof = o.payment_proof
                    ? `<button type="button" class="proof-thumb" data-proof="${escapeHtml(o.id)}"><img src="${apiUrl('payments/proof.php?order_id=' + encodeURIComponent(o.id))}" alt="Bukti ${escapeHtml(o.order_code)}"></button>`
                    : `<span class="muted">Tidak ada file</span>`;

                const actions =
                    o.payment_status === "pending_verification"
                        ? `<div class="d-flex gap-s flex-wrap">
                            <button type="button" class="btn btn--primary btn--sm" data-verify="${escapeHtml(o.payment_id)}">Verifikasi</button>
                            <button type="button" class="btn btn--outline btn--sm text-critical" data-reject="${escapeHtml(o.payment_id)}">Tolak</button>
                        </div>`
                        : `<a class="link" href="${baseUrl(`admin/orders.php?highlight=${encodeURIComponent(o.id)}`)}">Lihat pesanan</a>`;

                return `
                    <tr>
                        <td><strong>${escapeHtml(o.order_code)}</strong><br><small class="muted">${escapeHtml(o.recipient_name)}</small></td>
                        <td>${formatPrice(o.payment_amount || o.total)}</td>
                        <td>${proof}</td>
                        <td>${formatDateShort(o.payment_submitted_at)}</td>
                        <td>${statusBadge("payment", o.payment_status)}</td>
                        <td class="table-actions">${o.payment_rejection_note ? `<small class="text-critical">${escapeHtml(o.payment_rejection_note)}</small>` : actions}</td>
                    </tr>`;
            };

            root.innerHTML = `
                <section class="panel">
                    <div class="panel__head">
                        <h2 class="panel__title">Menunggu Verifikasi (${pending.length})</h2>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Pesanan</th><th>Nominal</th><th>Bukti</th><th>Dikirim</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>${pending.length ? pending.map(renderRow).join("") : adminTableEmpty(6, "Tidak ada pembayaran yang menunggu verifikasi.")}</tbody>
                        </table>
                    </div>
                </section>
                <section class="panel">
                    <h2 class="panel__title">Pembayaran Ditolak (${rejected.length})</h2>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Pesanan</th><th>Nominal</th><th>Bukti</th><th>Dikirim</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>${rejected.length ? rejected.map(renderRow).join("") : adminTableEmpty(6, "Tidak ada pembayaran ditolak.")}</tbody>
                        </table>
                    </div>
                </section>
                <section class="panel">
                    <h2 class="panel__title">Menunggu Bukti dari Pembeli (${awaiting.length})</h2>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Pesanan</th><th>Nominal</th><th>Bukti</th><th>Dikirim</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>${awaiting.length ? awaiting.map(renderRow).join("") : adminTableEmpty(6, "Semua pesanan aktif sudah memiliki bukti.")}</tbody>
                        </table>
                    </div>
                </section>`;
        } catch (e) {
            console.error('Payments render error:', e);
            root.innerHTML = emptyState("alert", "Gagal memuat data", e.message);
        }
    }

    // Event delegation for payment actions
    jQuery(document).on('click', '[data-proof]', function (e) {
        const orderId = this.dataset.proof;
        Api.get(`admin/orders.php?id=${encodeURIComponent(orderId)}`)
        .then(response => {
            if (response.success && response.data && response.data.order && (response.data.payments || [])[0]?.proof_file_path) {
                const pay = response.data.payments[0];
                const order = { ...response.data.order, payment_proof_name: pay.proof_file_name, payment_amount: pay.amount };
                openModal(`
                    <h2 class="modal__title">Bukti ${escapeHtml(order.order_code)}</h2>
                    <img class="proof-large" src="${apiUrl('payments/proof.php?order_id=' + encodeURIComponent(order.id))}" alt="Bukti pembayaran">
                    <p class="muted mt-s">${escapeHtml(order.payment_proof_name || "bukti.jpg")} · ${formatPrice(order.payment_amount)}</p>
                    <div class="modal__actions"><button class="btn btn--outline" data-close-modal>Tutup</button></div>`);
            }
        })
        .catch(err => {
            console.error(err);
            toast('Gagal memuat bukti pembayaran', 'error');
        });
    });

    jQuery(document).on('click', '[data-verify]', async function (e) {
        const paymentId = this.dataset.verify;

        if (!confirm('Verifikasi pembayaran simulasi ini?')) return;

        try {
            const response = await Api.put('admin/payments.php', {
                id: paymentId,
                status: 'verified'
            });

            if (!response.success) throw new Error(response.message);

            toast("Pembayaran terverifikasi. Pesanan masuk tahap pemrosesan.");
            render();
        } catch (err) {
            toast(err.message || 'Gagal memverifikasi pembayaran', 'error');
        }
    });

    jQuery(document).on('click', '[data-reject]', function (e) {
        const paymentId = this.dataset.reject;

        openModal(`
            <h2 class="modal__title">Tolak Pembayaran</h2>
            <form id="reject-payment-form">
                <div class="form-group">
                    <label for="reject-note">Alasan penolakan (terlihat pembeli)</label>
                    <textarea id="reject-note" class="form-control" rows="3" required placeholder="Contoh: Bukti tidak jelas, mohon unggah ulang."></textarea>
                </div>
                <div class="modal__actions">
                    <button type="button" class="btn btn--outline" data-close-modal>Batal</button>
                    <button type="submit" class="btn btn--primary">Tolak Pembayaran</button>
                </div>
            </form>`);

        jQuery('#reject-payment-form').on('submit', async function (ev) {
            ev.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && submitBtn.disabled) return;
            const note = $('#reject-note').value.trim();
            if (!note) return;

            if (submitBtn) submitBtn.disabled = true;
            try {
                const response = await Api.put('admin/payments.php', {
                    id: paymentId,
                    status: 'rejected',
                    rejection_note: note
                });

                if (!response.success) throw new Error(response.message);

                closeModal();
                toast("Pembayaran ditolak. Pembeli dapat mengunggah bukti baru.");
                render();
            } catch (err) {
                toast(err.message || 'Gagal menolak pembayaran', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    });

    await render();
}

/* ---------- Shipping rates ---------- */
function rateModal(rate) {
    const isNew = !rate;
    const r = rate || { id: "", area: "", service_name: "", fee: 0, is_active: true };
    const isRateActive = r.is_active !== false && Number(r.is_active) !== 0;
    return `
        <h2 class="modal__title">${isNew ? "Tambah Tarif Ongkir" : "Ubah Tarif Ongkir"}</h2>
        <form id="rate-form" data-rate-id="${escapeHtml(r.id)}">
            <div class="form-group">
                <label for="rf-area">Area</label>
                <input id="rf-area" class="form-control" value="${escapeHtml(r.area)}" required placeholder="Contoh: Jakarta">
            </div>
            <div class="form-group">
                <label for="rf-service">Kurir / layanan</label>
                <input id="rf-service" class="form-control" value="${escapeHtml(r.service_name)}" required placeholder="Contoh: JNE Reguler">
            </div>
            <div class="form-group">
                <label for="rf-fee">Tarif (Rp)</label>
                <input id="rf-fee" type="number" min="0" step="1" class="form-control" value="${r.fee}" required>
            </div>
            <div class="form-group">
                <label for="rf-active">Status</label>
                <select id="rf-active" class="form-control">
                    <option value="1" ${isRateActive ? "selected" : ""}>Aktif</option>
                    <option value="0" ${!isRateActive ? "selected" : ""}>Nonaktif</option>
                </select>
            </div>
            <div class="modal__actions">
                <button type="button" class="btn btn--outline" data-close-modal>Batal</button>
                <button type="submit" class="btn btn--primary">Simpan Tarif</button>
            </div>
        </form>`;
}

async function initAdminShipping() {
    const body = $('#admin-shipping-body');
    if (!body) return;
    if (!Auth.requireAdmin()) return;
    let currentPage = 1;

    async function render(page = currentPage) {
        currentPage = page;
        try {
            const response = await Api.get(`admin/shipping.php?page=${currentPage}&limit=50`);
            if (!response.success) throw new Error('Gagal memuat tarif');

            const rates = response.data || [];

            body.innerHTML = rates.length
                ? rates
                    .map(
                        (r) => `
                        <tr class="${r.is_active === false || Number(r.is_active) === 0 ? "row-muted" : ""}">
                            <td>${escapeHtml(r.area)}</td>
                            <td>${escapeHtml(r.service_name)}</td>
                            <td>${formatPrice(r.fee)}</td>
                            <td>${r.is_active === false || Number(r.is_active) === 0 ? '<span class="badge badge--critical">Nonaktif</span>' : '<span class="badge badge--success">Aktif</span>'}</td>
                            <td class="table-actions">
                                <button type="button" class="btn btn--outline btn--sm" data-edit-rate="${escapeHtml(r.id)}">Ubah</button>
                                <button type="button" class="btn btn--outline btn--sm text-critical" data-delete-rate="${escapeHtml(r.id)}">Hapus</button>
                            </td>
                        </tr>`
                    )
                    .join("")
                : adminTableEmpty(5, "Belum ada tarif pengiriman.");

            renderAdminPager(body, response.meta, (nextPage) => render(nextPage));
        } catch (e) {
            console.error('Shipping render error:', e);
            body.innerHTML = adminTableEmpty(5, 'Gagal memuat tarif');
        }
    }

    bind('#btn-add-rate', 'click', () => {
        openModal(rateModal(null));
        bind('#rate-form', 'submit', async function (e) {
            e.preventDefault();
            const submitBtn = $('#rate-form button[type="submit"]');
            if (submitBtn && submitBtn.disabled) return;
            const area = $('#rf-area').value.trim();
            const service_name = $('#rf-service').value.trim();
            const fee = Number($('#rf-fee').value) || 0;
            const is_active = $('#rf-active').value === "1";

            if (!area || !service_name || fee < 0) {
                toast("Area, layanan, dan tarif wajib diisi.", "error");
                return;
            }

            if (submitBtn) submitBtn.disabled = true;
            try {
                const response = await Api.post('admin/shipping.php', {
                    area,
                    service_name,
                    fee,
                    is_active
                });

                if (!response.success) throw new Error(response.message);

                closeModal();
                toast("Tarif ongkir ditambahkan.");
                render();
            } catch (err) {
                toast(err.message || 'Gagal menambah tarif', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    });

    bind(body, 'click', async (e) => {
        const editBtn = e.target.closest("[data-edit-rate]");
        if (editBtn) {
            const rateId = editBtn.dataset.editRate;
            try {
                const response = await Api.get(`admin/shipping.php?id=${encodeURIComponent(rateId)}`);
                if (response.success && response.data) {
                    openModal(rateModal(response.data));
                    bind('#rate-form', 'submit', async function (e) {
                        e.preventDefault();
                        const submitBtn = $('#rate-form button[type="submit"]');
                        if (submitBtn && submitBtn.disabled) return;
                        const area = $('#rf-area').value.trim();
                        const service_name = $('#rf-service').value.trim();
                        const fee = Number($('#rf-fee').value) || 0;
                        const is_active = $('#rf-active').value === "1";

                        if (!area || !service_name || fee < 0) {
                            toast("Area, layanan, dan tarif wajib diisi.", "error");
                            return;
                        }

                        if (submitBtn) submitBtn.disabled = true;
                        try {
                            const updateRes = await Api.put(`admin/shipping.php?id=${encodeURIComponent(rateId)}`, {
                                area,
                                service_name,
                                fee,
                                is_active
                            });

                            if (!updateRes.success) throw new Error(updateRes.message);

                            closeModal();
                            toast("Tarif ongkir diperbarui.");
                            render();
                        } catch (err) {
                            toast(err.message || 'Gagal memperbarui tarif', 'error');
                        } finally {
                            if (submitBtn) submitBtn.disabled = false;
                        }
                    });
                }
            } catch (err) {
                toast('Gagal memuat detail tarif', 'error');
            }
            return;
        }

        const deleteBtn = e.target.closest("[data-delete-rate]");
        if (deleteBtn) {
            const rateId = deleteBtn.dataset.deleteRate;
            if (!confirm('Hapus tarif ongkir ini? Tarif yang sudah dipakai order tidak bisa dihapus.')) return;

            try {
                const response = await Api.delete(`admin/shipping.php?id=${encodeURIComponent(rateId)}`);
                if (!response.success) throw new Error(response.message);

                toast("Tarif ongkir dihapus.");
                render();
            } catch (err) {
                toast(err.message || 'Gagal menghapus tarif', 'error');
            }
        }
    });

    await render();
}

/* ---------- Users ---------- */
function userModal(user) {
    const isNew = !user;
    const u = user || { id: "", name: "", email: "", role: "buyer", is_active: true };
    const isUserActive = u.is_active !== false && Number(u.is_active) !== 0;
    return `
        <h2 class="modal__title">${isNew ? "Tambah Pengguna" : "Ubah Pengguna"}</h2>
        <form id="user-form" data-user-id="${escapeHtml(u.id)}">
            <div class="form-group">
                <label for="uf-name">Nama Lengkap</label>
                <input id="uf-name" class="form-control" value="${escapeHtml(u.name)}" required>
            </div>
            <div class="form-group">
                <label for="uf-email">Email</label>
                <input id="uf-email" type="email" class="form-control" value="${escapeHtml(u.email)}" ${!isNew ? "readonly" : "required"}>
                ${!isNew ? '<p class="form-hint">Email tidak dapat diubah.</p>' : ''}
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="uf-role">Role</label>
                    <select id="uf-role" class="form-control">
                        <option value="buyer" ${u.role === "buyer" ? "selected" : ""}>Pembeli</option>
                        <option value="admin" ${u.role === "admin" ? "selected" : ""}>Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="uf-active">Status</label>
                    <select id="uf-active" class="form-control">
                        <option value="1" ${isUserActive ? "selected" : ""}>Aktif</option>
                        <option value="0" ${!isUserActive ? "selected" : ""}>Nonaktif</option>
                    </select>
                </div>
            </div>
            ${isNew ? `
            <div class="form-group">
                <label for="uf-password">Password</label>
                <input id="uf-password" type="password" class="form-control" required minlength="8" autocomplete="new-password">
            </div>` : ''}
            <div class="modal__actions">
                <button type="button" class="btn btn--outline" data-close-modal>Batal</button>
                <button type="submit" class="btn btn--primary">${isNew ? "Tambah Pengguna" : "Simpan Perubahan"}</button>
            </div>
        </form>`;
}

async function initAdminUsers() {
    const body = $('#admin-users-body');
    if (!body) return;
    if (!Auth.requireAdmin()) return;
    let currentPage = 1;

    async function render(page = currentPage) {
        currentPage = page;
        try {
            const response = await Api.get(`admin/users.php?page=${currentPage}&limit=50`);
            if (!response.success) throw new Error('Gagal memuat pengguna');

            const users = response.data || [];

            body.innerHTML = users.length
                ? users
                    .map(
                        (u) => `
                        <tr class="${u.is_active === false || Number(u.is_active) === 0 ? "row-muted" : ""}">
                            <td>${escapeHtml(u.name)}</td>
                            <td>${escapeHtml(u.email)}</td>
                            <td><span class="badge badge--${u.role === "admin" ? "primary" : "neutral"}">${u.role === "admin" ? "Admin" : "Pembeli"}</span></td>
                            <td>${u.is_active === false || Number(u.is_active) === 0 ? '<span class="badge badge--critical">Nonaktif</span>' : '<span class="badge badge--success">Aktif</span>'}</td>
                            <td>${formatDateShort(u.created_at)}</td>
                            <td class="table-actions">
                                <button type="button" class="btn btn--outline btn--sm" data-edit-user="${escapeHtml(u.id)}">Ubah</button>
                                ${u.id !== Auth.user?.id ? `<button type="button" class="btn btn--outline btn--sm text-critical" data-toggle-user="${escapeHtml(u.id)}">${u.is_active === false || Number(u.is_active) === 0 ? "Aktifkan" : "Nonaktifkan"}</button>` : '<span class="muted">(Anda)</span>'}
                            </td>
                        </tr>`
                    )
                    .join("")
                : adminTableEmpty(6, "Belum ada pengguna.");

            renderAdminPager(body, response.meta, (nextPage) => render(nextPage));
        } catch (e) {
            console.error('Users render error:', e);
            body.innerHTML = adminTableEmpty(6, 'Gagal memuat pengguna');
        }
    }

    bind('#btn-add-user', 'click', () => {
        openModal(userModal(null));
        bind('#user-form', 'submit', async function (e) {
            e.preventDefault();
            const submitBtn = $('#user-form button[type="submit"]');
            if (submitBtn && submitBtn.disabled) return;
            const name = $('#uf-name').value.trim();
            const email = $('#uf-email').value.trim();
            const password = $('#uf-password')?.value || '';
            const role = $('#uf-role').value;
            const is_active = $('#uf-active').value === "1";

            if (!name || !email || !password) {
                toast("Nama, email, dan password wajib diisi.", "error");
                return;
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                toast("Format email tidak valid.", "error");
                return;
            }
            if (password.length < 8) {
                toast("Password minimal 8 karakter.", "error");
                return;
            }

            if (submitBtn) submitBtn.disabled = true;
            try {
                const response = await Api.post('admin/users.php', {
                    name,
                    email,
                    password,
                    role,
                    is_active
                });

                if (!response.success) throw new Error(response.message);

                closeModal();
                toast("Pengguna ditambahkan.");
                render();
            } catch (err) {
                toast(err.message || 'Gagal menambah pengguna', 'error');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    });

    bind(body, 'click', async (e) => {
        const editBtn = e.target.closest("[data-edit-user]");
        if (editBtn) {
            const userId = editBtn.dataset.editUser;
            try {
                const response = await Api.get(`admin/users.php?id=${encodeURIComponent(userId)}`);
                if (response.success && response.data) {
                    const user = response.data;
                    openModal(userModal(user));
                    bind('#user-form', 'submit', async function (e) {
                        e.preventDefault();
                        const submitBtn = $('#user-form button[type="submit"]');
                        if (submitBtn && submitBtn.disabled) return;
                        const name = $('#uf-name').value.trim();
                        const email = $('#uf-email').value.trim();
                        const role = $('#uf-role').value;
                        const is_active = $('#uf-active').value === "1";

                        if (!name || !email) {
                            toast("Nama dan email wajib diisi.", "error");
                            return;
                        }

                        if (submitBtn) submitBtn.disabled = true;
                        try {
                            const updateRes = await Api.put(`admin/users.php?id=${encodeURIComponent(userId)}`, {
                                name,
                                email,
                                role,
                                is_active
                            });

                            if (!updateRes.success) throw new Error(updateRes.message);

                            closeModal();
                            toast("Pengguna diperbarui.");
                            render();
                        } catch (err) {
                            toast(err.message || 'Gagal memperbarui pengguna', 'error');
                        } finally {
                            if (submitBtn) submitBtn.disabled = false;
                        }
                    });
                }
            } catch (err) {
                toast('Gagal memuat detail pengguna', 'error');
            }
            return;
        }

        const toggleBtn = e.target.closest("[data-toggle-user]");
        if (toggleBtn) {
            const userId = toggleBtn.dataset.toggleUser;
            try {
                const detailRes = await Api.get(`admin/users.php?id=${encodeURIComponent(userId)}`);
                if (detailRes.success && detailRes.data) {
                    const user = detailRes.data;
                    const newActive = user.is_active === false || Number(user.is_active) === 0;
                    if (!confirm(`${newActive ? "Aktifkan" : "Nonaktifkan"} pengguna "${user.name}"?`)) return;

                    const updateRes = await Api.put(`admin/users.php?id=${encodeURIComponent(userId)}`, {
                        is_active: newActive
                    });
                    if (!updateRes.success) throw new Error(updateRes.message);

                    toast("Status pengguna diperbarui.");
                    render();
                }
            } catch (err) {
                toast(err.message || 'Gagal mengubah status', 'error');
            }
        }
    });

    await render();
}

/* ---------- Init ---------- */
jQuery(async () => {
    await Auth.load();

    // Check if we're on an admin page
    if ($('#admin-dashboard') || $('#admin-products-body') || $('#admin-orders-body') ||
        $('#admin-custom-requests') || $('#admin-payments') || $('#admin-shipping-body') || $('#admin-users-body')) {

        if (!Auth.requireAdmin()) return;

        initAdminDashboard();
        initAdminProducts();
        initAdminOrders();
        initAdminCustomRequests();
        initAdminPayments();
        initAdminShipping();
        initAdminUsers();
        initResponsiveTableLabels();
    }
});