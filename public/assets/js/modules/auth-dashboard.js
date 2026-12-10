/**
 * Autentikasi dan dashboard PD GAPURA.
 * Menggunakan helper dan state bersama dari public/assets/app.js.
 */

async function init() {
    const loginForm = $('#loginForm');

    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
        loginForm.addEventListener('input', handleLoginInput);
    }

    $('#logoutBtn')?.addEventListener('click', handleLogout);
    $('#drawerLogout')?.addEventListener('click', handleLogout);
    $('#drawerToggle')?.addEventListener('click', () => setDrawer(true));
    $('#drawerClose')?.addEventListener('click', () => setDrawer(false));
    $('#drawerBackdrop')?.addEventListener('click', () => setDrawer(false));

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            setDrawer(false);
            closeModal();
        }
    });

    $('#sideNav')?.addEventListener('click', event => {
        const button = event.target.closest('[data-page]');

        if (!button) return;

        setDrawer(false);
        navigate(button.dataset.page);
    });

    $('#modal')?.addEventListener('click', event => {
        if (event.target.matches('[data-close-modal]')) {
            closeModal();
        } else {
            handlePageClick(event);
        }
    });

    $('#modal')?.addEventListener('submit', handlePageSubmit);

    $('#pageContent')?.addEventListener('click', event => {
        const retryButton = event.target.closest('[data-retry-page]');

        if (retryButton) {
            navigate(state.page);
            return;
        }

        handlePageClick(event);
    });

    $('#pageContent')?.addEventListener('submit', handlePageSubmit);
    $('#pageContent')?.addEventListener('input', handlePageInput);
    $('#pageContent')?.addEventListener('change', handlePageChange);

    await restoreSession();
}


/* ==========================================
   PEMERIKSAAN SESI
========================================== */

async function restoreSession() {
    try {
        const result = await api('auth/me');

        state.csrf = result.data?.csrf_token || '';

        if (result.data?.user) {
            setUser(result.data.user);
            toggleApp(true);

            await navigate('dashboard');
            return;
        }

        toggleApp(false);

    } catch (error) {
        toggleApp(false);

        setLoginMessage(
            'Tidak dapat memeriksa sesi. Pastikan server PHP dan koneksi Supabase berjalan.',
            'error'
        );

        console.error('Pemeriksaan sesi gagal:', error);
    }
}


/* ==========================================
   VALIDASI FORM LOGIN
========================================== */

function handleLoginInput(event) {
    const field = event.target;

    if (!['loginUsername', 'loginPassword'].includes(field.id)) {
        return;
    }

    field.removeAttribute('aria-invalid');
    setLoginMessage('');
}


function setLoginMessage(message, type = 'error') {
    const messageElement = $('#loginMessage');

    if (!messageElement) return;

    messageElement.textContent = message;

    messageElement.classList.toggle(
        'is-error',
        type === 'error' && Boolean(message)
    );

    messageElement.classList.toggle(
        'is-success',
        type === 'success' && Boolean(message)
    );

    messageElement.setAttribute(
        'role',
        type === 'error' ? 'alert' : 'status'
    );
}


/* ==========================================
   LOADING STATE LOGIN
========================================== */

function setLoginLoading(isLoading) {
    const form = $('#loginForm');

    const button = $('#loginSubmitBtn')
        || form?.querySelector('button[type="submit"]');

    if (!button) return;

    if (isLoading) {
        button.dataset.originalLabel =
            button.textContent.trim() || 'Masuk';

        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Memproses...';

        form?.setAttribute('aria-busy', 'true');

    } else {
        button.disabled = false;
        button.removeAttribute('aria-busy');

        button.textContent =
            button.dataset.originalLabel || 'Masuk';

        form?.setAttribute('aria-busy', 'false');
    }
}


/* ==========================================
   VALIDASI INPUT
========================================== */

function validateLogin(username, password) {
    const usernameField =
        $('#loginUsername') || $('#loginForm [name="username"]');

    const passwordField =
        $('#loginPassword') || $('#loginForm [name="password"]');

    usernameField?.removeAttribute('aria-invalid');
    passwordField?.removeAttribute('aria-invalid');

    // Username wajib diisi.
    if (!username) {
        usernameField?.setAttribute('aria-invalid', 'true');

        setLoginMessage('Username wajib diisi.');
        usernameField?.focus();

        return false;
    }

    // Batas panjang username.
    if (username.length > 60) {
        usernameField?.setAttribute('aria-invalid', 'true');

        setLoginMessage('Username maksimal 60 karakter.');
        usernameField?.focus();

        return false;
    }

    // Password wajib diisi.
    if (!password.trim()) {
        passwordField?.setAttribute('aria-invalid', 'true');

        setLoginMessage('Password wajib diisi.');
        passwordField?.focus();

        return false;
    }

    // Password minimal 8 karakter.
    if ([...password].length < 8) {
        passwordField?.setAttribute('aria-invalid', 'true');

        setLoginMessage('Password minimal 8 karakter.');
        passwordField?.focus();

        return false;
    }

    // Membatasi ukuran password.
    if (new TextEncoder().encode(password).length > 1024) {
        passwordField?.setAttribute('aria-invalid', 'true');

        setLoginMessage('Password terlalu panjang.');
        passwordField?.focus();

        return false;
    }

    return true;
}


/* ==========================================
   PROSES LOGIN
========================================== */

async function handleLogin(event) {
    event.preventDefault();

    const form = event.currentTarget;
    const formData = new FormData(form);

    const username = String(
        formData.get('username') ?? ''
    ).trim();

    const password = String(
        formData.get('password') ?? ''
    );

    setLoginMessage('');

    // Pemeriksaan input sebelum mengirim API.
    if (!validateLogin(username, password)) {
        return;
    }

    setLoginLoading(true);

    try {
        const result = await api('auth/login', {
            method: 'POST',
            data: {
                username,
                password
            }
        });

        state.csrf = result.data?.csrf_token || '';

        setUser(result.data.user);

        toggleApp(true);

        form.reset();

        setLoginMessage('');

        await navigate('dashboard');

    } catch (error) {

        setLoginMessage(
            error.message || 'Login gagal. Silakan coba kembali.'
        );

    } finally {
        setLoginLoading(false);
    }
}


/* ==========================================
   LOGOUT
========================================== */

let logoutInProgress = false;

async function handleLogout() {
    if (logoutInProgress) return;

    logoutInProgress = true;

    try {
        await runRequest(
            () => api('auth/logout', {
                method: 'POST',
                data: {}
            }),
            {
                loading: true,
                success: false
            }
        );

    } catch (error) {
        // Sesi lokal tetap dibersihkan jika sesi server sudah kedaluwarsa.
        console.warn('Logout server tidak berhasil:', error);

    } finally {
        state.user = null;
        state.csrf = '';
        state.cart = [];

        toggleApp(false);

        logoutInProgress = false;
    }
}


/* ==========================================
   NAVIGASI HALAMAN
========================================== */

async function navigate(page) {

    const allowedPages = [
        'dashboard',
        'products',
        'suppliers',
        'receipts',
        'sales',
        'reports',
        'requests',
        'logs'
    ];

    if (!allowedPages.includes(page) || !state.user) {
        return;
    }

    // Hak akses kasir.
    if (state.user.role === 'kasir' && page === 'logs') {
        return notify(
            'Log aktivitas hanya dapat diakses pemilik.',
            'error'
        );
    }

    // Penerimaan barang hanya dapat diakses pemilik.
    if (state.user.role === 'kasir' && page === 'receipts') {
        return notify(
            'Penerimaan barang hanya dapat diakses pemilik.',
            'error'
        );
    }

    if (
        state.user.role === 'kasir' &&
        page === 'reports' &&
        !state.user.can_view_reports
    ) {
        return notify(
            'Laporan memerlukan persetujuan pemilik terlebih dahulu.',
            'error'
        );
    }

    state.page = page;

    const titles = {
        dashboard: 'Dashboard',
        products: 'Manajemen Stok',
        suppliers: 'Data Supplier',
        receipts: 'Penerimaan Barang',
        sales: 'Transaksi Penjualan',
        reports: 'Laporan',
        requests: 'Permintaan Akses Laporan',
        logs: 'Log Aktivitas'
    };

    setPageTitle(titles[page]);

    const content = $('#pageContent');

    content.setAttribute('aria-busy', 'true');

    content.innerHTML = `
        <div class="panel page-loading" role="status">
            <div class="spinner"></div>
            <span>Memuat ${escapeHtml(titles[page])}...</span>
        </div>
    `;

    try {

        switch (page) {
            case 'dashboard':
                await renderDashboard();
                break;

            case 'products':
                await renderProducts();
                break;

            case 'suppliers':
                await renderSuppliers();
                break;

            case 'receipts':
                await renderReceipts();
                break;

            case 'sales':
                await renderSales();
                break;

            case 'reports':
                await renderReports();
                break;

            case 'requests':
                await renderRequests();
                break;

            case 'logs':
                await renderLogs();
                break;
        }

    } catch (error) {

        content.innerHTML = `
            <div class="panel page-error" role="alert">
                <h2>Halaman belum dapat dimuat</h2>

                <p>
                    ${escapeHtml(
                        error.message ||
                        'Terjadi kesalahan saat mengambil data.'
                    )}
                </p>

                <button
                    class="btn btn-outline"
                    type="button"
                    data-retry-page
                >
                    Coba lagi
                </button>
            </div>
        `;

    } finally {
        content.setAttribute('aria-busy', 'false');
    }
}


/* ==========================================
   DASHBOARD
   Berisi ringkasan informasi operasional.
   Navigasi fitur tetap berada di side drawer.
========================================== */

async function renderDashboard() {

    const result = await api('dashboard');

    const data = result.data || {};

    const recent = Array.isArray(data.recent)
        ? data.recent
        : [];

    const stockRows = Array.isArray(data.stockRows)
        ? data.stockRows
        : [];

    const firstName = String(
        state.user?.nama || 'Pengguna'
    ).trim().split(/\s+/)[0];

    const roleLabel =
        state.user?.role === 'pemilik'
            ? 'Pemilik Toko'
            : 'Kasir';

    $('#pageContent').innerHTML = `

        <section class="dashboard-screen dashboard-summary">

            <div class="dashboard-welcome">

                <div>
                    <p class="dashboard-eyebrow">
                        RINGKASAN OPERASIONAL
                    </p>

                    <h2>
                        Selamat datang, ${escapeHtml(firstName)}!
                    </h2>

                    <p>
                        Berikut informasi aktivitas Toko Bangunan
                        PD GAPURA hari ini.
                    </p>
                </div>

                <span class="welcome-chip">
                    ${escapeHtml(roleLabel)}
                </span>

            </div>


            <!-- RINGKASAN INFORMASI -->

            <div class="dashboard-stats">

                <article class="dashboard-stat">
                    <span>Penjualan Hari Ini</span>

                    <strong>
                        ${money(data.todaySales ?? 0)}
                    </strong>

                    <small>
                        Total transaksi yang sudah lunas
                    </small>
                </article>


                <article class="dashboard-stat">
                    <span>Transaksi Hari Ini</span>

                    <strong>
                        ${Number(data.todayCount ?? 0)}
                    </strong>

                    <small>
                        Transaksi yang tercatat hari ini
                    </small>
                </article>


                <article class="dashboard-stat">
                    <span>Barang Aktif</span>

                    <strong>
                        ${Number(data.productsCount ?? 0)}
                    </strong>

                    <small>
                        Jenis barang yang tersedia
                    </small>
                </article>


                <article class="dashboard-stat ${
                    Number(data.lowStock ?? 0) > 0
                        ? 'stat-warning'
                        : ''
                }">

                    <span>Stok Menipis</span>

                    <strong>
                        ${Number(data.lowStock ?? 0)}
                    </strong>

                    <small>
                        Barang mencapai stok minimum
                    </small>

                </article>

            </div>


            <!-- INFORMASI TRANSAKSI DAN STOK -->

            <div class="dashboard-lower">

                <section class="dashboard-white-panel">

                    <div class="panel-head">
                        <h3>Transaksi Terbaru</h3>

                        <span class="panel-caption">
                            Maksimal 6 transaksi
                        </span>
                    </div>

                    <div class="table-scroll">

                        <table>
                            <thead>
                                <tr>
                                    <th>No. Transaksi</th>
                                    <th>Tanggal</th>
                                    <th>Kasir</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                ${
                                    recent.length
                                    ? recent.map(row => `

                                        <tr>

                                            <td>
                                                #${escapeHtml(row.id_transaksi)}
                                            </td>

                                            <td>
                                                ${escapeHtml(
                                                    dateTime(row.tanggal_transaksi)
                                                )}
                                            </td>

                                            <td>
                                                ${escapeHtml(row.kasir || '-')}
                                            </td>

                                            <td>
                                                ${money(row.total)}
                                            </td>

                                            <td>
                                                ${statusBadge(row.status_transaksi)}
                                            </td>

                                        </tr>

                                    `).join('')

                                    : emptyRow(
                                        5,
                                        'Belum ada transaksi hari ini.'
                                    )
                                }

                            </tbody>
                        </table>

                    </div>

                </section>


                <section class="dashboard-white-panel">

                    <div class="panel-head">
                        <h3>Stok Perlu Perhatian</h3>

                        <span class="panel-caption">
                            Maksimal 8 barang
                        </span>
                    </div>

                    <div class="table-scroll">

                        <table>

                            <thead>
                                <tr>
                                    <th>Nama Barang</th>
                                    <th>Stok</th>
                                    <th>Minimum</th>
                                </tr>
                            </thead>

                            <tbody>

                                ${
                                    stockRows.length
                                    ? stockRows.map(product => `

                                        <tr>

                                            <td>
                                                <b>
                                                    ${escapeHtml(product.nama_barang)}
                                                </b>

                                                <br>

                                                <small class="muted-cell">
                                                    ${escapeHtml(product.kode_barang)}
                                                </small>
                                            </td>

                                            <td>
                                                <span class="badge warn">
                                                    ${Number(product.stok)}
                                                    ${escapeHtml(product.satuan)}
                                                </span>
                                            </td>

                                            <td>
                                                ${Number(product.stok_minimum)}
                                            </td>

                                        </tr>

                                    `).join('')

                                    : emptyRow(
                                        3,
                                        'Tidak ada stok yang menipis.'
                                    )
                                }

                            </tbody>

                        </table>

                    </div>

                </section>

            </div>

        </section>
    `;
}


/* ==========================================
   BADGE STATUS
========================================== */


function statusBadge(value) {
    const status = String(value ?? '-');

    const redStatuses = [
        'Belum Lunas',
        'Ditolak',
        'nonaktif',
        'Habis'
    ];

    const warningStatuses = [
        'Menunggu',
        'Menipis'
    ];

    const modifier = redStatuses.includes(status)
        ? 'red'
        : warningStatuses.includes(status)
            ? 'warn'
            : '';

    return `
        <span class="badge ${modifier}">
            ${escapeHtml(status)}
        </span>
    `;
}
