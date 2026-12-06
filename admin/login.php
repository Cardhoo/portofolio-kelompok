<?php
/**
 * admin/login.php
 * ---------------------------------------------------------------
 * Halaman login tersembunyi untuk Admin Panel.
 * Menggunakan session_start(), password_verify(), dan CSRF token.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf     = $_POST['csrf_token'] ?? '';
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!is_string($csrf) || !hash_equals($_SESSION['login_csrf'], $csrf)) {
        $error = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => $username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            unset($_SESSION['login_csrf']);
            header('Location: index.php');
            exit;
        }

        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin &mdash; Confused man</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        alabaster: '#F8F7F4',
                        sand:      '#EFECE6',
                        ink:       '#18181B',
                        muted:     '#52525B',
                        line:      '#E4E4E7',
                        emerald:   '#0F766E',
                    },
                    fontFamily: {
                        display: ['"Space Grotesk"', 'sans-serif'],
                        body:    ['"Plus Jakarta Sans"', 'sans-serif'],
                        mono:    ['"JetBrains Mono"', 'monospace'],
                    },
                },
            },
        };
    </script>
</head>
<body class="flex min-h-screen items-center justify-center bg-alabaster px-4 font-body text-ink antialiased">
    <div class="w-full max-w-md rounded-3xl border border-line bg-white p-8 shadow-sm">
        <p class="font-mono text-[11px] uppercase tracking-widest text-emerald">Akses Terbatas</p>
        <h1 class="mt-2 font-display text-2xl font-bold tracking-tight">Login Admin Panel</h1>
        <p class="mt-1 font-body text-sm text-muted">
            Kelola data anggota, project, skill, sertifikasi, dan galeri kegiatan tim.
        </p>

        <?php if ($error !== ''): ?>
            <div class="mt-5 rounded-2xl border border-red-300 bg-red-50 px-4 py-3 font-body text-sm text-red-800">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="mt-6 space-y-4">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['login_csrf']) ?>">

            <div>
                <label for="username" class="block font-mono text-xs uppercase tracking-wider text-muted">Username</label>
                <input type="text" id="username" name="username" required autofocus
                       value="<?= e($_POST['username'] ?? '') ?>"
                       class="mt-1.5 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2.5 font-body text-sm text-ink focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div>
                <label for="password" class="block font-mono text-xs uppercase tracking-wider text-muted">Password</label>
                <input type="password" id="password" name="password" required
                       class="mt-1.5 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2.5 font-body text-sm text-ink focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <button type="submit"
                    class="w-full rounded-full bg-ink px-5 py-3 font-body text-sm font-medium text-alabaster transition-colors hover:bg-emerald">
                Masuk ke Dashboard
            </button>
        </form>

        <div class="mt-6 border-t border-line pt-4 text-center">
            <a href="../index.php" class="font-mono text-xs text-muted hover:text-emerald">
                &larr; Kembali ke halaman publik
            </a>
        </div>
    </div>
</body>
</html>
