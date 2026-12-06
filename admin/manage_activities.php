<?php
/**
 * admin/manage_activities.php
 * ---------------------------------------------------------------
 * Upload foto kegiatan kelompok baru dan hapus foto beserta
 * file fisiknya di folder uploads/activities/.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/layout.php';

$pdo       = db();
$uploadDir = __DIR__ . '/../uploads/activities';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'add');

    if ($action === 'delete') {
        $id   = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT image FROM activities WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row) {
            if (!empty($row['image']) && is_file($uploadDir . '/' . $row['image'])) {
                @unlink($uploadDir . '/' . $row['image']);
            }
            $del = $pdo->prepare('DELETE FROM activities WHERE id = :id');
            $del->execute([':id' => $id]);
            flash_set('success', 'Foto kegiatan berhasil dihapus.');
        } else {
            flash_set('error', 'Data kegiatan tidak ditemukan.');
        }

        header('Location: manage_activities.php');
        exit;
    }

    $title        = trim((string) ($_POST['title'] ?? ''));
    $activityDate = trim((string) ($_POST['activity_date'] ?? ''));
    $description  = trim((string) ($_POST['description'] ?? ''));

    if ($title === '' || $activityDate === '' || $description === '') {
        flash_set('error', 'Judul, tanggal, dan deskripsi kegiatan wajib diisi.');
    } elseif (!isset($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        flash_set('error', 'File foto kegiatan wajib dipilih.');
    } else {
        $imageName = upload_image($_FILES['image'], $uploadDir);
        if ($imageName === null) {
            flash_set('error', 'Upload foto gagal. Gunakan JPG/PNG/WEBP dengan ukuran maksimal 2 MB.');
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO activities (title, activity_date, description, image)
                 VALUES (:title, :activity_date, :description, :image)'
            );
            $ins->execute([
                ':title'         => $title,
                ':activity_date' => $activityDate,
                ':description'   => $description,
                ':image'         => $imageName,
            ]);
            flash_set('success', 'Foto kegiatan "' . $title . '" berhasil diunggah.');
        }
    }

    header('Location: manage_activities.php');
    exit;
}

$activities = $pdo->query('SELECT * FROM activities ORDER BY activity_date DESC, id DESC')->fetchAll();

admin_header('Kelola Galeri Kegiatan', 'activities');
?>

<div class="mb-6">
    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Dokumentasi</p>
    <h1 class="mt-1 font-display text-2xl font-bold tracking-tight">Kelola Foto Kegiatan Tim</h1>
</div>

<section class="mb-8 rounded-3xl border border-line bg-white p-6">
    <h2 class="mb-4 font-display text-lg font-semibold">Unggah Foto Kegiatan Baru</h2>
    <form method="POST" action="manage_activities.php" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Judul Kegiatan *</label>
            <input type="text" name="title" required placeholder="Diskusi Sprint & Perancangan DB"
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Tanggal Kegiatan *</label>
            <input type="date" name="activity_date" required value="<?= date('Y-m-d') ?>"
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">File Foto (JPG/PNG/WEBP, maks 2MB) *</label>
            <input type="file" name="image" required accept=".jpg,.jpeg,.png,.webp"
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3 py-1.5 text-sm">
        </div>

        <div class="md:col-span-3">
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Deskripsi Singkat *</label>
            <textarea name="description" rows="2" required placeholder="Catatan singkat mengenai kegiatan kelompok..."
                      class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none"></textarea>
        </div>

        <div class="md:col-span-3 flex justify-end">
            <button type="submit" class="rounded-full bg-ink px-6 py-2 text-sm font-medium text-alabaster hover:bg-emerald">
                Unggah Foto
            </button>
        </div>
    </form>
</section>

<?php if (empty($activities)): ?>
    <div class="rounded-3xl border border-dashed border-line bg-white p-10 text-center text-sm text-muted">
        Belum ada foto kegiatan yang diunggah.
    </div>
<?php else: ?>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($activities as $act): ?>
            <div class="flex flex-col justify-between overflow-hidden rounded-3xl border border-line bg-white">
                <div>
                    <div class="aspect-[4/3] w-full bg-sand">
                        <img src="<?= e(base_url('uploads/activities/' . $act['image'])) ?>"
                             alt="<?= e($act['title']) ?>"
                             class="h-full w-full object-cover">
                    </div>
                    <div class="p-4">
                        <p class="font-mono text-[11px] text-emerald"><?= e(format_tanggal($act['activity_date'])) ?></p>
                        <h3 class="mt-1 font-display text-base font-semibold text-ink"><?= e($act['title']) ?></h3>
                        <p class="mt-1 text-xs leading-relaxed text-muted"><?= e($act['description']) ?></p>
                    </div>
                </div>
                <div class="border-t border-line px-4 py-3 text-right">
                    <form method="POST" action="manage_activities.php" class="inline" onsubmit="return confirm('Hapus foto kegiatan ini beserta file fisiknya?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $act['id'] ?>">
                        <button type="submit"
                                class="rounded-full border border-red-200 px-3 py-1 font-mono text-xs text-red-700 hover:bg-red-50">
                            Hapus Foto
                        </button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php admin_footer(); ?>
