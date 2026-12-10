<?php
// Halaman utama PD GAPURA.
// Frontend berkomunikasi dengan backend melalui API PHP dan Supabase.
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="theme-color" content="#36b765">
    <meta name="description" content="Sistem Informasi Manajemen Toko Bangunan PD GAPURA">

    <title>PD GAPURA | Sistem Informasi Manajemen Toko Bangunan</title>

    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/sdd-theme.css">
    <link rel="stylesheet" href="assets/auth-dashboard.css">
</head>

<body>

    <!-- ================= LOGIN PAGE ================= -->

    <section
        id="loginView"
        class="login-shell"
        aria-label="Halaman login PD GAPURA"
    >

        <div class="login-card">

            <div class="login-brand-wrap">
                <img
                    class="login-logo"
                    src="assets/logo-pd-gapura.png"
                    alt="Logo PD GAPURA"
                >
            </div>

            <h1 class="login-heading">Selamat Datang</h1>

            <p class="login-subtitle">
                SISTEM INFORMASI MANAJEMEN TOKO BANGUNAN
            </p>

            <form
                id="loginForm"
                class="form-stack"
                autocomplete="on"
                novalidate
            >

                <!-- Username -->
                <label for="loginUsername">
                    Username

                    <input
                        id="loginUsername"
                        type="text"
                        name="username"
                        placeholder="Masukkan username"
                        autocomplete="username"
                        maxlength="60"
                        required
                        aria-required="true"
                    >
                </label>

                <!-- Password -->
                <label for="loginPassword">
                    Password

                    <input
                        id="loginPassword"
                        type="password"
                        name="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        minlength="8"
                        maxlength="1024"
                        required
                        aria-required="true"
                    >
                </label>

                <small class="login-help">
                    Password minimal terdiri dari 8 karakter.
                </small>

                <!-- Pesan validasi dan error -->
                <p
                    id="loginMessage"
                    class="form-message"
                    role="alert"
                    aria-live="assertive"
                    aria-atomic="true"
                ></p>

                <!-- Tombol login -->
                <button
                    id="loginSubmitBtn"
                    class="btn btn-primary btn-full login-submit"
                    type="submit"
                >
                    <span class="login-button-text">Masuk</span>
                </button>

            </form>

            <!-- Informasi akun demonstrasi -->
            <div class="demo-accounts">

                <strong>Akun demonstrasi praktikum</strong>

                <span>
                    Pemilik:
                    <code>owner / owner123</code>
                </span>

                <span>
                    Kasir:
                    <code>kasir / kasir123</code>
                </span>

            </div>

            <p class="login-footer">
                © 2026 PD GAPURA
                <br>
                Sistem Informasi Manajemen Toko Bangunan
            </p>

        </div>

    </section>


    <!-- ================= APPLICATION PAGE ================= -->

    <div id="appView" class="app-shell hidden">

        <div class="app-frame">

            <!-- HEADER -->
            <header class="app-topbar">

                <button
                    id="drawerToggle"
                    class="hamburger-button"
                    type="button"
                    aria-label="Buka menu navigasi"
                    aria-controls="sideDrawer"
                    aria-expanded="false"
                >
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <div class="app-brand">
                    <img
                        src="assets/logo-pd-gapura.png"
                        alt="PD GAPURA"
                    >
                </div>

                <div class="topbar-user">

                    <div class="avatar" id="userAvatar">
                        PG
                    </div>

                    <div class="topbar-user-copy">
                        <b id="userName">Pengguna</b>
                        <small id="userRole">Role</small>
                    </div>

                    <button
                        id="logoutBtn"
                        class="topbar-logout"
                        type="button"
                        title="Keluar"
                        aria-label="Keluar dari akun"
                    >
                        ↪
                    </button>

                </div>

            </header>


            <!-- SIDEBAR / NAVIGATION -->
            <div
                id="drawerBackdrop"
                class="drawer-backdrop"
            ></div>

            <aside
                id="sideDrawer"
                class="side-drawer"
                aria-label="Menu navigasi utama"
                aria-hidden="true"
            >

                <!-- Informasi pengguna -->
                <div class="drawer-user">

                    <div
                        class="avatar drawer-avatar"
                        id="drawerAvatar"
                    >
                        PG
                    </div>

                    <div>
                        <b id="drawerName">Pengguna</b>
                        <small id="drawerRole">Role</small>
                    </div>

                    <button
                        id="drawerClose"
                        class="drawer-close"
                        type="button"
                        aria-label="Tutup menu navigasi"
                    >
                        ×
                    </button>

                </div>


                <!-- Navigasi fitur -->
                <div class="nav-caption">
                    MENU NAVIGASI
                </div>

                <nav id="sideNav">

                    <button
                        class="nav-link active"
                        type="button"
                        data-page="dashboard"
                    >
                        <span>⌂</span>
                        Dashboard
                    </button>

                    <button
                        class="nav-link"
                        type="button"
                        data-page="products"
                    >
                        <span>▣</span>
                        Manajemen Stok
                    </button>

                    <button
                        class="nav-link"
                        type="button"
                        data-page="suppliers"
                    >
                        <span>♙</span>
                        Data Supplier
                    </button>

                    <button
                        class="nav-link"
                        type="button"
                        data-page="receipts"
                        data-owner-only
                    >
                        <span>⇩</span>
                        Penerimaan Barang
                    </button>

                    <button
                        class="nav-link"
                        type="button"
                        data-page="sales"
                    >
                        <span>🛒</span>
                        Transaksi Penjualan
                    </button>

                    <button
                        class="nav-link"
                        type="button"
                        data-page="reports"
                    >
                        <span>▤</span>
                        Laporan
                    </button>

                    <button
                        class="nav-link"
                        type="button"
                        data-page="requests"
                    >
                        <span>◷</span>
                        Permintaan Akses Laporan
                    </button>

                    <button
                        class="nav-link"
                        type="button"
                        data-page="logs"
                        data-owner-only
                    >
                        <span>≋</span>
                        Log Aktivitas
                    </button>

                </nav>


                <!-- Footer navigasi -->
                <div class="drawer-bottom">

                    <div class="drawer-note">
                        <b>PD GAPURA</b>

                        <small>
                            Sistem Informasi Manajemen
                            Toko Bangunan
                        </small>
                    </div>

                    <button
                        id="drawerLogout"
                        class="nav-link logout"
                        type="button"
                    >
                        <span>↪</span>
                        Keluar dari akun
                    </button>

                </div>

            </aside>


            <!-- ================= MAIN CONTENT ================= -->

            <main class="main-area">

                <!-- Judul halaman -->
                <div class="current-page-bar">

                    <div>
                        <span>PD GAPURA</span>
                        <i>/</i>
                        <h1 id="pageTitle">Dashboard</h1>
                    </div>

                    <span class="online-dot">
                        Sistem aktif
                    </span>

                </div>


                <!-- Pesan informasi global -->
                <div
                    id="globalMessage"
                    class="global-message hidden"
                    role="status"
                    aria-live="polite"
                ></div>


                <!-- Konten halaman ditampilkan oleh JavaScript -->
                <section
                    id="pageContent"
                    class="page-content"
                    aria-live="polite"
                    aria-busy="false"
                ></section>


                <!-- Footer aplikasi -->
                <footer class="app-footer">

                    <b>PD GAPURA</b>

                    <span>
                        Sistem Informasi Manajemen Toko Bangunan
                    </span>

                    <small>
                        © 2026 PD GAPURA. Semua hak cipta dilindungi.
                    </small>

                </footer>

            </main>

        </div>

    </div>


    <!-- ================= MODAL ================= -->

    <div
        id="modal"
        class="modal hidden"
        aria-hidden="true"
    >

        <div
            class="modal-backdrop"
            data-close-modal
        ></div>

        <div class="modal-card">

            <div class="modal-head">

                <h2 id="modalTitle">Form</h2>

                <button
                    class="icon-button"
                    type="button"
                    data-close-modal
                    aria-label="Tutup modal"
                >
                    ×
                </button>

            </div>

            <div id="modalBody"></div>

        </div>

    </div>


    <!-- ================= LOADING STATE ================= -->

    <div
        id="loadingOverlay"
        class="loading-overlay hidden"
        role="status"
        aria-live="polite"
        aria-hidden="true"
    >

        <div class="spinner"></div>

        <span>Memproses data...</span>

    </div>


    <!-- ================= JAVASCRIPT ================= -->

    <!-- Shared state dan helper -->
    <script src="assets/app.js" defer></script>

    <!-- Modul autentikasi dan dashboard -->
    <script src="assets/js/modules/auth-dashboard.js" defer></script>

    <!-- Modul fitur lainnya -->
    <script src="assets/js/modules/products.js" defer></script>
    <script src="assets/js/modules/suppliers-receipts.js" defer></script>
    <script src="assets/js/modules/sales.js" defer></script>
    <script src="assets/js/modules/reports.js" defer></script>
    <script src="assets/js/modules/events.js" defer></script>

    <!-- Inisialisasi aplikasi -->
    <script src="assets/js/app-init.js" defer></script>

</body>
</html>