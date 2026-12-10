async function handlePageClick(event) {
  const go=event.target.closest('[data-go]');if(go)return navigate(go.dataset.go);
  const removeRow=event.target.closest('.remove-row');if(removeRow){const rows=$('#receiptItems')?.querySelectorAll('.item-row')||[];if(rows.length>1)removeRow.closest('.item-row').remove();else notify('Minimal satu baris barang harus tersedia.','error');return;}
  const button=event.target.closest('[data-action]');if(!button)return;
  const action=button.dataset.action,id=Number(button.dataset.id||0);
  try {
        if (action === 'view-receipt') {
        await openReceiptDetail(id);
        return;
    }
        if (action === 'search-products') {
        filterProductList();
        return;
    }

    if (action === 'retry-products') {
        await renderProducts();
        return;
    }
    if (action === 'retry-receipts') {
    await renderReceipts();
    return;
    }
    if(action==='add-product')openProductForm();
    if(action==='view-product'){const p=state.products.find(x=>Number(x.id_barang)===id);if(p)openProductDetail(p);}
    if(action==='edit-product'){const p=state.products.find(x=>Number(x.id_barang)===id);if(p)openProductForm(p);}
    if(action==='disable-product'&&confirm('Nonaktifkan barang ini? Data historis transaksi tetap disimpan.')){await runRequest(()=>api(`products&id=${id}`,{method:'DELETE',data:{}}),{success:true});await renderProducts();}
    if(action==='add-supplier')openSupplierForm();
    if(action==='edit-supplier'){const s=state.suppliers.find(x=>Number(x.id_supplier)===id);if(s)openSupplierForm(s);}
    if(action==='disable-supplier'&&confirm('Nonaktifkan supplier ini? Riwayat penerimaan tetap tersimpan.')){await runRequest(()=>api(`suppliers&id=${id}`,{method:'DELETE',data:{}}),{success:true});await renderSuppliers();}
    if(action==='add-receipt-row'){const products=state.products;$('#receiptItems').insertAdjacentHTML('beforeend',receiptItemRow(products.map(p=>`<option value="${p.id_barang}">${escapeHtml(p.nama_barang)} — stok ${p.stok}</option>`).join('')));}
    if(action==='clear-cart'){state.cart=[];updateCartView();}
    if(action==='add-cart'){const p=state.products.find(x=>Number(x.id_barang)===id);if(!p)return;if(Number(p.stok)<1)return notify('Stok barang kosong.','error');const current=state.cart.find(x=>Number(x.id_barang)===id);if(current){if(current.jumlah>=Number(p.stok))return notify('Jumlah melebihi stok tersedia.','error');current.jumlah++;}else state.cart.push({id_barang:id,jumlah:1});updateCartView();}
    if(action==='remove-cart'){state.cart=state.cart.filter(x=>Number(x.id_barang)!==id);updateCartView();}
    if(action==='view-sale'){const detail=await api(`sales&id=${id}`);const d=detail.data;openModal(`Nota Transaksi #${id}`,`<div class="receipt-print"><div style="text-align:center;border-bottom:1px dashed #b7c5bb;padding-bottom:12px;margin-bottom:12px"><h2 style="font-size:19px">PD GAPURA</h2><p class="muted" style="font-size:10px;margin:5px 0">TOKO BANGUNAN · NOTA PENJUALAN</p></div><div style="font-size:11px;line-height:1.8"><div>No. Transaksi: <b>#${d.sale.id_transaksi}</b></div><div>Tanggal: ${dateTime(d.sale.tanggal_transaksi)}</div><div>Kasir: ${escapeHtml(d.sale.kasir)}</div></div><div class="table-scroll" style="margin:12px 0"><table><thead><tr><th>Barang</th><th>Qty</th><th>Subtotal</th></tr></thead><tbody>${d.items.map(i=>`<tr><td>${escapeHtml(i.nama_barang)}</td><td>${i.jumlah}</td><td>${money(i.subtotal)}</td></tr>`).join('')}</tbody></table></div><div class="total-box"><span>Total</span><strong>${money(d.sale.total)}</strong></div><p style="font-size:11px">Status: ${statusBadge(d.sale.status_transaksi)}</p><p style="font-size:10px;color:#849087;text-align:center;margin-top:16px">Terima kasih telah berbelanja di PD GAPURA.</p></div><div class="form-actions receipt-actions"><button class="btn btn-outline" type="button" data-close-modal>Tutup</button><button class="btn btn-primary" type="button" data-action="print-receipt">Cetak Nota</button></div>`);}
    if(action==='print-receipt'){document.body.classList.add('printing');window.print();window.setTimeout(()=>document.body.classList.remove('printing'),800);}
    if(action==='pay-sale'){const total=Number(button.dataset.total);openModal(`Pembayaran Transaksi #${id}`,`<form id="paymentForm" data-id="${id}"><div class="notice">Total transaksi yang harus dibayar: <b>${money(total)}</b>. Pembayaran dicatat jika jumlah yang diterima sama dengan total.</div><div class="form-grid"><div class="field"><label>
    Jumlah Bayar *</label><input
    type="text"
    id="amountPaid"
    name="jumlah_bayar"
    data-money
    value="Rp 0"
    autocomplete="off"
    required
>
    </div><div class="field"><label>Metode Pembayaran *</label><select name="metode_pembayaran" required><option>Tunai</option><option>Transfer</option><option>QRIS</option></select></div></div><div class="form-actions"><button class="btn btn-outline" type="button" data-close-modal>Batal</button><button class="btn btn-primary" type="submit">Simpan Pembayaran</button></div></form>`);}
    if(action==='decide-request'){await runRequest(()=>api(`access-requests&id=${id}`,{method:'PATCH',data:{status:button.dataset.status}}),{success:true});await renderRequests();}
    if (action === 'view-report-sale') {
    openReportSaleDetail(id);
}

if (action === 'view-report-receipt') {
    openReportReceiptDetail(id);
}

if (action === 'print-report') {
    printReport();
}
  } catch { /* notifikasi sudah ditampilkan oleh runRequest */ }
}
async function handlePageSubmit(event) {
  const form=event.target;
  try {


    if (form.id === 'productForm') {
        // Mencegah browser melakukan refresh halaman
        event.preventDefault();

        const formData = new FormData(form);
        const data = Object.fromEntries(formData.entries());

        // ID diambil dari atribut data-id pada form
        const id = form.dataset.id;
        const isEdit = Boolean(id);

        const message = document.getElementById('productFormMessage');
        const saveButton = document.getElementById('saveProductButton');

        const showError = (text, fieldName = null) => {
  message.textContent = text;

  message.style.cssText = `
    display: block !important;
    color: #dc2626 !important;
    background: #fef2f2 !important;
    padding: 12px !important;
    border-radius: 8px !important;
    margin-top: 12px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
  `;

  if (fieldName) {
    const field = form.elements.namedItem(fieldName);

    if (field) {
      field.setAttribute('aria-invalid', 'true');
      field.focus();
    }
  }
};

        if (message) {
            message.textContent = '';
            message.style.display = 'none';
        }

        form.querySelectorAll('[aria-invalid="true"]').forEach(field => {
            field.removeAttribute('aria-invalid');
        });

        // Validasi kolom wajib
        const requiredFields = [
            ['kode_barang', 'Kode barang'],
            ['nama_barang', 'Nama barang'],
            ['kategori', 'Kategori'],
            ['satuan', 'Satuan']
        ];

        for (const [fieldName, label] of requiredFields) {
            if (!String(data[fieldName] ?? '').trim()) {
                showError(`${label} wajib diisi.`, fieldName);
                return;
            }
        }


// Validasi harga dalam format Rupiah
const numberFields = [
    ['harga_beli', 'Harga beli'],
    ['harga_satuan', 'Harga jual']
];

for (const [fieldName, label] of numberFields) {
    const value = String(data[fieldName] ?? '').trim();
    const number = parseRupiahInput(value);

    if (
        value === '' ||
        !Number.isSafeInteger(number) ||
        number < 0
    ) {
        showError(
            `${label} harus berupa angka dan tidak boleh negatif.`,
            fieldName
        );
        return;
    }

    // Simpan sebagai angka murni untuk API
    data[fieldName] = number;
}

        // Validasi stok harus bilangan bulat
        const integerFields = [
            ['stok', 'Stok'],
            ['stok_minimum', 'Stok minimum']
        ];

        for (const [fieldName, label] of integerFields) {
            const value = String(data[fieldName] ?? '').trim();
            const number = Number(value);

            if (value === '' || !Number.isInteger(number) || number < 0) {
                showError(
                    `${label} harus berupa bilangan bulat dan tidak boleh negatif.`,
                    fieldName
                );
                return;
            }

            data[fieldName] = number;
        }

        const originalButtonText = saveButton
            ? saveButton.textContent
            : 'Simpan Barang';

        try {
            if (saveButton) {
                saveButton.disabled = true;
                saveButton.textContent = 'Menyimpan...';
                saveButton.setAttribute('aria-busy', 'true');
            }

            // Kirim data ke API
            await runRequest(
                () => api(
                    isEdit ? `products&id=${id}` : 'products',
                    {
                        method: isEdit ? 'PUT' : 'POST',
                        data: data
                    }
                ),
                { success: true }
            );

            closeModal();
            await renderProducts();

        } catch (error) {
            showError(
                error.message || 'Terjadi kesalahan saat menyimpan barang.'
            );

        } finally {
            if (saveButton) {
                saveButton.disabled = false;
                saveButton.textContent = originalButtonText;
                saveButton.removeAttribute('aria-busy');
            }
        }

        return;
    }

       if (form.id === 'supplierForm') {
  event.preventDefault();

  const fd = new FormData(form);
  const data = Object.fromEntries(fd.entries());

  const id = form.dataset.id;
  const isEdit = Boolean(id);

  let message = form.querySelector('#supplierFormMessage');

if (!message) {
  message = document.createElement('div');
  message.id = 'supplierFormMessage';
  message.setAttribute('role', 'alert');
  form.querySelector('.form-actions')?.before(message);
}
  const saveButton = form.querySelector('button[type="submit"]');

const showError = (text, fieldName = null) => {
  const errorMessage = form.querySelector('#supplierFormMessage');

  if (errorMessage) {
    errorMessage.textContent = text;
    errorMessage.hidden = false;

    errorMessage.style.setProperty('display', 'block', 'important');
    errorMessage.style.setProperty('color', '#dc2626', 'important');
    errorMessage.style.setProperty('background', '#fef2f2', 'important');
    errorMessage.style.setProperty('padding', '10px', 'important');
    errorMessage.style.setProperty('border-radius', '8px', 'important');
    errorMessage.style.setProperty('margin-top', '10px', 'important');
  }

  if (fieldName) {
    const field = form.elements.namedItem(fieldName);

    if (field) {
      field.setAttribute('aria-invalid', 'true');
      field.focus();
    }
  }
};

  // Bersihkan pesan sebelumnya
  if (message) {
    message.textContent = '';
    message.style.display = 'none';
  }

  form.querySelectorAll('[aria-invalid="true"]').forEach(field => {
    field.removeAttribute('aria-invalid');
  });

  // Validasi nama supplier
  data.nama_supplier = String(data.nama_supplier || '').trim();

  if (!data.nama_supplier) {
    showError('Nama supplier wajib diisi.', 'nama_supplier');
    return;
  }

  if (data.nama_supplier.length > 100) {
    showError('Nama supplier maksimal 100 karakter.', 'nama_supplier');
    return;
  }

  // Validasi nomor telepon
  data.kontak = String(data.kontak || '').trim();

  if (data.kontak) {
    const phone = data.kontak.replace(/[\s()-]/g, '');
    const validPhone = /^(?:0|62|\+62)[0-9]{8,13}$/.test(phone);

    if (!validPhone) {
      showError(
        'Nomor telepon tidak valid. Contoh: 081234567890.',
        'kontak'
      );
      return;
    }
  }

  // Validasi alamat
  data.alamat = String(data.alamat || '').trim();

  if (data.alamat.length > 500) {
    showError('Alamat maksimal 500 karakter.', 'alamat');
    return;
  }

  const originalButtonText = saveButton
    ? saveButton.textContent
    : 'Simpan Supplier';

  try {
    if (saveButton) {
      saveButton.disabled = true;
      saveButton.textContent = 'Menyimpan...';
      saveButton.setAttribute('aria-busy', 'true');
    }

    // Memastikan browser sempat memperbarui tampilan
    await new Promise(resolve => setTimeout(resolve, 100));
    await runRequest(
      () => api(
        isEdit ? `suppliers&id=${id}` : 'suppliers',
        {
          method: isEdit ? 'PUT' : 'POST',
          data: data
        }
      ),
      { success: true }
    );

    closeModal();
    await renderSuppliers();

  } catch (error) {
    showError(
      error.message || 'Gagal menyimpan data supplier.'
    );

  } finally {
    if (saveButton) {
      saveButton.disabled = false;
      saveButton.textContent = originalButtonText;
      saveButton.removeAttribute('aria-busy');
    }
  }

  return;
}

    if (form.id === 'receiptForm') {
    event.preventDefault();
    const message = form.querySelector('#receiptFormMessage');
    const saveButton = form.querySelector('button[type="submit"]');

    const showError = (text, field = null) => {
        if (message) {
        message.textContent = text;
        message.style.display = 'block';
        message.style.color = '#dc2626';
        message.style.background = '#fef2f2';
        message.style.padding = '10px';
        message.style.borderRadius = '8px';
        message.style.marginTop = '10px';
        }

        if (field) {
        field.setAttribute('aria-invalid', 'true');
        field.focus();
        }
    };

    if (message) {
        message.textContent = '';
        message.style.display = 'none';
    }

    form.querySelectorAll('[aria-invalid="true"]').forEach(field => {
        field.removeAttribute('aria-invalid');
    });

    const supplierId = Number(form.elements.namedItem('id_supplier').value);
    const date = form.elements.namedItem('tanggal_masuk').value;

    if (!supplierId || supplierId < 1) {
        showError(
        'Supplier wajib dipilih.',
        form.elements.namedItem('id_supplier')
        );
        return;
    }

    if (!date || !/^\d{4}-\d{2}-\d{2}$/.test(date)) {
        showError(
        'Tanggal penerimaan wajib diisi.',
        form.elements.namedItem('tanggal_masuk')
        );
        return;
    }

    const rows = [...form.querySelectorAll('#receiptItems .item-row')];

    if (rows.length === 0) {
        showError('Minimal satu barang harus ditambahkan.');
        return;
    }

    const items = [];

    for (const row of rows) {
        const productField = row.querySelector('.receipt-product');
        const quantityField = row.querySelector('.receipt-qty');
        const costField = row.querySelector('.receipt-cost');

const productId = Number(productField.value);
const quantity = Number(quantityField.value);
const rawCost = costField.value.trim();
const cost = parseRupiahInput(rawCost);

        if (!productId) {
        showError('Barang wajib dipilih.', productField);
        return;
        }

        if (!Number.isInteger(quantity) || quantity < 1) {
        showError('Jumlah barang harus bilangan bulat minimal 1.', quantityField);
        return;
        }

if (rawCost === '' || !Number.isSafeInteger(cost) || cost < 0) {
    showError('Harga beli harus berupa angka dan tidak boleh negatif.', costField);
    return;
}

        items.push({
        id_barang: productId,
        jumlah: quantity,
        harga_beli: cost
        });
    }

    const originalText = saveButton.textContent;

    try {
        saveButton.disabled = true;
        saveButton.textContent = 'Menyimpan...';
        saveButton.setAttribute('aria-busy', 'true');

        await new Promise(resolve => setTimeout(resolve, 100));

        await runRequest(
        () => api('receipts', {
            method: 'POST',
            data: {
            id_supplier: supplierId,
            tanggal_masuk: date,
            items: items
            }
        }),
        { success: true }
        );

        await renderReceipts();

    } catch (error) {
        showError(error.message || 'Gagal menyimpan penerimaan barang.');
    } finally {
        if (saveButton) {
        saveButton.disabled = false;
        saveButton.textContent = originalText;
        saveButton.removeAttribute('aria-busy');
        }
    }

    return;
    }

    if (form.id === 'saleForm') {
        event.preventDefault();

        if (!state.cart.length) {
            return notify('Keranjang transaksi masih kosong.', 'error');
        }

        const saveButton = form.querySelector('button[type="submit"]');
        const originalText = saveButton.textContent;

        const method = form.metode_pembayaran.value;
        const paid = parseRupiahInput(form.jumlah_bayar.value);
        const total = cartTotal();

        // Validasi jumlah pembayaran
        if (!Number.isFinite(paid) || paid < 0) {
            return notify('Jumlah pembayaran tidak valid.', 'error');
        }

        if (method === 'Belum Dibayar' && paid !== 0) {
            return notify('Isi Rp0 untuk transaksi yang belum dibayar.', 'error');
        }

        if (method !== 'Belum Dibayar' && Math.abs(paid - total) > 0.009) {
            return notify('Jumlah bayar harus sama dengan total transaksi.', 'error');
        }

        const data = {
            items: state.cart,
            metode_pembayaran: method,
            jumlah_bayar: paid
        };

        try {
            saveButton.disabled = true;
            saveButton.textContent = 'Memproses...';
            saveButton.setAttribute('aria-busy', 'true');

            await runRequest(
                () => api('sales', {
                    method: 'POST',
                    data
                }),
                { success: true }
            );

            state.cart = [];
            await renderSales();

        } finally {
            saveButton.disabled = false;
            saveButton.textContent = originalText;
            saveButton.removeAttribute('aria-busy');
        }

        return;
    }

    if (form.id === 'paymentForm') {
        event.preventDefault();

        const saveButton = form.querySelector('button[type="submit"]');
        const originalText = saveButton.textContent;

        const fd = new FormData(form);
        const saleId = Number(form.dataset.id);
        const amount = parseRupiahInput(fd.get('jumlah_bayar'));
        const method = String(fd.get('metode_pembayaran') || '');

        // Validasi pembayaran
        if (!Number.isInteger(saleId) || saleId < 1) {
            return notify('Nomor transaksi tidak valid.', 'error');
        }

        if (!Number.isFinite(amount) || amount <= 0) {
            return notify('Jumlah pembayaran harus lebih dari Rp0.', 'error');
        }

        if (!['Tunai', 'Transfer', 'QRIS'].includes(method)) {
            return notify('Pilih metode pembayaran yang tersedia.', 'error');
        }

        const data = {
            id_transaksi: saleId,
            jumlah_bayar: amount,
            metode_pembayaran: method
        };

        try {
            saveButton.disabled = true;
            saveButton.textContent = 'Memproses pembayaran...';
            saveButton.setAttribute('aria-busy', 'true');

            await runRequest(
                () => api('payments', {
                    method: 'POST',
                    data
                }),
                { success: true }
            );

            closeModal();
            await renderSales();

        } finally {
            saveButton.disabled = false;
            saveButton.textContent = originalText;
            saveButton.removeAttribute('aria-busy');
        }

        return;
    }

    if(form.id==='reportFilter'){
      event.preventDefault();const fd=new FormData(form);if(fd.get('start')>fd.get('end'))return notify('Tanggal awal tidak boleh melebihi tanggal akhir.','error');await runRequest(()=>loadReport(fd.get('start'),fd.get('end')));return;
    }
    if(form.id==='requestForm'){
      event.preventDefault();const fd=new FormData(form);await runRequest(()=>api('access-requests',{method:'POST',data:{alasan:fd.get('alasan')}}),{success:true});await renderRequests();return;
    }
} catch (error) {
    console.error('Error handlePageSubmit:', error);
    notify(error.message || 'Terjadi kesalahan saat memproses formulir.', 'error');
}
}
function handlePageInput(event) {
  if (event.target.id === 'productSearch') {
    filterProductList();
  }
  if (event.target.id === 'saleSearch') {
    const q = event.target.value.toLowerCase().trim();

        document.querySelectorAll('#saleProducts .sale-product-card').forEach(card => {
            card.classList.toggle(
                'hidden',
                !card.dataset.search.includes(q)
            );
        });
    }
}
function handlePageChange(event) {
  if(event.target.matches('[data-cart-qty]')){
    const id=Number(event.target.dataset.cartQty);const item=state.cart.find(x=>Number(x.id_barang)===id);const p=state.products.find(x=>Number(x.id_barang)===id);let qty=Number(event.target.value);
    if(!Number.isInteger(qty)||qty<1)qty=1;if(qty>Number(p?.stok||0)){qty=Number(p.stok);notify('Jumlah disesuaikan dengan stok yang tersedia.','error');}
    if(item)item.jumlah=qty;updateCartView();
  }
if (event.target.name === 'metode_pembayaran' && $('#saleForm')) {
    const amount = $('#amountPaid');

    if (event.target.value === 'Belum Dibayar') {
        amount.value = formatRupiahInput(0);
    } else if (parseRupiahInput(amount.value) === 0) {
        amount.value = formatRupiahInput(cartTotal());
    }
}
}
