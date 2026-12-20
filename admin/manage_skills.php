<?php
/**
 * admin/manage_skills.php
 * ---------------------------------------------------------------
 * Tambah dan hapus skill per anggota kelompok.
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
        $del = $pdo->prepare('DELETE FROM skills WHERE id = :id');
        $del->execute([':id' => $id]);
        flash_set('success', 'Skill berhasil dihapus.');
        header('Location: manage_skills.php');
        exit;
    }

    $memberId = (int) ($_POST['member_id'] ?? 0);
    $name     = trim((string) ($_POST['name'] ?? ''));
    $level    = (string) ($_POST['level'] ?? 'Menengah');
    $category = trim((string) ($_POST['category'] ?? 'Bahasa Pemrograman'));

    $allowedLevels = ['Pemula', 'Menengah', 'Mahir'];

    if ($memberId <= 0 || $name === '' || $category === '') {
        flash_set('error', 'Anggota, nama skill, dan kategori wajib diisi.');
    } elseif (!in_array($level, $allowedLevels, true)) {
        flash_set('error', 'Level skill tidak valid.');
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO skills (member_id, name, level, category)
             VALUES (:member_id, :name, :level, :category)'
        );
        $ins->execute([
            ':member_id' => $memberId,
            ':name'      => $name,
            ':level'     => $level,
            ':category'  => $category,
        ]);
        flash_set('success', 'Skill "' . $name . '" berhasil ditambahkan.');
    }

    header('Location: manage_skills.php');
    exit;
}

$members = $pdo->query('SELECT id, name FROM members ORDER BY sort_order ASC, id ASC')->fetchAll();
$skills  = $pdo->query(
    'SELECT s.*, m.name AS member_name
       FROM skills s
       JOIN members m ON m.id = s.member_id
      ORDER BY m.sort_order ASC, s.category ASC, s.name ASC'
)->fetchAll();

admin_header('Kelola Skill', 'skills');
?>

<div class="mb-6">
    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Kompetensi</p>
    <h1 class="mt-1 font-display text-2xl font-bold tracking-tight">Kelola Skill Anggota</h1>
</div>

<section class="mb-8 rounded-3xl border border-line bg-white p-6">
    <h2 class="mb-4 font-display text-lg font-semibold">Tambah Skill Baru</h2>
    <form method="POST" action="manage_skills.php" class="grid gap-4 md:grid-cols-4">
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
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Nama Skill *</label>
            <input type="text" name="name" required placeholder="PHP, Laravel, Figma..."
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Level *</label>
            <select name="level"
                    class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                <option value="Pemula">Pemula</option>
                <option value="Menengah" selected>Menengah</option>
                <option value="Mahir">Mahir</option>
            </select>
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Kategori *</label>
            <input type="text" name="category" required value="Bahasa Pemrograman"
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
        </div>

        <div class="md:col-span-4 flex justify-end">
            <button type="submit" class="rounded-full bg-ink px-6 py-2 text-sm font-medium text-alabaster hover:bg-emerald">
                Tambah Skill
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
                    <th class="px-5 py-3.5">Skill</th>
                    <th class="px-5 py-3.5">Kategori</th>
                    <th class="px-5 py-3.5">Level</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($skills as $s): ?>
                    <tr class="hover:bg-alabaster/60">
                        <td class="px-5 py-3.5 font-medium text-ink"><?= e($s['member_name']) ?></td>
                        <td class="px-5 py-3.5 font-display font-semibold text-ink"><?= e($s['name']) ?></td>
                        <td class="px-5 py-3.5 font-mono text-xs text-muted"><?= e($s['category']) ?></td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full border border-line bg-sand px-2.5 py-0.5 font-mono text-[10px] uppercase text-ink">
                                <?= e($s['level']) ?>
                            </span>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <form method="POST" action="manage_skills.php" class="inline" onsubmit="return confirm('Hapus skill ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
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
