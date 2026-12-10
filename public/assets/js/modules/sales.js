async function renderSales() {
  const [products,sales]=await Promise.all([fetchProducts(),api('sales')]);state.sales=sales.data;
  $('#pageContent').innerHTML=`${pageHeader('Transaksi Penjualan','Pilih barang, atur jumlah, dan selesaikan pembayaran pelanggan.')}
    <div class="sales-layout"><section class="panel"><div class="panel-head"><h3>Daftar Barang</h3><small>${products.length} barang tersedia</small></div><input class="search-box" id="saleSearch" placeholder="Cari nama atau kode barang..." style="width:100%;margin-bottom:13px"><div class="sale-product-list" id="saleProducts">${saleProductCards(products)}</div></section>
    <section class="panel cart-panel"><div class="panel-head"><h3>Keranjang Transaksi</h3><button type="button" class="btn btn-light btn-sm" data-action="clear-cart">Kosongkan</button></div><div id="cartView">${cartMarkup()}</div><form id="saleForm"><div class="form-grid"><div class="field"><label>Metode Pembayaran *</label><select name="metode_pembayaran" required><option value="Tunai">Tunai</option><option value="Transfer">Transfer</option><option value="QRIS">QRIS</option><option value="Belum Dibayar">Belum Dibayar</option></select></div><div class="field"><label>Jumlah Dibayar</label>
    <input
    type="text"
    id="amountPaid"
    name="jumlah_bayar"
    data-money
    value="Rp 0"
    autocomplete="off"
    required
>
    </div></div><p class="help-text">Pembayaran lunas harus sama dengan total. Untuk transaksi yang belum dibayar, pilih “Belum Dibayar” dan isi Rp0.</p><button type="submit" class="btn btn-primary btn-full" style="margin-top:12px" id="saveSaleBtn" ${state.cart.length?'':'disabled'}>Bayar / Simpan Transaksi</button></form></section></div>
    <section class="panel sale-history"><div class="panel-head"><h3>Riwayat Penjualan</h3><small>100 transaksi terakhir</small></div><div class="table-scroll"><table><thead><tr><th>No. Transaksi</th><th>Tanggal</th><th>Kasir</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>${sales.data.length?sales.data.map(s=>`<tr><td>#${s.id_transaksi}</td><td>${dateTime(s.tanggal_transaksi)}</td><td>${escapeHtml(s.kasir)}</td><td>${money(s.total)}</td><td>${escapeHtml(s.metode_pembayaran)}</td><td>${statusBadge(s.status_transaksi)}</td><td><div class="table-actions"><button class="btn btn-outline btn-sm" data-action="view-sale" data-id="${s.id_transaksi}">Nota</button>${s.status_transaksi==='Belum Lunas'?`<button class="btn btn-light btn-sm" data-action="pay-sale" data-id="${s.id_transaksi}" data-total="${s.total}">Catat Pembayaran</button>`:''}</div></td></tr>`).join(''):emptyRow(7)}</tbody></table></div></section>`;
}
function saleProductCards(products) { if(!products.length)return '<div class="empty-state">Belum ada barang aktif.</div>';return products.map(p=>`<article class="sale-product-card" data-search="${escapeHtml((p.kode_barang+' '+p.nama_barang+' '+p.kategori).toLowerCase())}"><div class="sale-product-thumb">${productImage(p)}</div><div><h3>${escapeHtml(p.nama_barang)}</h3><p>${escapeHtml(p.kode_barang)} · Stok ${p.stok} ${escapeHtml(p.satuan)}</p><strong>${money(p.harga_satuan)}</strong></div><button type="button" class="sale-add" aria-label="Tambah ${escapeHtml(p.nama_barang)}" data-action="add-cart" data-id="${p.id_barang}" ${Number(p.stok)<=0?'disabled':''}>+</button></article>`).join(''); }
function cartMarkup() {
  if(!state.cart.length)return '<div class="empty-state">Keranjang masih kosong. Tambahkan barang dari daftar di sebelah kiri.</div>';
  const rows=state.cart.map(i=>{const p=state.products.find(x=>Number(x.id_barang)===Number(i.id_barang));return `<tr><td>${escapeHtml(p?.nama_barang||'Barang')}</td><td><input type="number" min="1" max="${p?.stok||1}" step="1" value="${i.jumlah}" style="width:62px;padding:6px;border:1px solid var(--line);border-radius:7px" data-cart-qty="${i.id_barang}"></td><td>${money((p?.harga_satuan||0)*i.jumlah)}</td><td><button class="btn btn-danger btn-sm" data-action="remove-cart" data-id="${i.id_barang}">×</button></td></tr>`;}).join('');
  return `<div class="table-scroll"><table><thead><tr><th>Barang</th><th>Qty</th><th>Subtotal</th><th></th></tr></thead><tbody>${rows}</tbody></table></div><div class="total-box"><span>Total Transaksi</span><strong>${money(cartTotal())}</strong></div>`;
}
function cartTotal() { return state.cart.reduce((sum,i)=>{const p=state.products.find(x=>Number(x.id_barang)===Number(i.id_barang));return sum+(Number(p?.harga_satuan||0)*Number(i.jumlah));},0); }
function updateCartView() {
    $('#cartView').innerHTML = cartMarkup();
    $('#saveSaleBtn').disabled = !state.cart.length;

    const method = $('#saleForm select[name="metode_pembayaran"]');
    const amount = $('#amountPaid');

    if (method && amount && method.value !== 'Belum Dibayar') {
        amount.value = formatRupiahInput(cartTotal());
    }
}