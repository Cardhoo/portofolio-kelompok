<?php
/**
 * admin/manage_members.php
 * ---------------------------------------------------------------
 * Kelola data 4 anggota kelompok: nama, role, bio, status,
 * github_username, link sosial, dan upload/ganti foto profil.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/layout.php';

$pdo       = db();
$uploadDir = __DIR__ . '/../uploads/members';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id             = (int) ($_POST['id'] ?? 0);
    $name           = trim((string) ($_POST['name'] ?? ''));
    $role           = trim((string) ($_POST['role'] ?? ''));
    $bio            = trim((string) ($_POST['bio'] ?? ''));
    $jobDesc        = trim((string) ($_POST['job_desc'] ?? ''));
    $kesanPesan     = trim((string) ($_POST['kesan_pesan'] ?? ''));
    $status         = (string) ($_POST['status'] ?? 'Mahasiswa');
    $githubUsername = trim((string) ($_POST['github_username'] ?? ''));
    $githubUrl      = trim((string) ($_POST['github_url'] ?? ''));
    $linkedinUrl    = trim((string) ($_POST['linkedin_url'] ?? ''));
    $email          = trim((string) ($_POST['email'] ?? ''));

    $allowedStatus = ['Mahasiswa', 'Bekerja', 'Freelance'];

    $stmt = $pdo->prepare('SELECT id, photo FROM members WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $existing = $stmt->fetch();

    if (!$existing) {
        flash_set('error', 'Anggota tidak ditemukan.');
    } elseif ($name === '' || $role === '' || $bio === '') {
        flash_set('error', 'Nama, role, dan bio wajib diisi.');
    } elseif (!in_array($status, $allowedStatus, true)) {
        flash_set('error', 'Status tidak valid.');
    } elseif ($githubUsername !== '' && !preg_match('/^[a-zA-Z0-9-]{1,39}$/', $githubUsername)) {
        flash_set('error', 'Username GitHub hanya boleh huruf, angka, dan tanda hubung.');
    } elseif ($githubUrl !== '' && !valid_url($githubUrl)) {
        flash_set('error', 'URL GitHub harus diawali http:// atau https://.');
    } elseif ($linkedinUrl !== '' && !valid_url($linkedinUrl)) {
        flash_set('error', 'URL LinkedIn harus diawali http:// atau https://.');
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash_set('error', 'Format email tidak valid.');
    } else {
        $photoName = $existing['photo'];

        if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploaded = upload_image($_FILES['photo'], $uploadDir);
            if ($uploaded === null) {
                flash_set('error', 'Upload foto gagal. Pastikan format JPG/PNG/WEBP dan ukuran maksimal 2 MB.');
                header('Location: manage_members.php?edit=' . $id);
                exit;
            }
            if (!empty($existing['photo'])) {
                $oldFile = $uploadDir . '/' . $existing['photo'];
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $photoName = $uploaded;
        }

        $upd = $pdo->prepare(
            'UPDATE members
                SET name = :name,
                    role = :role,
                    bio = :bio,
                    job_desc = :job_desc,
                    kesan_pesan = :kesan_pesan,
                    photo = :photo,
                    status = :status,
                    github_username = :gh_user,
                    github_url = :gh_url,
                    linkedin_url = :li_url,
                    email = :email
              WHERE id = :id'
        );
        $upd->execute([
            ':name'        => person_name($name),
            ':role'        => $role,
            ':bio'         => $bio,
            ':job_desc'    => $jobDesc !== '' ? $jobDesc : null,
            ':kesan_pesan' => $kesanPesan !== '' ? $kesanPesan : null,
            ':photo'       => $photoName,
            ':status'      => $status,
            ':gh_user'     => $githubUsername !== '' ? $githubUsername : null,
            ':gh_url'      => $githubUrl !== '' ? $githubUrl : null,
            ':li_url'      => $linkedinUrl !== '' ? $linkedinUrl : null,
            ':email'       => $email !== '' ? $email : null,
            ':id'          => $id,
        ]);

        flash_set('success', 'Data anggota "' . $name . '" berhasil diperbarui.');
        header('Location: manage_members.php');
        exit;
    }

    header('Location: manage_members.php?edit=' . $id);
    exit;
}

$members = $pdo->query('SELECT * FROM members ORDER BY sort_order ASC, id ASC')->fetchAll();

$editId     = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editMember = null;
foreach ($members as $m) {
    if ((int) $m['id'] === $editId) {
        $editMember = $m;
        break;
    }
}

admin_header('Kelola Anggota', 'members');
?>

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <p class="font-mono text-xs uppercase tracking-widest text-emerald">Confused man</p>
        <h1 class="mt-1 font-display text-2xl font-bold tracking-tight">Kelola Anggota</h1>
    </div>
</div>

<?php if ($editMember): ?>
    <section class="mb-8 rounded-3xl border border-line bg-white p-6">
        <div class="mb-5 flex items-center justify-between">
            <h2 class="font-display text-lg font-semibold">Edit Anggota: <?= e(person_name($editMember['name'])) ?></h2>
            <a href="manage_members.php" class="font-mono text-xs text-muted hover:text-ink">Batal &times;</a>
        </div>

        <form method="POST" action="manage_members.php" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $editMember['id'] ?>">

            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Nama Lengkap *</label>
                <input type="text" name="name" required value="<?= e($editMember['name']) ?>"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Role / Peran *</label>
                <input type="text" name="role" required value="<?= e($editMember['role']) ?>"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Status *</label>
                <select name="status"
                        class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                    <?php foreach (['Mahasiswa', 'Bekerja', 'Freelance'] as $st): ?>
                        <option value="<?= e($st) ?>" <?= $editMember['status'] === $st ? 'selected' : '' ?>>
                            <?= e($st) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">GitHub Username</label>
                <input type="text" name="github_username" value="<?= e($editMember['github_username']) ?>" placeholder="contoh: torvalds"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 font-mono text-sm focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">URL GitHub</label>
                <input type="url" name="github_url" value="<?= e($editMember['github_url']) ?>" placeholder="https://github.com/..."
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">URL LinkedIn</label>
                <input type="url" name="linkedin_url" value="<?= e($editMember['linkedin_url']) ?>" placeholder="https://www.linkedin.com/in/..."
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Email</label>
                <input type="email" name="email" value="<?= e($editMember['email']) ?>"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Foto Profil (JPG/PNG/WEBP, maks 2MB)</label>
                <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3 py-1.5 text-sm">
                <?php if (!empty($editMember['photo']) && is_file($uploadDir . '/' . $editMember['photo'])): ?>
                    <p class="mt-1 font-mono text-[11px] text-muted">Foto saat ini: <?= e($editMember['photo']) ?></p>
                <?php endif; ?>
            </div>

            <div class="md:col-span-2">
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Bio Singkat *</label>
                <textarea name="bio" rows="3" required
                          class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none"><?= e($editMember['bio']) ?></textarea>
            </div>

            <div class="md:col-span-2">
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Job Desk (satu baris = satu poin)</label>
                <textarea name="job_desc" rows="4" placeholder="Merancang struktur tabel database MySQL...&#10;Membangun koneksi PDO singleton..."
                          class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 font-mono text-xs leading-relaxed focus:border-emerald focus:bg-white focus:outline-none"><?= e($editMember['job_desc'] ?? '') ?></textarea>
                <p class="mt-1 font-mono text-[10px] text-muted">Tampil sebagai daftar poin pada halaman profil anggota.</p>
            </div>

            <div class="md:col-span-2">
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Kesan &amp; Pesan</label>
                <textarea name="kesan_pesan" rows="2" placeholder="Kesan dan pesan untuk teman tim atau pembaca..."
                          class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none"><?= e($editMember['kesan_pesan'] ?? '') ?></textarea>
            </div>

            <div class="md:col-span-2 flex justify-end gap-3 pt-2">
                <a href="manage_members.php" class="rounded-full border border-line px-5 py-2 text-sm text-muted hover:text-ink">Batal</a>
                <button type="submit" class="rounded-full bg-ink px-6 py-2 text-sm font-medium text-alabaster hover:bg-emerald">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </section>
<?php endif; ?>

<div class="grid gap-5 sm:grid-cols-2">
    <?php foreach ($members as $m): ?>
        <?php $hasPhoto = !empty($m['photo']) && is_file($uploadDir . '/' . $m['photo']); ?>
        <div class="flex flex-col justify-between rounded-3xl border border-line bg-white p-5">
            <div class="flex items-start gap-4">
                <?php if ($hasPhoto): ?>
                    <img src="<?= e(base_url('uploads/members/' . $m['photo'])) ?>"
                         alt="<?= e(person_name($m['name'])) ?>"
                         class="h-16 w-16 shrink-0 rounded-2xl border border-line object-cover">
                <?php else: ?>
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-sand font-display text-lg font-bold text-emerald">
                        <?= e(initials($m['name'])) ?>
                    </div>
                <?php endif; ?>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-display text-base font-semibold text-ink"><?= e(person_name($m['name'])) ?></h3>
                        <span class="rounded-full border px-2 py-0.5 font-mono text-[10px] uppercase <?= e(status_class($m['status'])) ?>">
                            <?= e($m['status']) ?>
                        </span>
                    </div>
                    <p class="text-sm text-muted"><?= e($m['role']) ?></p>
                    <p class="mt-1 font-mono text-xs text-muted">
                        GitHub: <?= e($m['github_username'] ?: '-') ?>
                    </p>
                </div>
            </div>

            <p class="mt-3 line-clamp-2 text-sm text-muted"><?= e($m['bio']) ?></p>

            <div class="mt-4 flex justify-end border-t border-line pt-3">
                <a href="manage_members.php?edit=<?= (int) $m['id'] ?>"
                   class="rounded-full border border-line px-4 py-1.5 font-mono text-xs text-ink transition-colors hover:border-emerald hover:text-emerald">
                    Edit Anggota
                </a>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php admin_footer(); ?>
