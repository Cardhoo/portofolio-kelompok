<?php
/**
 * admin/manage_projects.php
 * ---------------------------------------------------------------
 * CRUD Project Tim (member_id NULL) & Project Individual.
 * Mendukung validasi URL (http/https) dan upload thumbnail opsional.
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/layout.php';

$pdo       = db();
$uploadDir = __DIR__ . '/../uploads/projects';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'save');

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT thumbnail FROM projects WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if ($row) {
            if (!empty($row['thumbnail']) && is_file($uploadDir . '/' . $row['thumbnail'])) {
                @unlink($uploadDir . '/' . $row['thumbnail']);
            }
            $del = $pdo->prepare('DELETE FROM projects WHERE id = :id');
            $del->execute([':id' => $id]);
            flash_set('success', 'Project berhasil dihapus.');
        } else {
            flash_set('error', 'Project tidak ditemukan.');
        }

        header('Location: manage_projects.php');
        exit;
    }

    $id          = (int) ($_POST['id'] ?? 0);
    $memberIdRaw = trim((string) ($_POST['member_id'] ?? ''));
    $memberId    = $memberIdRaw === '' ? null : (int) $memberIdRaw;
    $title       = trim((string) ($_POST['title'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $techStack   = trim((string) ($_POST['tech_stack'] ?? ''));
    $linkType    = (string) ($_POST['link_type'] ?? 'GitHub');
    $projectUrl  = trim((string) ($_POST['project_url'] ?? ''));
    $sortOrder   = max(0, (int) ($_POST['sort_order'] ?? 0));

    $allowedTypes = ['Web', 'GitHub', 'Tools'];

    if ($title === '' || $description === '' || $techStack === '') {
        flash_set('error', 'Judul, deskripsi, dan tech stack wajib diisi.');
    } elseif (!in_array($linkType, $allowedTypes, true)) {
        flash_set('error', 'Tipe link tidak valid.');
    } elseif (!valid_url($projectUrl)) {
        flash_set('error', 'URL Project tidak valid. Harus diawali http:// atau https://.');
    } else {
        $existingThumb = null;
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT thumbnail FROM projects WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $id]);
            $existing = $stmt->fetch();
            if (!$existing) {
                flash_set('error', 'Project tidak ditemukan.');
                header('Location: manage_projects.php');
                exit;
            }
            $existingThumb = $existing['thumbnail'];
        }

        $thumbName = $existingThumb;
        if (isset($_FILES['thumbnail']) && ($_FILES['thumbnail']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploaded = upload_image($_FILES['thumbnail'], $uploadDir);
            if ($uploaded === null) {
                flash_set('error', 'Upload thumbnail gagal (JPG/PNG/WEBP, maks 2MB).');
                header('Location: manage_projects.php' . ($id > 0 ? '?edit=' . $id : ''));
                exit;
            }
            if (!empty($existingThumb) && is_file($uploadDir . '/' . $existingThumb)) {
                @unlink($uploadDir . '/' . $existingThumb);
            }
            $thumbName = $uploaded;
        }

        if ($id > 0) {
            $upd = $pdo->prepare(
                'UPDATE projects
                    SET member_id = :member_id,
                        title = :title,
                        description = :description,
                        tech_stack = :tech_stack,
                        link_type = :link_type,
                        project_url = :project_url,
                        thumbnail = :thumbnail,
                        sort_order = :sort_order
                  WHERE id = :id'
            );
            $upd->execute([
                ':member_id'   => $memberId,
                ':title'       => $title,
                ':description' => $description,
                ':tech_stack'  => $techStack,
                ':link_type'   => $linkType,
                ':project_url' => $projectUrl,
                ':thumbnail'   => $thumbName,
                ':sort_order'  => $sortOrder,
                ':id'          => $id,
            ]);
            flash_set('success', 'Project "' . $title . '" berhasil diperbarui.');
        } else {
            $ins = $pdo->prepare(
                'INSERT INTO projects (member_id, title, description, tech_stack, link_type, project_url, thumbnail, sort_order)
                 VALUES (:member_id, :title, :description, :tech_stack, :link_type, :project_url, :thumbnail, :sort_order)'
            );
            $ins->execute([
                ':member_id'   => $memberId,
                ':title'       => $title,
                ':description' => $description,
                ':tech_stack'  => $techStack,
                ':link_type'   => $linkType,
                ':project_url' => $projectUrl,
                ':thumbnail'   => $thumbName,
                ':sort_order'  => $sortOrder,
            ]);
            flash_set('success', 'Project "' . $title . '" berhasil ditambahkan.');
        }

        header('Location: manage_projects.php');
        exit;
    }

    header('Location: manage_projects.php' . ($id > 0 ? '?edit=' . $id : ''));
    exit;
}

$members  = $pdo->query('SELECT id, name FROM members ORDER BY sort_order ASC, id ASC')->fetchAll();
$projects = $pdo->query(
    'SELECT p.*, m.name AS owner_name
       FROM projects p
       LEFT JOIN members m ON m.id = p.member_id
      ORDER BY (p.member_id IS NULL) DESC, p.sort_order ASC, p.id DESC'
)->fetchAll();

$editId      = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editProject = null;
foreach ($projects as $p) {
    if ((int) $p['id'] === $editId) {
        $editProject = $p;
        break;
    }
}

admin_header('Kelola Project', 'projects');
?>

<div class="mb-6">
    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Showcase</p>
    <h1 class="mt-1 font-display text-2xl font-bold tracking-tight">Kelola Project Tim &amp; Individual</h1>
</div>

<section class="mb-8 rounded-3xl border border-line bg-white p-6">
    <div class="mb-5 flex items-center justify-between">
        <h2 class="font-display text-lg font-semibold">
            <?= $editProject ? 'Edit Project: ' . e($editProject['title']) : 'Tambah Project Baru' ?>
        </h2>
        <?php if ($editProject): ?>
            <a href="manage_projects.php" class="font-mono text-xs text-muted hover:text-ink">Batal Edit &times;</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="manage_projects.php" enctype="multipart/form-data" class="grid gap-4 md:grid-cols-2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int) ($editProject['id'] ?? 0) ?>">

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Pemilik Project</label>
            <select name="member_id"
                    class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                <option value="">Project Tim (Semua Anggota)</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['id'] ?>"
                        <?= isset($editProject['member_id']) && (int) $editProject['member_id'] === (int) $m['id'] ? 'selected' : '' ?>>
                        <?= e(person_name($m['name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Judul Project *</label>
            <input type="text" name="title" required value="<?= e($editProject['title'] ?? '') ?>"
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Tipe Link *</label>
            <select name="link_type"
                    class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                <?php foreach (['GitHub', 'Web', 'Tools'] as $type): ?>
                    <option value="<?= e($type) ?>" <?= ($editProject['link_type'] ?? 'GitHub') === $type ? 'selected' : '' ?>>
                        <?= e($type) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">URL Tujuan (http/https) *</label>
            <input type="url" name="project_url" required value="<?= e($editProject['project_url'] ?? '') ?>" placeholder="https://github.com/..."
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
        </div>

        <div>
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Tech Stack *</label>
            <input type="text" name="tech_stack" required value="<?= e($editProject['tech_stack'] ?? '') ?>" placeholder="PHP, MySQL, Tailwind CSS"
                   class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Urutan</label>
                <input type="number" name="sort_order" min="0" value="<?= (int) ($editProject['sort_order'] ?? 0) ?>"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
            </div>
            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Thumbnail (Opsional)</label>
                <input type="file" name="thumbnail" accept=".jpg,.jpeg,.png,.webp"
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-2 py-1.5 text-xs">
            </div>
        </div>

        <div class="md:col-span-2">
            <label class="block font-mono text-xs uppercase tracking-wider text-muted">Deskripsi Singkat *</label>
            <textarea name="description" rows="3" required
                      class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none"><?= e($editProject['description'] ?? '') ?></textarea>
        </div>

        <div class="md:col-span-2 flex justify-end gap-3 pt-1">
            <button type="submit" class="rounded-full bg-ink px-6 py-2 text-sm font-medium text-alabaster hover:bg-emerald">
                <?= $editProject ? 'Simpan Perubahan' : 'Tambah Project' ?>
            </button>
        </div>
    </form>
</section>

<div class="overflow-hidden rounded-3xl border border-line bg-white">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-alabaster font-mono text-[11px] uppercase tracking-wider text-muted">
                <tr>
                    <th class="px-5 py-3.5">Project</th>
                    <th class="px-5 py-3.5">Pemilik</th>
                    <th class="px-5 py-3.5">Tipe</th>
                    <th class="px-5 py-3.5">Tech Stack</th>
                    <th class="px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                <?php foreach ($projects as $p): ?>
                    <tr class="hover:bg-alabaster/60">
                        <td class="px-5 py-4">
                            <p class="font-display font-semibold text-ink"><?= e($p['title']) ?></p>
                            <a href="<?= e($p['project_url']) ?>" target="_blank" rel="noopener noreferrer"
                               class="font-mono text-[11px] text-emerald hover:underline">
                                <?= e($p['project_url']) ?>
                            </a>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs text-muted">
                            <?= e($p['member_id'] === null ? 'Project Tim' : person_name($p['owner_name'] ?? '-')) ?>
                        </td>
                        <td class="px-5 py-4">
                            <span class="rounded-full border px-2.5 py-0.5 font-mono text-[10px] uppercase <?= e(badge_class($p['link_type'])) ?>">
                                <?= e($p['link_type']) ?>
                            </span>
                        </td>
                        <td class="px-5 py-4 font-mono text-xs text-muted"><?= e($p['tech_stack']) ?></td>
                        <td class="px-5 py-4 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="manage_projects.php?edit=<?= (int) $p['id'] ?>"
                                   class="rounded-full border border-line px-3 py-1 font-mono text-xs text-ink hover:border-emerald hover:text-emerald">
                                    Edit
                                </a>
                                <form method="POST" action="manage_projects.php" onsubmit="return confirm('Hapus project ini?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                    <button type="submit"
                                            class="rounded-full border border-red-200 px-3 py-1 font-mono text-xs text-red-700 hover:bg-red-50">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>
