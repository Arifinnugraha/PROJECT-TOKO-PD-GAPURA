async function renderReports() {
    const today = new Date();

    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');

    const startStr = `${year}-${month}-01`;
    const endStr = `${year}-${month}-${day}`;

    $('#pageContent').innerHTML = `
        ${pageHeader(
            'Laporan Operasional',
            'Ringkasan penjualan, penerimaan barang, dan kondisi stok untuk pemilik dan kasir yang disetujui.'
        )}

        <section class="panel">
            <form id="reportFilter" class="toolbar">
                <div class="field">
                    <label>Dari Tanggal</label>
                    <input
                        type="date"
                        name="start"
                        value="${startStr}"
                        required
                    >
                </div>

                <div class="field">
                    <label>Sampai Tanggal</label>
                    <input
                        type="date"
                        name="end"
                        value="${endStr}"
                        required
                    >
                </div>

                <button class="btn btn-primary" type="submit">
                    Tampilkan Laporan
                </button>
            </form>
        </section>

        <div id="reportResult" style="margin-top:15px"></div>
    `;

    await loadReport(startStr, endStr);
}


// Memuat seluruh data laporan berdasarkan periode
async function loadReport(start, end) {
    const r = await api(
        `reports&start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}`
    );

    state.report = r.data;

    const d = r.data;

    $('#reportResult').innerHTML = `
        <div class="stats-grid">

            <div class="stat-card">
                <span class="stat-label">Total Penjualan Lunas</span>
                <strong>${money(d.total_sales)}</strong>
                <small>Periode ${d.start} sampai ${d.end}</small>
            </div>

            <div class="stat-card">
                <span class="stat-label">Transaksi Penjualan</span>
                <strong>${d.sales.length}</strong>
                <small>Jumlah transaksi pada periode</small>
            </div>

            <div class="stat-card">
                <span class="stat-label">Penerimaan Barang</span>
                <strong>${d.receipts.length}</strong>
                <small>Catatan barang masuk</small>
            </div>

            <div class="stat-card">
                <span class="stat-label">Barang Perlu Restock</span>
                <strong>
                    ${d.stock.filter(x =>
                        ['Menipis', 'Habis'].includes(x.status_stok)
                    ).length}
                </strong>
                <small>Stok saat ini</small>
            </div>

        </div>


        <!-- LAPORAN PENJUALAN -->
        <section class="panel" style="margin-bottom:14px">

            <div class="panel-head">
                <h3>Laporan Penjualan</h3>

                <button
                    class="btn btn-outline btn-sm"
                    data-action="print-report"
                >
                    Cetak / Simpan PDF
                </button>
            </div>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        ${d.sales.length
                            ? d.sales.map(s => `
                                <tr>
                                    <td>#${s.id_transaksi}</td>
                                    <td>${dateTime(s.tanggal_transaksi)}</td>
                                    <td>${escapeHtml(s.kasir)}</td>
                                    <td>${money(s.total)}</td>
                                    <td>${statusBadge(s.status_transaksi)}</td>
                                    <td>
                                        <button
                                            class="btn btn-outline btn-sm"
                                            data-action="view-report-sale"
                                            data-id="${s.id_transaksi}"
                                        >
                                            Lihat Detail
                                        </button>
                                    </td>
                                </tr>
                            `).join('')
                            : emptyRow(6)
                        }
                    </tbody>
                </table>
            </div>

        </section>


        <!-- LAPORAN PENERIMAAN BARANG -->
        <section class="panel" style="margin-bottom:14px">

            <div class="panel-head">
                <h3>Laporan Penerimaan Barang</h3>
            </div>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>ID Penerimaan</th>
                            <th>Tanggal</th>
                            <th>Supplier</th>
                            <th>Total Harga Beli</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        ${d.receipts.length
                            ? d.receipts.map(x => `
                                <tr>
                                    <td>#${x.id_barang_masuk}</td>
                                    <td>${escapeHtml(x.tanggal_masuk)}</td>
                                    <td>${escapeHtml(x.nama_supplier)}</td>
                                    <td>${money(x.total)}</td>
                                    <td>
                                        <button
                                            class="btn btn-outline btn-sm"
                                            data-action="view-report-receipt"
                                            data-id="${x.id_barang_masuk}"
                                        >
                                            Lihat Detail
                                        </button>
                                    </td>
                                </tr>
                            `).join('')
                            : emptyRow(5)
                        }
                    </tbody>
                </table>
            </div>

        </section>


        <!-- LAPORAN STOK BARANG -->
        <section class="panel">

            <div class="panel-head">
                <h3>Laporan Stok Barang</h3>
            </div>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Kategori</th>
                            <th>Stok</th>
                            <th>Minimum</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        ${d.stock.length
                            ? d.stock.map(x => `
                                <tr>
                                    <td>${escapeHtml(x.kode_barang)}</td>
                                    <td>${escapeHtml(x.nama_barang)}</td>
                                    <td>${escapeHtml(x.kategori)}</td>
                                    <td>
                                        ${x.stok} ${escapeHtml(x.satuan)}
                                    </td>
                                    <td>${x.stok_minimum}</td>
                                    <td>${statusBadge(x.status_stok)}</td>
                                </tr>
                            `).join('')
                            : emptyRow(6)
                        }
                    </tbody>
                </table>
            </div>

        </section>
    `;
}


// Modal detail transaksi penjualan
function openReportSaleDetail(id) {
    const d = state.report;

    const sale = d.sales.find(
        x => Number(x.id_transaksi) === Number(id)
    );

    if (!sale) {
        notify('Data transaksi tidak ditemukan.', 'error');
        return;
    }

    const items = (d.sale_details || []).filter(
        x => Number(x.id_transaksi) === Number(id)
    );

    openModal(
        `Detail Penjualan #${id}`,
        `
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Harga Satuan</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    ${items.length
                        ? items.map(x => `
                            <tr>
                                <td>${escapeHtml(x.kode_barang)}</td>
                                <td>${escapeHtml(x.nama_barang)}</td>
                                <td>
                                    ${x.jumlah} ${escapeHtml(x.satuan)}
                                </td>
                                <td>${money(x.harga_satuan)}</td>
                                <td>${money(x.subtotal)}</td>
                            </tr>
                        `).join('')
                        : emptyRow(5, 'Belum ada rincian barang.')
                    }
                </tbody>
            </table>
        </div>

        <div class="total-box">
            <span>Total Transaksi</span>
            <strong>${money(sale.total)}</strong>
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
}


// Modal detail penerimaan barang
function openReportReceiptDetail(id) {
    const d = state.report;

    const receipt = d.receipts.find(
        x => Number(x.id_barang_masuk) === Number(id)
    );

    if (!receipt) {
        notify('Data penerimaan barang tidak ditemukan.', 'error');
        return;
    }

    const items = (d.receipt_details || []).filter(
        x => Number(x.id_barang_masuk) === Number(id)
    );

    openModal(
        `Detail Penerimaan #${id}`,
        `
        <div style="margin-bottom:14px">
            <p>
                <strong>Supplier:</strong>
                ${escapeHtml(receipt.nama_supplier)}
            </p>

            <p>
                <strong>Tanggal:</strong>
                ${escapeHtml(receipt.tanggal_masuk)}
            </p>
        </div>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Jumlah</th>
                        <th>Harga Beli</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    ${items.length
                        ? items.map(x => `
                            <tr>
                                <td>${escapeHtml(x.kode_barang)}</td>
                                <td>${escapeHtml(x.nama_barang)}</td>
                                <td>
                                    ${x.jumlah} ${escapeHtml(x.satuan)}
                                </td>
                                <td>${money(x.harga_beli)}</td>
                                <td>${money(x.subtotal)}</td>
                            </tr>
                        `).join('')
                        : emptyRow(5, 'Belum ada rincian barang.')
                    }
                </tbody>
            </table>
        </div>

        <div class="total-box">
            <span>Total Penerimaan</span>
            <strong>${money(receipt.total)}</strong>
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
}



function printReport() {
    const d = state.report;

    if (!d) {
        notify('Data laporan belum tersedia.', 'error');
        return;
    }

    // Mengelompokkan rincian barang berdasarkan transaksi
    const saleGroups = d.sales.map(s => {
        const items = (d.sale_details || []).filter(
            x => Number(x.id_transaksi) === Number(s.id_transaksi)
        );

        return `
            <div class="detail-section">
                <h3>Transaksi #${s.id_transaksi}</h3>

                <p>
                    Tanggal: ${escapeHtml(s.tanggal_transaksi)} |
                    Kasir: ${escapeHtml(s.kasir)} |
                    Status: ${escapeHtml(s.status_transaksi)}
                </p>

                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${items.length
                            ? items.map(x => `
                                <tr>
                                    <td>${escapeHtml(x.kode_barang)}</td>
                                    <td>${escapeHtml(x.nama_barang)}</td>
                                    <td>${x.jumlah} ${escapeHtml(x.satuan)}</td>
                                    <td>${money(x.harga_satuan)}</td>
                                    <td>${money(x.subtotal)}</td>
                                </tr>
                            `).join('')
                            : '<tr><td colspan="5">Tidak ada rincian barang.</td></tr>'
                        }
                    </tbody>
                </table>

                <p class="total">
                    Total Transaksi: ${money(s.total)}
                </p>
            </div>
        `;
    }).join('');

    // Mengelompokkan rincian barang berdasarkan penerimaan
    const receiptGroups = d.receipts.map(r => {
        const items = (d.receipt_details || []).filter(
            x => Number(x.id_barang_masuk) === Number(r.id_barang_masuk)
        );

        return `
            <div class="detail-section">
                <h3>Penerimaan #${r.id_barang_masuk}</h3>

                <p>
                    Tanggal: ${escapeHtml(r.tanggal_masuk)} |
                    Supplier: ${escapeHtml(r.nama_supplier)}
                </p>

                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Harga Beli</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${items.length
                            ? items.map(x => `
                                <tr>
                                    <td>${escapeHtml(x.kode_barang)}</td>
                                    <td>${escapeHtml(x.nama_barang)}</td>
                                    <td>${x.jumlah} ${escapeHtml(x.satuan)}</td>
                                    <td>${money(x.harga_beli)}</td>
                                    <td>${money(x.subtotal)}</td>
                                </tr>
                            `).join('')
                            : '<tr><td colspan="5">Tidak ada rincian barang.</td></tr>'
                        }
                    </tbody>
                </table>

                <p class="total">
                    Total Penerimaan: ${money(r.total)}
                </p>
            </div>
        `;
    }).join('');

    // Membuat laporan stok
    const stockRows = d.stock.map(x => `
        <tr>
            <td>${escapeHtml(x.kode_barang)}</td>
            <td>${escapeHtml(x.nama_barang)}</td>
            <td>${escapeHtml(x.kategori)}</td>
            <td>${x.stok} ${escapeHtml(x.satuan)}</td>
            <td>${x.stok_minimum}</td>
            <td>${escapeHtml(x.status_stok)}</td>
        </tr>
    `).join('');

    // Membuat iframe tersembunyi untuk proses cetak
    const printFrame = document.createElement('iframe');

    printFrame.style.position = 'fixed';
    printFrame.style.right = '0';
    printFrame.style.bottom = '0';
    printFrame.style.width = '0';
    printFrame.style.height = '0';
    printFrame.style.border = '0';

    document.body.appendChild(printFrame);

    const printDocument = printFrame.contentWindow.document;

    printDocument.open();

    printDocument.write(`
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Laporan Operasional PD GAPURA</title>

            <style>
                body {
                    font-family: Arial, sans-serif;
                    color: #222;
                    margin: 25px;
                    font-size: 12px;
                }

                h1 {
                    text-align: center;
                    margin-bottom: 5px;
                }

                h2 {
                    margin-top: 30px;
                    padding-bottom: 8px;
                    border-bottom: 2px solid #333;
                }

                h3 {
                    margin-bottom: 8px;
                }

                p {
                    line-height: 1.6;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-top: 10px;
                }

                th, td {
                    border: 1px solid #ccc;
                    padding: 8px;
                    text-align: left;
                }

                th {
                    background: #f0f0f0;
                }

                .summary {
                    margin: 20px 0;
                    padding: 12px;
                    border: 1px solid #ccc;
                }

                .detail-section {
                    margin: 18px 0 25px;
                    page-break-inside: avoid;
                }

                .total {
                    text-align: right;
                    font-weight: bold;
                }

                .footer {
                    margin-top: 35px;
                    text-align: center;
                    font-size: 10px;
                }

                @media print {
                    body {
                        margin: 15mm;
                    }

                    thead {
                        display: table-header-group;
                    }

                    tr {
                        page-break-inside: avoid;
                    }
                }
            </style>
        </head>

        <body>
            <h1>PD GAPURA</h1>

            <p style="text-align:center">
                Sistem Informasi Manajemen Toko Bangunan
            </p>

            <h2>Laporan Operasional</h2>

            <p>
                Periode:
                ${escapeHtml(d.start)} sampai ${escapeHtml(d.end)}
            </p>

            <div class="summary">
                <strong>Ringkasan Laporan</strong>

                <p>Total Penjualan Lunas: ${money(d.total_sales)}</p>
                <p>Jumlah Transaksi: ${d.sales.length}</p>
                <p>Jumlah Penerimaan: ${d.receipts.length}</p>

                <p>
                    Barang Perlu Restock:
                    ${d.stock.filter(x =>
                        ['Menipis', 'Habis'].includes(x.status_stok)
                    ).length}
                </p>
            </div>

            <h2>1. Rincian Laporan Penjualan</h2>
            ${saleGroups || '<p>Belum ada transaksi penjualan.</p>'}

            <h2>2. Rincian Penerimaan Barang</h2>
            ${receiptGroups || '<p>Belum ada penerimaan barang.</p>'}

            <h2>3. Laporan Stok Barang</h2>

            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Minimum</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    ${stockRows || '<tr><td colspan="6">Belum ada data stok.</td></tr>'}
                </tbody>
            </table>

            <div class="footer">
                PD GAPURA - Sistem Informasi Manajemen Toko Bangunan
            </div>
        </body>
        </html>
    `);

    printDocument.close();

    // Menjalankan dialog cetak tanpa membuka tab baru
    setTimeout(() => {
        try {
            printFrame.contentWindow.focus();
            printFrame.contentWindow.print();

            printFrame.contentWindow.onafterprint = function () {
                printFrame.remove();
            };
        } catch (error) {
            printFrame.remove();
            notify('Gagal membuka dialog cetak laporan.', 'error');
            console.error(error);
        }
    }, 300);
}

// Halaman permintaan akses laporan
async function renderRequests() {
    const r = await api('access-requests');
    const owner = state.user.role === 'pemilik';

    if (!owner) {
        state.user.can_view_reports = r.data.some(
            x => x.status === 'Disetujui'
        );

        setUser(state.user);
    }

    $('#pageContent').innerHTML = `
        ${pageHeader(
            'Permintaan Akses Laporan',
            'Kasir dapat mengajukan permintaan; pemilik dapat menyetujui atau menolak.'
        )}

        ${!owner ? `
            <section class="panel" style="margin-bottom:14px">
                <form id="requestForm">
                    <div class="field">
                        <label>Alasan Permintaan *</label>
                        <textarea
                            name="alasan"
                            minlength="5"
                            required
                            placeholder="Tuliskan alasan membutuhkan akses laporan..."
                        ></textarea>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">
                            Kirim Permintaan
                        </button>
                    </div>
                </form>
            </section>
        ` : ''}

        <section class="panel">
            <div class="panel-head">
                <h3>
                    ${owner
                        ? 'Daftar Permintaan dari Kasir'
                        : 'Riwayat Permintaan Saya'
                    }
                </h3>
            </div>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Pemohon</th>
                            <th>Alasan</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            ${owner ? '<th>Aksi</th>' : ''}
                        </tr>
                    </thead>

                    <tbody>
                        ${r.data.length
                            ? r.data.map(x => `
                                <tr>
                                    <td>${escapeHtml(x.pemohon)}</td>
                                    <td>${escapeHtml(x.alasan)}</td>
                                    <td>${dateTime(x.dibuat_pada)}</td>
                                    <td>${statusBadge(x.status)}</td>

                                    ${owner ? `
                                        <td>
                                            ${x.status === 'Menunggu'
                                            ? `
                                                <div class="table-actions">
                                                    <button
                                                        class="btn btn-light btn-sm"
                                                        data-action="decide-request"
                                                        data-id="${x.id_permintaan}"
                                                        data-status="Disetujui"
                                                    >
                                                        Setujui
                                                    </button>

                                                    <button
                                                        class="btn btn-danger btn-sm"
                                                        data-action="decide-request"
                                                        data-id="${x.id_permintaan}"
                                                        data-status="Ditolak"
                                                    >
                                                        Tolak
                                                    </button>
                                                </div>
                                            `
                                            : x.status === 'Disetujui'
                                                ? `
                                                    <button
                                                        class="btn btn-danger btn-sm"
                                                        data-action="decide-request"
                                                        data-id="${x.id_permintaan}"
                                                        data-status="Dicabut"
                                                        onclick="return confirm('Yakin ingin mencabut akses laporan kasir?')"
                                                    >
                                                        Cabut Akses
                                                    </button>
                                                `
                                                : '-'
                                        }
                                        </td>
                                    ` : ''}
                                </tr>
                            `).join('')
                            : emptyRow(owner ? 5 : 4)
                        }
                    </tbody>
                </table>
            </div>
        </section>
    `;
}


// Halaman log aktivitas
async function renderLogs() {
    const r = await api('logs');

    $('#pageContent').innerHTML = `
        ${pageHeader(
            'Log Aktivitas',
            'Riwayat aktivitas penting pengguna untuk kebutuhan monitoring dan audit.'
        )}

        <section class="panel">
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                        </tr>
                    </thead>

                    <tbody>
                        ${r.data.length
                            ? r.data.map(x => `
                                <tr>
                                    <td>${dateTime(x.waktu)}</td>
                                    <td>
                                        ${escapeHtml(x.nama)}
                                        <br>
                                        <small class="muted-cell">
                                            ${escapeHtml(x.username)}
                                        </small>
                                    </td>
                                    <td>
                                        <span class="badge">
                                            ${escapeHtml(x.aksi)}
                                        </span>
                                    </td>
                                    <td>
                                        ${escapeHtml(x.deskripsi || '-')}
                                    </td>
                                </tr>
                            `).join('')
                            : emptyRow(4)
                        }
                    </tbody>
                </table>
            </div>
        </section>
    `;
}