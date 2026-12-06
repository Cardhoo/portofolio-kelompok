<?php
/**
 * admin/manage_journey_tools.php
 * ---------------------------------------------------------------
 * Kelola milestone perjalanan tim (tabel milestones) dan
 * daftar software/tools tim (tabel team_tools).
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/layout.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_milestone') {
        $date  = trim((string) ($_POST['milestone_date'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $desc  = trim((string) ($_POST['description'] ?? ''));

        if ($date === '' || $title === '' || $desc === '') {
            flash_set('error', 'Tanggal, judul, dan deskripsi milestone wajib diisi.');
        } else {
            $ins = $pdo->prepare('INSERT INTO milestones (milestone_date, title, description) VALUES (:d, :t, :desc)');
            $ins->execute([':d' => $date, ':t' => $title, ':desc' => $desc]);
            flash_set('success', 'Milestone "' . $title . '" berhasil ditambahkan.');
        }
    } elseif ($action === 'delete_milestone') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM milestones WHERE id = :id')->execute([':id' => $id]);
        flash_set('success', 'Milestone berhasil dihapus.');
    } elseif ($action === 'add_tool') {
        $name     = trim((string) ($_POST['name'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $note     = trim((string) ($_POST['note'] ?? ''));

        if ($name === '' || $category === '') {
            flash_set('error', 'Nama tool dan kategori wajib diisi.');
        } else {
            $ins = $pdo->prepare('INSERT INTO team_tools (name, category, note) VALUES (:n, :c, :note)');
            $ins->execute([':n' => $name, ':c' => $category, ':note' => $note !== '' ? $note : null]);
            flash_set('success', 'Tool "' . $name . '" berhasil ditambahkan.');
        }
    } elseif ($action === 'delete_tool') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM team_tools WHERE id = :id')->execute([':id' => $id]);
        flash_set('success', 'Tool berhasil dihapus.');
    }

    header('Location: manage_journey_tools.php');
    exit;
}

$milestones = $pdo->query('SELECT * FROM milestones ORDER BY milestone_date ASC, id ASC')->fetchAll();
$tools      = $pdo->query('SELECT * FROM team_tools ORDER BY category ASC, name ASC')->fetchAll();

admin_header('Perjalanan & Tools', 'journey_tools');
?>

<div class="mb-6">
    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Konten Halaman</p>
    <h1 class="mt-1 font-display text-2xl font-bold tracking-tight">Kelola Perjalanan Tim &amp; Tools</h1>
</div>

<div class="grid gap-8 lg:grid-cols-2">
    <!-- KOLOM KIRI: MILESTONES -->
    <section class="space-y-6">
        <div class="rounded-3xl border border-line bg-white p-6">
            <h2 class="mb-4 font-display text-lg font-semibold">Tambah Milestone Perjalanan</h2>
            <form method="POST" action="manage_journey_tools.php" class="space-y-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_milestone">

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block font-mono text-xs uppercase tracking-wider text-muted">Tanggal *</label>
                        <input type="date" name="milestone_date" required value="<?= date('Y-m-d') ?>"
                               class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-mono text-xs uppercase tracking-wider text-muted">Judul Fase *</label>
                        <input type="text" name="title" required placeholder="Sprint Integrasi API"
                               class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block font-mono text-xs uppercase tracking-wider text-muted">Deskripsi *</label>
                    <textarea name="description" rows="2" required
                              class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none"></textarea>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-full bg-ink px-5 py-2 text-sm font-medium text-alabaster hover:bg-emerald">
                        Tambah Milestone
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-3xl border border-line bg-white p-6">
            <h3 class="mb-4 font-display text-base font-semibold">Daftar Milestone (<?= count($milestones) ?>)</h3>
            <div class="space-y-3">
                <?php foreach ($milestones as $ms): ?>
                    <div class="flex items-start justify-between gap-3 rounded-2xl border border-line bg-alabaster p-4">
                        <div>
                            <span class="font-mono text-[11px] text-emerald"><?= e(format_tanggal($ms['milestone_date'])) ?></span>
                            <h4 class="font-display text-sm font-semibold text-ink"><?= e($ms['title']) ?></h4>
                            <p class="mt-1 text-xs leading-relaxed text-muted"><?= e($ms['description']) ?></p>
                        </div>
                        <form method="POST" action="manage_journey_tools.php" onsubmit="return confirm('Hapus milestone ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_milestone">
                            <input type="hidden" name="id" value="<?= (int) $ms['id'] ?>">
                            <button type="submit" class="rounded-full border border-red-200 px-2.5 py-1 font-mono text-[11px] text-red-700 hover:bg-red-50">
                                Hapus
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- KOLOM KANAN: TEAM TOOLS -->
    <section class="space-y-6">
        <div class="rounded-3xl border border-line bg-white p-6">
            <h2 class="mb-4 font-display text-lg font-semibold">Tambah Tool / Software Tim</h2>
            <form method="POST" action="manage_journey_tools.php" class="space-y-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_tool">

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block font-mono text-xs uppercase tracking-wider text-muted">Nama Tool *</label>
                        <input type="text" name="name" required placeholder="Laragon, VS Code, Figma..."
                               class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-mono text-xs uppercase tracking-wider text-muted">Kategori *</label>
                        <input type="text" name="category" required placeholder="Tools, Database, Kolaborasi..."
                               class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block font-mono text-xs uppercase tracking-wider text-muted">Catatan Singkat</label>
                    <input type="text" name="note" placeholder="Kegunaan di dalam proyek..."
                           class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-full bg-ink px-5 py-2 text-sm font-medium text-alabaster hover:bg-emerald">
                        Tambah Tool
                    </button>
                </div>
            </form>
        </div>

        <div class="rounded-3xl border border-line bg-white p-6">
            <h3 class="mb-4 font-display text-base font-semibold">Daftar Tools Tim (<?= count($tools) ?>)</h3>
            <div class="space-y-2.5">
                <?php foreach ($tools as $tool): ?>
                    <div class="flex items-center justify-between gap-3 rounded-2xl border border-line bg-alabaster px-4 py-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-display text-sm font-semibold text-ink"><?= e($tool['name']) ?></span>
                                <span class="rounded-full border border-line bg-white px-2 py-0.5 font-mono text-[10px] text-emerald">
                                    <?= e($tool['category']) ?>
                                </span>
                            </div>
                            <?php if (!empty($tool['note'])): ?>
                                <p class="mt-0.5 text-xs text-muted"><?= e($tool['note']) ?></p>
                            <?php endif; ?>
                        </div>
                        <form method="POST" action="manage_journey_tools.php" onsubmit="return confirm('Hapus tool ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_tool">
                            <input type="hidden" name="id" value="<?= (int) $tool['id'] ?>">
                            <button type="submit" class="rounded-full border border-red-200 px-2.5 py-1 font-mono text-[11px] text-red-700 hover:bg-red-50">
                                Hapus
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>

<?php admin_footer(); ?>
