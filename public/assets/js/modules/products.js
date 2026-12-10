/* ===============================
   MANAJEMEN STOK - ANGGOTA 2
================================ */

// Mengambil seluruh data barang dari API
async function fetchProducts() {
    const response = await api('products');

    if (!response || response.success === false) {
        throw new Error(response?.message || 'Gagal mengambil data barang.');
    }

    state.products = Array.isArray(response.data) ? response.data : [];

    return state.products;
}

// Menampilkan halaman manajemen stok
async function renderProducts() {
    const pageContent = $('#pageContent');

    // Loading state
    pageContent.innerHTML = `
        ${pageHeader('Manajemen Stok', 'Mengelola data dan ketersediaan barang.')}
        <section class="panel">
            <div class="page-loading">
                <span>Memuat data barang...</span>
            </div>
        </section>
    `;

    try {
        const products = await fetchProducts();
        const owner = state.user.role === 'pemilik';

        pageContent.innerHTML = `
            ${pageHeader(
                'Manajemen Stok',
                'Mengelola data barang, harga, dan ketersediaan stok.',
                owner
                    ? '<button class="btn btn-primary" data-action="add-product">+ Tambah Barang</button>'
                    : ''
            )}

            <section class="panel">


<div class="stock-toolbar">

    <div class="stock-search">
        <input
            type="search"
            class="search-box"
            id="productSearch"
            placeholder="Cari nama, kode, atau kategori barang..."
            autocomplete="off"
        >
    </div>

    <div class="stock-summary" style="
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 8px;
    ">
        <span class="filter-chip active">Semua Barang</span>

        <span
            class="muted"
            id="productCount"
            style="font-size: 11px;"
        >
            ${products.length} barang aktif
        </span>
    </div>

</div>

                <div class="stock-list" id="productRows">
                    ${productRows(products, owner)}
                </div>

            </section>
        `;

    } catch (error) {
        console.error('Gagal memuat data barang:', error);

        pageContent.innerHTML = `
            ${pageHeader(
                'Manajemen Stok',
                'Mengelola data barang dan ketersediaan stok.'
            )}

            <section class="panel">
                <div class="page-error">
                    <h2>Data barang gagal dimuat</h2>
                    <p>${escapeHtml(error.message || 'Terjadi kesalahan saat mengambil data.')}</p>

                    <button
                        type="button"
                        class="btn btn-primary"
                        data-action="retry-products"
                    >
                        Coba Lagi
                    </button>
                </div>
            </section>
        `;
    }
}

// Menjalankan pencarian barang berdasarkan input
function filterProductList() {
    const searchInput = $('#productSearch');
    const productRowsElement = $('#productRows');

    if (!searchInput || !productRowsElement) return;

    const keyword = searchInput.value.trim().toLowerCase();
    const owner = state.user.role === 'pemilik';

    const filteredProducts = state.products.filter(product => {
        const searchableText = [
            product.kode_barang,
            product.nama_barang,
            product.kategori
        ].join(' ').toLowerCase();

        return searchableText.includes(keyword);
    });

    productRowsElement.innerHTML = filteredProducts.length
        ? productRows(filteredProducts, owner)
        : '<div class="empty-state">Barang yang dicari tidak ditemukan.</div>';

    const count = $('#productCount');

    if (count) {
        count.textContent = `${filteredProducts.length} barang ditemukan`;
    }
}
function productRows(products, owner) {
  if(!products.length)return '<div class="empty-state">Data barang belum tersedia.</div>';
  return products.map(p=>`<article class="stock-list-item"><div class="stock-thumb">${productImage(p)}</div><div class="stock-info"><button type="button" class="stock-name-button" data-action="view-product" data-id="${p.id_barang}">${escapeHtml(p.nama_barang)}</button><small>${escapeHtml(p.kode_barang)} · ${escapeHtml(p.kategori)} · ${escapeHtml(p.lokasi_penyimpanan||'Lokasi belum diatur')}</small><div class="stock-meta">
  ${statusBadge(
    Number(p.stok) <= 0
        ? 'Habis'
        : Number(p.stok) <= Number(p.stok_minimum)
            ? 'Menipis'
            : 'Aman'
)}
<small>${money(p.harga_satuan)} / ${escapeHtml(p.satuan)}</small></div></div><div class="stock-side"><strong class="stock-qty">${p.stok} ${escapeHtml(p.satuan)}</strong><small class="stock-price">${money(p.harga_satuan)}</small>${owner?`<div class="stock-actions"><button class="btn btn-light btn-sm" data-action="edit-product" data-id="${p.id_barang}">Edit</button><button class="btn btn-danger btn-sm" data-action="disable-product" data-id="${p.id_barang}">Nonaktif</button></div>`:''}</div></article>`).join('');
}
function openProductDetail(p) {
  const owner = state.user.role === 'pemilik';
  openModal('Detail Barang', `<div class="product-detail"><div class="product-detail-image">${productImage(p)}</div><h3>${escapeHtml(p.nama_barang)}</h3><div class="product-detail-grid"><div><small>Harga Beli</small><b>${money(p.harga_beli)}</b></div><div><small>Harga Jual</small><b>${money(p.harga_satuan)}</b></div><div><small>Stok Tersedia</small><b>${p.stok} ${escapeHtml(p.satuan)}</b></div><div><small>Stok Minimum</small><b>${p.stok_minimum} ${escapeHtml(p.satuan)}</b></div><div><small>Kategori</small><b>${escapeHtml(p.kategori)}</b></div><div><small>Kode Barang</small><b>${escapeHtml(p.kode_barang)}</b></div><div><small>Letak Rak</small><b>${escapeHtml(p.lokasi_penyimpanan || '-')}</b></div><div><small>Status Stok</small><b>${Number(p.stok)<=Number(p.stok_minimum)?'Menipis':'Aman'}</b></div></div><div class="product-detail-note"><small>Keterangan</small><p>${escapeHtml(p.keterangan || 'Tidak ada keterangan.')}</p></div><div class="form-actions"><button class="btn btn-outline" type="button" data-close-modal>Tutup</button>${owner?`<button class="btn btn-primary" type="button" data-action="edit-product" data-id="${p.id_barang}">Edit Barang</button>`:''}</div></div>`);
}

function openProductForm(product = null) {
    const p = product || {};
    const editing = Boolean(product);

    openModal(
        editing ? 'Ubah Data Barang' : 'Tambah Barang',
        `
        <form id="productForm" method="post" data-id="${p.id_barang || ''}" novalidate>

            <div class="form-grid">

                ${formField('Kode Barang', 'kode_barang', p.kode_barang || '')}

                ${formField('Nama Barang', 'nama_barang', p.nama_barang || '')}

                ${formField('Kategori', 'kategori', p.kategori || '')}

                ${formField('Satuan', 'satuan', p.satuan || 'QTY')}

${formField(
    'Harga Beli',
    'harga_beli',
    formatRupiahInput(editing ? p.harga_beli : 0),
    'text',
    true,
    'inputmode="numeric" data-money'
)}

${formField(
    'Harga Jual',
    'harga_satuan',
    formatRupiahInput(editing ? p.harga_satuan : 0),
    'text',
    true,
    'inputmode="numeric" data-money'
)}

${formField(
    'Stok',
    'stok',
    editing ? p.stok : '',
    'number',
    true,
    'min="0" step="1"'
)}

${formField(
    'Stok Minimum',
    'stok_minimum',
    editing ? p.stok_minimum : '',
    'number',
    true,
    'min="0" step="1"'
)}

                ${formField(
                    'Lokasi Penyimpanan',
                    'lokasi_penyimpanan',
                    p.lokasi_penyimpanan || '',
                    'text',
                    false
                )}

                <div class="field full">
                    <label for="productDescription">Keterangan</label>

                    <textarea
                        id="productDescription"
                        name="keterangan"
                        placeholder="Masukkan keterangan barang (opsional)"
                    >${escapeHtml(p.keterangan || '')}</textarea>
                </div>

            </div>

            <p class="help-text">
                Pastikan seluruh kolom wajib telah diisi.
                Harga tidak boleh negatif dan stok harus berupa
                bilangan bulat.
            </p>

            <div
                id="productFormMessage"
                class="form-message"
                role="alert"
                aria-live="polite"
                style="display: none;"
            ></div>

            <div class="form-actions">

                <button
                    type="button"
                    class="btn btn-outline"
                    data-close-modal
                >
                    Batal
                </button>

                <button
                    class="btn btn-primary"
                    type="submit"
                    id="saveProductButton"
                >
                    Simpan Barang
                </button>

            </div>

        </form>
        `
    );
}
