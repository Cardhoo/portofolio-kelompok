<?php
/**
 * admin/manage_certs.php
 * ---------------------------------------------------------------
 * Tambah dan hapus sertifikasi per anggota kelompok.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'add');

    if ($action === 'delete') {
        $id  = (int) ($_POST['id'] ?? 0);
        $del = $pdo->prepare('DELETE FROM certifications WHERE id = :id');
        $del->execute([':id' => $id]);
        flash_set('success', 'Sertifikasi berhasil dihapus.');
        header('Location: manage_certs.php');
        exit;
    }

    $memberId      = (int) ($_POST['member_id'] ?? 0);
    $name          = trim((string) ($_POST['name'] ?? ''));
    $issuer        = trim((string) ($_POST['issuer'] ?? ''));
    $year          = (int) ($_POST['year'] ?? date('Y'));
    $credentialUrl = trim((string) ($_POST['credential_url'] ?? ''));

    if ($memberId <= 0 || $name === '' || $issuer === '') {
        flash_set('error', 'Anggota, nama sertifikat, dan penerbit wajib diisi.');
    } elseif ($year < 1990 || $year > (int) date('Y') + 2) {
        flash_set('error', 'Tahun sertifikasi tidak valid.');
    } elseif ($credentialUrl !== '' && !valid_url($credentialUrl)) {
        flash_set('error', 'Link kredensial harus diawali http:// atau https://.');
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO certifications (member_id, name, issuer, year, credential_url)
             VALUES (:member_id, :name, :issuer, :year, :credential_url)'
        );
        $ins->execute([
            ':member_id'      => $memberId,
            ':name'           => $name,
            ':issuer'         => $issuer,
            ':year'           => $year,
            ':credential_url' => $credentialUrl !== '' ? $credentialUrl : null,
        ]);
        flash_set('success', 'Sertifikasi "' . $name . '" berhasil ditambahkan.');
    }

    header('Location: manage_certs.php');
    exit;
}

$members = $pdo->query('SELECT id, name FROM members ORDER BY sort_order ASC, id ASC')->fetchAll();
$certs   = $pdo->query(
    'SELECT c.*, m.name AS member_name
       FROM certifications c
       JOIN members m ON m.id = c.member_id
      ORDER BY c.year DESC, m.sort_order ASC, c.id DESC'
)->fetchAll();

admin_header('Kelola Sertifikasi', 'certs');
?>

<div class="mb-6">
    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Kredensial</p>
    <h1 class="mt-1 font-display text-2xl font-bold tracking-tight">Kelola Sertifikasi Anggota</h1>
</div>

<section class="mb-8 rounded-3xl border border-line bg-white p-6">
    <h2 class="mb-4 font-display text-lg font-semibold">Tambah Sertifikasi Baru</h2>
    <form method="POST" action="manage_certs.php" class="grid gap-4 md:grid-cols-2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Anggota *</label>
            <select name="member_id" required
                    class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['id'] ?>"><?= e(person_name($m['name'])) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Nama Sertifikat *</label>
            <input type="text" name="name" required placeholder="Belajar Back-End Development..."
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Penerbit *</label>
            <input type="text" name="issuer" required placeholder="Dicoding, Coursera, Oracle..."
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Tahun *</label>
                <input type="number" name="year" required min="1990" max="2035" value="<?= (int) date('Y') ?>"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
            </div>
            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Link Kredensial</label>
                <input type="url" name="credential_url" placeholder="https://..."
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
            </div>
        </div>

        <div class="md:col-span-2 flex justify-end">
            <button type="submit" class="rounded-full bg-ink px-6 py-2 text-sm font-medium text-alabaster hover:bg-emerald">
                Tambah Sertifikasi
            </button>
        </div>
    </form>
</section>

<div class="overflow-hidden rounded-3xl border border-line bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-alabaster font-mono text-[11px] uppercase tracking-wider text-muted">
                <tr>
                    <th class="px-5 py-3.5">Anggota</th>
                    <th class="px-5 py-3.5">Sertifikat</th>
                    <th class="px-5 py-3.5">Penerbit</th>
                    <th class="px-5 py-3.5">Tahun</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($certs as $c): ?>
                    <tr class="hover:bg-alabaster/60">
                        <td class="px-5 py-3.5 font-medium text-ink"><?= e($c['member_name']) ?></td>
                        <td class="px-5 py-3.5">
                            <p class="font-display font-semibold text-ink"><?= e($c['name']) ?></p>
                            <?php if (!empty($c['credential_url'])): ?>
                                <a href="<?= e($c['credential_url']) ?>" target="_blank" rel="noopener noreferrer"
                                   class="font-mono text-[11px] text-emerald hover:underline">
                                    Lihat Kredensial &nearr;
                                </a>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3.5 text-muted"><?= e($c['issuer']) ?></td>
                        <td class="px-5 py-3.5 font-mono text-xs text-muted"><?= (int) $c['year'] ?></td>
                        <td class="px-5 py-3.5 text-right">
                            <form method="POST" action="manage_certs.php" class="inline" onsubmit="return confirm('Hapus sertifikasi ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button type="submit"
                                        class="rounded-full border border-red-200 px-3 py-1 font-mono text-xs text-red-700 hover:bg-red-50">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>
