<?php
/**
 * admin/manage_discord.php
 * ---------------------------------------------------------------
 * Pengaturan Live Chat CS, Lanyard Online Status, & Notifikasi Discord:
 *   1. Webhook URL untuk notifikasi masuk ke channel tim
 *   2. 4 Discord User ID untuk deteksi jumlah anggota online via Lanyard
 *   3. Inbox Live Chat 2-arah untuk membalas pesan pengunjung
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/../config/discord.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? 'save_settings');

    if ($action === 'save_settings') {
        $webhookUrl = trim((string) ($_POST['webhook_url'] ?? ''));
        $lanyardIds = (array) ($_POST['lanyard_ids'] ?? []);

        if ($webhookUrl !== '' && !valid_url($webhookUrl)) {
            flash_set('error', 'Webhook URL tidak valid. Harus diawali https://.');
        } else {
            save_discord_settings($webhookUrl, $lanyardIds);
            // Hapus cache Lanyard agar status langsung diperbarui
            $cacheFile = __DIR__ . '/../cache/lanyard_presence.json';
            if (is_file($cacheFile)) {
                @unlink($cacheFile);
            }
            flash_set('success', 'Pengaturan Webhook & Lanyard ID berhasil disimpan.');
        }
        header('Location: manage_discord.php');
        exit;
    }

    if ($action === 'reply_chat') {
        $token      = trim((string) ($_POST['session_token'] ?? ''));
        $senderName = trim((string) ($_POST['sender_name'] ?? 'Tim Confused man'));
        $replyText  = trim((string) ($_POST['reply_message'] ?? ''));

        if (!preg_match('/^[a-f0-9]{24,64}$/', $token) || $replyText === '') {
            flash_set('error', 'Pesan balasan wajib diisi.');
        } else {
            $metaStmt = $pdo->prepare(
                'SELECT visitor_name, visitor_contact, topic
                   FROM cs_messages
                  WHERE session_token = :token
                  ORDER BY id ASC
                  LIMIT 1'
            );
            $metaStmt->execute([':token' => $token]);
            $meta = $metaStmt->fetch();

            if ($meta) {
                $ins = $pdo->prepare(
                    'INSERT INTO cs_messages (session_token, visitor_name, visitor_contact, topic, sender, sender_name, message)
                     VALUES (:token, :vname, :vcontact, :topic, :sender, :sname, :msg)'
                );
                $ins->execute([
                    ':token'    => $token,
                    ':vname'    => $meta['visitor_name'],
                    ':vcontact' => $meta['visitor_contact'],
                    ':topic'    => $meta['topic'],
                    ':sender'   => 'team',
                    ':sname'    => $senderName !== '' ? $senderName : 'Tim Confused man',
                    ':msg'      => $replyText,
                ]);
                flash_set('success', 'Balasan terkirim ke live chat ' . $meta['visitor_name'] . '.');
            }
        }
        header('Location: manage_discord.php?chat=' . urlencode($token));
        exit;
    }
}

$settings = get_discord_settings();
$members  = $pdo->query('SELECT name FROM members ORDER BY sort_order ASC, id ASC')->fetchAll();

// Daftar sesi live chat pengunjung (urut dari aktivitas terbaru)
$sessions = $pdo->query(
    'SELECT session_token,
            MAX(visitor_name) AS visitor_name,
            MAX(visitor_contact) AS visitor_contact,
            MAX(topic) AS topic,
            COUNT(*) AS msg_count,
            MAX(created_at) AS last_at
       FROM cs_messages
      GROUP BY session_token
      ORDER BY MAX(id) DESC'
)->fetchAll();

$activeToken = trim((string) ($_GET['chat'] ?? ($sessions[0]['session_token'] ?? '')));
$chatThread  = [];
if ($activeToken !== '' && preg_match('/^[a-f0-9]{24,64}$/', $activeToken)) {
    $stmt = $pdo->prepare('SELECT * FROM cs_messages WHERE session_token = :t ORDER BY id ASC');
    $stmt->execute([':t' => $activeToken]);
    $chatThread = $stmt->fetchAll();
}

admin_header('Live Chat & Lanyard', 'discord');
?>

<div class="mb-6">
    <p class="font-mono text-xs uppercase tracking-widest text-emerald">Customer Service</p>
    <h1 class="mt-1 font-display text-2xl font-bold tracking-tight">Live Chat CS, Lanyard &amp; Notifikasi Discord</h1>
    <p class="mt-1 font-body text-sm text-muted">
        Balas pesan pengunjung secara langsung di sini, dan pantau status online ke-4 anggota lewat Lanyard tanpa menampilkan label Discord di halaman publik.
    </p>
</div>

<div class="grid gap-8 lg:grid-cols-12">
    <!-- KIRI: Pengaturan Webhook + 4 Lanyard ID -->
    <section class="rounded-3xl border border-line bg-white p-6 lg:col-span-5">
        <h2 class="mb-4 font-display text-lg font-semibold">Pengaturan Lanyard &amp; Webhook</h2>

        <form method="POST" action="manage_discord.php" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_settings">

            <div>
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">Discord Webhook URL (Notifikasi)</label>
                <input type="url" name="webhook_url" value="<?= e($settings['webhook_url']) ?>"
                       placeholder="https://discord.com/api/webhooks/..."
                       class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3.5 py-2 font-mono text-xs focus:border-emerald focus:bg-white focus:outline-none">
            </div>

            <div class="border-t border-line pt-4">
                <label class="block font-mono text-xs uppercase tracking-wider text-muted">4 Discord User ID (Lanyard Online Check)</label>
                <p class="mt-1 text-xs text-muted">
                    Masukkan User ID Discord ke-4 anggota (pastikan masing-masing akun sudah bergabung di server Lanyard: <code class="font-mono text-ink">discord.gg/lanyard</code>).
                </p>
                <div class="mt-3 space-y-2">
                    <?php for ($i = 0; $i < 4; $i++): ?>
                        <?php $labelName = $members[$i]['name'] ?? ('Anggota ' . ($i + 1)); ?>
                        <div>
                            <span class="block font-mono text-[10px] text-muted"><?= e($labelName) ?></span>
                            <input type="text" name="lanyard_ids[]"
                                   value="<?= e($settings['lanyard_ids'][$i] ?? '') ?>"
                                   placeholder="Contoh: 123456789012345678"
                                   class="mt-0.5 w-full rounded-xl border border-line bg-alabaster px-3 py-1.5 font-mono text-xs focus:border-emerald focus:bg-white focus:outline-none">
                        </div>
                    <?php endfor; ?>
                </div>
            </div>

            <button type="submit" class="w-full rounded-full bg-ink px-5 py-2.5 text-sm font-medium text-alabaster hover:bg-emerald">
                Simpan Pengaturan
            </button>
        </form>
    </section>

    <!-- KANAN: Inbox Live Chat 2-Arah -->
    <section class="rounded-3xl border border-line bg-white p-6 lg:col-span-7">
        <h2 class="mb-4 font-display text-lg font-semibold">Inbox Live Chat (<?= count($sessions) ?> Sesi)</h2>

        <?php if (empty($sessions)): ?>
            <p class="text-sm text-muted">Belum ada percakapan live chat dari pengunjung.</p>
        <?php else: ?>
            <div class="mb-4 flex flex-wrap gap-2">
                <?php foreach ($sessions as $s): ?>
                    <?php $isSel = ($s['session_token'] === $activeToken); ?>
                    <a href="manage_discord.php?chat=<?= e($s['session_token']) ?>"
                       class="rounded-2xl border px-3.5 py-2 text-xs transition-colors <?= $isSel ? 'border-emerald bg-emerald/10 text-ink' : 'border-line bg-alabaster text-muted hover:text-ink' ?>">
                        <span class="font-semibold"><?= e($s['visitor_name']) ?></span>
                        <span class="ml-1 font-mono text-[10px]">(<?= (int) $s['msg_count'] ?>)</span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($chatThread)): ?>
                <div class="mb-4 rounded-2xl border border-line bg-alabaster px-4 py-2.5 font-mono text-xs text-muted">
                    Kontak: <strong class="text-ink"><?= e($chatThread[0]['visitor_contact']) ?></strong>
                    &middot; Topik: <strong class="text-emerald"><?= e($chatThread[0]['topic']) ?></strong>
                </div>

                <div class="mb-4 max-h-72 space-y-2.5 overflow-y-auto rounded-2xl border border-line bg-alabaster/60 p-4">
                    <?php foreach ($chatThread as $msg): ?>
                        <?php $isTeam = $msg['sender'] === 'team'; ?>
                        <div class="flex flex-col <?= $isTeam ? 'items-end' : 'items-start' ?>">
                            <span class="mb-1 font-mono text-[10px] text-muted">
                                <?= e($msg['sender_name']) ?>
                            </span>
                            <div class="max-w-[82%] rounded-2xl px-3.5 py-2 text-sm <?= $isTeam ? 'bg-ink text-alabaster' : 'border border-line bg-white text-ink' ?>">
                                <?= nl2br(e($msg['message'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form method="POST" action="manage_discord.php" class="space-y-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reply_chat">
                    <input type="hidden" name="session_token" value="<?= e($activeToken) ?>">

                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="block font-mono text-[10px] uppercase tracking-wider text-muted">Balas Sebagai</label>
                            <select name="sender_name"
                                    class="mt-1 w-full rounded-xl border border-line bg-alabaster px-3 py-2 text-xs focus:border-emerald focus:bg-white focus:outline-none">
                                <?php foreach ($members as $m): ?>
                                    <option value="<?= e($m['name']) ?>"><?= e(person_name($m['name'])) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-mono text-[10px] uppercase tracking-wider text-muted">Balasan Live Chat</label>
                            <div class="mt-1 flex gap-2">
                                <input type="text" name="reply_message" required placeholder="Tulis balasan untuk pengunjung..."
                                       class="flex-1 rounded-xl border border-line bg-alabaster px-3.5 py-2 text-sm focus:border-emerald focus:bg-white focus:outline-none">
                                <button type="submit" class="rounded-full bg-emerald px-5 py-2 font-mono text-xs font-medium text-white hover:bg-ink">
                                    Kirim
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<?php admin_footer(); ?>
