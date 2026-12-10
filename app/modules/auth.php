<?php
declare(strict_types=1);

/**
 * Handler endpoint autentikasi PD GAPURA.
 * Menangani login, pemeriksaan sesi, dan logout.
 */
return static function (PDO $pdo, string $route, string $method, array $input): bool {
    switch ($route) {

        // LOGIN
        case 'auth/login': {
            if ($method !== 'POST') {
                respond(405, [
                    'success' => false,
                    'message' => 'Gunakan method POST.'
                ]);
            }

            $usernameInput = $input['username'] ?? null;
            $passwordInput = $input['password'] ?? null;

            // Validasi tipe input
            if (!is_string($usernameInput) || !is_string($passwordInput)) {
                respond(422, [
                    'success' => false,
                    'message' => 'Username dan password wajib diisi dengan format yang benar.'
                ]);
            }

            $username = trim($usernameInput);
            $password = $passwordInput;

            // Validasi username
            $usernameLength = function_exists('mb_strlen')
                ? mb_strlen($username, 'UTF-8')
                : strlen($username);

            if ($username === '') {
                respond(422, [
                    'success' => false,
                    'message' => 'Username wajib diisi.'
                ]);
            }

            if ($usernameLength > 60) {
                respond(422, [
                    'success' => false,
                    'message' => 'Username maksimal 60 karakter.'
                ]);
            }

            // Validasi password
            $passwordLength = function_exists('mb_strlen')
                ? mb_strlen($password, 'UTF-8')
                : strlen($password);

            if (trim($password) === '') {
                respond(422, [
                    'success' => false,
                    'message' => 'Password wajib diisi.'
                ]);
            }

            if ($passwordLength < 8) {
                respond(422, [
                    'success' => false,
                    'message' => 'Password minimal 8 karakter.'
                ]);
            }

            if (strlen($password) > 1024) {
                respond(422, [
                    'success' => false,
                    'message' => 'Password terlalu panjang.'
                ]);
            }

            // Mengambil akun berdasarkan username
            $stmt = $pdo->prepare(
                'SELECT id_user, nama, username, password, role, status
                 FROM public.users
                 WHERE username = :username
                 LIMIT 1'
            );

            $stmt->execute([
                'username' => $username
            ]);

            $user = $stmt->fetch();

            // Memeriksa username dan password
            if (!$user || !password_verify($password, $user['password'])) {
                respond(401, [
                    'success' => false,
                    'message' => 'Login gagal. Periksa username dan password.'
                ]);
            }

            // Memeriksa status akun
            if ($user['status'] !== 'aktif') {
                respond(403, [
                    'success' => false,
                    'message' => 'Akun tidak aktif. Hubungi pemilik toko.'
                ]);
            }

            // Membuat ulang ID sesi setelah login
            session_regenerate_id(true);

            unset($user['password']);

            // Memeriksa hak akses laporan
            $user['can_view_reports'] = hasReportAccess($pdo, $user);

            $_SESSION['user'] = $user;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            // Mencatat aktivitas login
            try {
                logActivity(
                    $pdo,
                    (int) $user['id_user'],
                    'LOGIN',
                    'Pengguna berhasil login.'
                );
            } catch (Throwable $error) {
                error_log('Gagal mencatat aktivitas login: ' . $error->getMessage());
            }

            respond(200, [
                'success' => true,
                'message' => 'Login berhasil.',
                'data' => [
                    'user' => $user,
                    'csrf_token' => $_SESSION['csrf_token']
                ]
            ]);
        }

        // PEMERIKSAAN SESI PENGGUNA
        case 'auth/me': {
            if ($method !== 'GET') {
                respond(405, [
                    'success' => false,
                    'message' => 'Gunakan method GET.'
                ]);
            }

            $user = currentUser();

            if ($user) {
                $user['can_view_reports'] = hasReportAccess($pdo, $user);
            }

            respond(200, [
                'success' => true,
                'data' => [
                    'user' => $user,
                    'csrf_token' => $_SESSION['csrf_token'] ?? null
                ]
            ]);
        }

        // LOGOUT
        case 'auth/logout': {
            if ($method !== 'POST') {
                respond(405, [
                    'success' => false,
                    'message' => 'Gunakan method POST.'
                ]);
            }

            $user = requireAuth();

            try {
                logActivity(
                    $pdo,
                    (int) $user['id_user'],
                    'LOGOUT',
                    'Pengguna keluar dari sistem.'
                );
            } catch (Throwable $error) {
                error_log('Gagal mencatat aktivitas logout: ' . $error->getMessage());
            }

            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();

            respond(200, [
                'success' => true,
                'message' => 'Anda berhasil logout.'
            ]);
        }
    }

    return false;
};
