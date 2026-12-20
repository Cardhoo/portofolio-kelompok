<?php
/**
 * api/get_member.php
 * ---------------------------------------------------------------
 * Mengembalikan JSON data lengkap 1 anggota untuk modal profil:
 *   - data member (bio, status, sosial media)
 *   - daftar project individual
 *   - daftar skill
 *   - daftar sertifikasi
 *
 * Keamanan:
 *   - parameter id divalidasi sebagai integer positif
 *   - semua query memakai PDO prepared statement
 *   - response selalu Content-Type: application/json
 * ---------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

// Hanya izinkan metode GET
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Metode tidak diizinkan.']);
    exit;
}

// Validasi parameter id sebagai integer
$idRaw = $_GET['id'] ?? null;
if ($idRaw === null || !filter_var($idRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
    http_response_code(400);
    echo json_encode(['error' => 'Parameter id wajib berupa bilangan bulat positif.']);
    exit;
}
$memberId = (int) $idRaw;

try {
    $pdo = db();

    // --- Data anggota ---
    $stmt = $pdo->prepare(
        'SELECT id, name, role, bio, job_desc, kesan_pesan, photo, status, github_username,
                github_url, linkedin_url, email
           FROM members
          WHERE id = :id
          LIMIT 1'
    );
    $stmt->execute([':id' => $memberId]);
    $member = $stmt->fetch();

    if (!$member) {
        http_response_code(404);
        echo json_encode(['error' => 'Anggota tidak ditemukan.']);
        exit;
    }

    // --- Project individual ---
    $stmt = $pdo->prepare(
        'SELECT id, title, description, tech_stack, link_type, project_url, thumbnail
           FROM projects
          WHERE member_id = :id
          ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([':id' => $memberId]);
    $projects = $stmt->fetchAll();

    // --- Skill ---
    $stmt = $pdo->prepare(
        'SELECT id, name, level, category
           FROM skills
          WHERE member_id = :id
          ORDER BY category ASC, name ASC'
    );
    $stmt->execute([':id' => $memberId]);
    $skills = $stmt->fetchAll();

    // --- Sertifikasi ---
    $stmt = $pdo->prepare(
        'SELECT id, name, issuer, year, credential_url
           FROM certifications
          WHERE member_id = :id
          ORDER BY year DESC, id ASC'
    );
    $stmt->execute([':id' => $memberId]);
    $certs = $stmt->fetchAll();

    // Tambahkan URL foto absolut agar bisa dipakai langsung di <img>
    $member['photo_url'] = $member['photo']
        ? base_url('uploads/members/' . $member['photo'])
        : null;

    // Nama tampil dengan kapitalisasi konsisten + poin job desc
    $member['display_name'] = person_name($member['name']);
    $member['job_desc_points'] = job_desc_points($member['job_desc'] ?? null);

    // Daftar ID berurutan untuk navigasi Prev/Next di modal
    $memberIds = $pdo->query('SELECT id FROM members ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_COLUMN);
    $memberIds = array_map('intval', $memberIds);

    echo json_encode([
        'success'    => true,
        'member'     => $member,
        'member_ids' => $memberIds,
        'projects'   => $projects,
        'skills'     => $skills,
        'certs'      => $certs,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal memuat data anggota.']);
}
