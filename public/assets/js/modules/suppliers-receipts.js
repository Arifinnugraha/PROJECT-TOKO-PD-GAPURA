async function renderSuppliers() {
  const r=await api('suppliers');state.suppliers=r.data;const owner=state.user.role==='pemilik';
  $('#pageContent').innerHTML=`${pageHeader('Data Supplier','Informasi pemasok yang menjadi referensi penerimaan barang.',owner?'<button class="btn btn-primary" data-action="add-supplier">+ Tambah Supplier</button>':'')}
  <section class="panel"><div class="table-scroll"><table><thead><tr><th>Nama Supplier</th><th>Alamat</th><th>Kontak</th>${owner?'<th>Aksi</th>':''}</tr></thead><tbody>${r.data.length?r.data.map(s=>`<tr><td><b>${escapeHtml(s.nama_supplier)}</b></td><td>${escapeHtml(s.alamat||'-')}</td><td>${escapeHtml(s.kontak||'-')}</td>${owner?`<td><div class="table-actions"><button class="btn btn-light btn-sm" data-action="edit-supplier" data-id="${s.id_supplier}">Edit</button><button class="btn btn-danger btn-sm" data-action="disable-supplier" data-id="${s.id_supplier}">Nonaktif</button></div></td>`:''}</tr>`).join(''):emptyRow(owner?4:3)}</tbody></table></div></section>`;
}
function openSupplierForm(supplier = null) {
  const s = supplier || {};

  openModal(
    supplier ? 'Ubah Supplier' : 'Tambah Supplier',
    `
    <form id="supplierForm" method="post" data-id="${s.id_supplier || ''}" novalidate>
      <div class="form-grid">

        <div class="field full">
          <label>Nama Supplier *</label>
          <input
            type="text"
            name="nama_supplier"
            value="${escapeHtml(s.nama_supplier || '')}"
            placeholder="Masukkan nama supplier"
            maxlength="100"
            required
          >
        </div>

        <div class="field">
          <label>Nomor Telepon / Kontak</label>
          <input
            type="text"
            name="kontak"
            value="${escapeHtml(s.kontak || '')}"
            placeholder="08xxxxxxxxxx atau email"
            maxlength="100"
          >
        </div>

        <div class="field full">
          <label>Alamat</label>
          <textarea
            name="alamat"
            maxlength="500"
            placeholder="Masukkan alamat supplier"
          >${escapeHtml(s.alamat || '')}</textarea>
        </div>

      </div>

      <div
        id="supplierFormMessage"
        class="form-error"
        role="alert"
        style="display:none"
      ></div>

      <div class="form-actions">
        <button
          class="btn btn-outline"
          type="button"
          data-close-modal
        >
          Batal
        </button>

        <button
          class="btn btn-primary"
          type="submit"
          id="saveSupplierButton"
        >
          Simpan Supplier
        </button>
      </div>
    </form>
    `
  );
}

function receiptItemRow(options) {
    return `
        <div class="item-row">
            <div class="field">
                <label>Barang *</label>
                <select class="receipt-product" required>
                    <option value="">Pilih barang</option>
                    ${options}
                </select>
            </div>

            <div class="field">
                <label>Jumlah *</label>
<input type="number" class="receipt-qty" min="1" value="" placeholder="0" required>
            </div>

            <div class="field">
                <label>Harga Beli *</label>
                <input
                    class="receipt-cost"
                    type="text"
                    inputmode="numeric"
                    value="Rp 0"
                    data-money
                    required
                >
            </div>

            <button
                type="button"
                class="btn btn-danger btn-sm remove-row"
                title="Hapus baris"
            >×</button>
        </div>
    `;
}

async function renderReceipts() {
  const page = $('#pageContent');

  // Loading state
  page.innerHTML = `
    ${pageHeader(
      'Penerimaan Barang',
      'Catat barang masuk dari supplier.'
    )}
    <section class="panel">
      <div class="loading-state" style="padding:30px;text-align:center;">
        Memuat data penerimaan barang...
      </div>
    </section>
  `;

  try {
    // Mengambil data barang, supplier, dan riwayat penerimaan
    const [products, suppliers, receipts] = await Promise.all([
      fetchProducts(),
      api('suppliers'),
      api('receipts')
    ]);

    if (!products || !suppliers.success || !receipts.success) {
      throw new Error('Data penerimaan tidak berhasil dimuat.');
    }

    state.suppliers = suppliers.data;
    state.receipts = receipts.data;

    const options = products.map(p => `
      <option value="${p.id_barang}">
        ${escapeHtml(p.nama_barang)} — stok ${p.stok}
      </option>
    `).join('');

    page.innerHTML = `
      ${pageHeader(
        'Penerimaan Barang',
        'Catat barang masuk dari supplier.'
      )}

      <div class="notice">
        Alur: pilih supplier → pilih barang dan jumlah →
        sistem memvalidasi input → data penerimaan disimpan →
        stok bertambah otomatis.
      </div>

      <section class="panel">
        <form id="receiptForm" novalidate>
          <div class="form-grid">

            <div class="field">
              <label>Supplier *</label>
              <select name="id_supplier" required>
                <option value="">Pilih supplier</option>
                ${suppliers.data.map(s => `
                  <option value="${s.id_supplier}">
                    ${escapeHtml(s.nama_supplier)}
                  </option>
                `).join('')}
              </select>
            </div>

            <div class="field">
              <label>Tanggal Penerimaan *</label>
              <input
                type="date"
                name="tanggal_masuk"
                value="${new Date().toISOString().slice(0, 10)}"
                required
              >
            </div>

          </div>

          <div class="panel-head" style="margin-top:18px">
            <h3>Detail Barang Masuk</h3>
            <button
              type="button"
              class="btn btn-light btn-sm"
              data-action="add-receipt-row"
            >
              + Tambah Baris
            </button>
          </div>

          <div id="receiptItems">
            ${receiptItemRow(options)}
          </div>

          <div
            id="receiptFormMessage"
            class="form-error"
            role="alert"
            style="display:none"
          ></div>

          <div class="form-actions">
            <button
              type="submit"
              class="btn btn-primary"
              id="saveReceiptButton"
            >
              Simpan Penerimaan Barang
            </button>
          </div>
        </form>
      </section>

      <section class="panel" style="margin-top:16px">
        <div class="panel-head">
          <h3>Riwayat Penerimaan</h3>
          <small>100 data terakhir</small>
        </div>

        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>ID Penerimaan</th>
                <th>Tanggal</th>
                <th>Supplier</th>
                <th>Petugas</th>
                <th>Jumlah Item</th>
                <th>Total Harga Beli</th>
                <th>Aksi</th>
              </tr>
            </thead>

            <tbody>
              ${
                receipts.data.length
                  ? receipts.data.map(x => `
                    <tr>
                      <td>#${x.id_barang_masuk}</td>
                      <td>${escapeHtml(x.tanggal_masuk)}</td>
                      <td>${escapeHtml(x.nama_supplier)}</td>
                      <td>${escapeHtml(x.petugas)}</td>
                      <td>${x.jumlah_item}</td>
                      <td>${money(x.total)}</td>
                      <td>
                        <button
                          class="btn btn-light btn-sm"
                          data-action="view-receipt"
                          data-id="${x.id_barang_masuk}"
                        >
                          Detail
                        </button>
                      </td>
                    </tr>
                  `).join('')
                  : emptyRow(7)
              }
            </tbody>
          </table>
        </div>
      </section>
    `;

  } catch (error) {
    console.error('Gagal memuat penerimaan:', error);

    // Error state
    page.innerHTML = `
      ${pageHeader(
        'Penerimaan Barang',
        'Catat barang masuk dari supplier.'
      )}

      <section class="panel">
        <div style="padding:30px;text-align:center;">
          <h3 style="color:#dc2626;">
            Gagal Memuat Data Penerimaan
          </h3>

          <p class="muted">
            Terjadi kesalahan saat mengambil data.
            Periksa koneksi dan coba kembali.
          </p>

          <button
            type="button"
            class="btn btn-primary"
            data-action="retry-receipts"
          >
            Coba Lagi
          </button>
        </div>
      </section>
    `;
  }
}

async function openReceiptDetail(id) {
  try {
    const result = await api(`receipts&id=${id}`);

    if (!result.success) {
      throw new Error(result.message || 'Gagal mengambil detail penerimaan.');
    }

    const receipt = result.data.receipt;
    const items = result.data.items;

    openModal(
      `Detail Penerimaan #${receipt.id_barang_masuk}`,
      `
        <div class="notice">
          <b>Supplier:</b> ${escapeHtml(receipt.nama_supplier)}<br>
          <b>Tanggal:</b> ${escapeHtml(receipt.tanggal_masuk)}<br>
          <b>Petugas:</b> ${escapeHtml(receipt.petugas)}
        </div>

        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Harga Beli</th>
                <th>Subtotal</th>
              </tr>
            </thead>
            <tbody>
              ${
                items.length
                  ? items.map(item => `
                    <tr>
                      <td>${escapeHtml(item.nama_barang)}</td>
                      <td>${item.jumlah}</td>
                      <td>${money(item.harga_beli)}</td>
                      <td>${money(item.subtotal)}</td>
                    </tr>
                  `).join('')
                  : emptyRow(4)
              }
            </tbody>
          </table>
        </div>

        <div class="form-actions">
          <button
            class="btn btn-outline"
            type="button"
            data-close-modal
          >
            Tutup
          </button>
        </div>
      `
    );

  } catch (error) {
    notify(error.message || 'Gagal membuka detail penerimaan.', 'error');
  }
}

async function openReceiptDetail(id) {
  try {
    const result = await api(`receipts&id=${id}`);

    if (!result.success) {
      throw new Error(result.message || 'Gagal mengambil detail penerimaan.');
    }

    const receipt = result.data.receipt;
    const items = result.data.items;

    openModal(
      `Detail Penerimaan #${receipt.id_barang_masuk}`,
      `
        <div class="notice">
          <b>Supplier:</b> ${escapeHtml(receipt.nama_supplier)}<br>
          <b>Tanggal:</b> ${escapeHtml(receipt.tanggal_masuk)}<br>
          <b>Petugas:</b> ${escapeHtml(receipt.petugas)}
        </div>

        <div class="table-scroll">
          <table>
            <thead>
              <tr>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Harga Beli</th>
                <th>Subtotal</th>
              </tr>
            </thead>
            <tbody>
              ${
                items.length
                  ? items.map(item => `
                    <tr>
                      <td>${escapeHtml(item.nama_barang)}</td>
                      <td>${item.jumlah}</td>
                      <td>${money(item.harga_beli)}</td>
                      <td>${money(item.subtotal)}</td>
                    </tr>
                  `).join('')
                  : emptyRow(4)
              }
            </tbody>
          </table>
        </div>

        <div class="form-actions">
          <button
            class="btn btn-outline"
            type="button"
            data-close-modal
          >
            Tutup
          </button>
        </div>
      `
    );

  } catch (error) {
    notify(error.message || 'Gagal membuka detail penerimaan.', 'error');
  }
}
