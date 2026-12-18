-- =====================================================================
--  Portofolio Tim — Tugas Mata Kuliah Web Pemrograman
--  Database: portofolio_tim
--  Engine  : InnoDB / utf8mb4
--  8 tabel : admins, members, projects, skills, certifications,
--            activities, milestones, team_tools
--
--  Cara import:
--   1. Buka http://localhost/phpmyadmin -> tab Import -> pilih file ini.
--   2. Atau lewat terminal: mysql -u root -p < database.sql
--
--  Akun admin default:
--   username : admin
--   password : admin123
-- =====================================================================

DROP DATABASE IF EXISTS portofolio_tim;
CREATE DATABASE portofolio_tim
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE portofolio_tim;

-- ---------------------------------------------------------------------
-- 1. admins — akun pengelola website (hidden admin panel)
-- ---------------------------------------------------------------------
CREATE TABLE admins (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. members — 4 anggota kelompok
--    photo           : nama file di /uploads/members/
--    status          : Mahasiswa | Bekerja | Freelance
--    github_username : dipakai api/get_github.php (huruf/angka/tanda hubung)
-- ---------------------------------------------------------------------
CREATE TABLE members (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(100) NOT NULL,
  role            VARCHAR(100) NOT NULL,
  bio             TEXT         NOT NULL,
  kesan_pesan     TEXT         DEFAULT NULL,
  photo           VARCHAR(255) DEFAULT NULL,
  status          ENUM('Mahasiswa','Bekerja','Freelance') NOT NULL DEFAULT 'Mahasiswa',
  github_username VARCHAR(50)  DEFAULT NULL,
  github_url      VARCHAR(255) DEFAULT NULL,
  linkedin_url    VARCHAR(255) DEFAULT NULL,
  email           VARCHAR(120) DEFAULT NULL,
  sort_order      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. projects — project tim (member_id NULL) & project individual
--    link_type   : Web | GitHub | Tools  (jenis link tujuan)
--    project_url : URL tujuan, divalidasi FILTER_VALIDATE_URL + skema
-- ---------------------------------------------------------------------
CREATE TABLE projects (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id   INT UNSIGNED DEFAULT NULL,   -- NULL = Project Tim
  title       VARCHAR(150) NOT NULL,
  description TEXT         NOT NULL,
  tech_stack  VARCHAR(255) NOT NULL,
  link_type   ENUM('Web','GitHub','Tools') NOT NULL DEFAULT 'GitHub',
  project_url VARCHAR(255) NOT NULL,
  thumbnail   VARCHAR(255) DEFAULT NULL,   -- nama file di /uploads/projects/
  sort_order  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_projects_member
    FOREIGN KEY (member_id) REFERENCES members(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- ---------------------------------------------------------------------
-- 4. skills - skill per anggota (level: Pemula/Menengah/Mahir)
-- ---------------------------------------------------------------------
CREATE TABLE skills (
  id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  name      VARCHAR(80)  NOT NULL,
  level     ENUM('Pemula','Menengah','Mahir') NOT NULL DEFAULT 'Menengah',
  category  VARCHAR(60)  NOT NULL DEFAULT 'Bahasa Pemrograman',
  CONSTRAINT fk_skills_member
    FOREIGN KEY (member_id) REFERENCES members(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. certifications - sertifikasi per anggota
-- ---------------------------------------------------------------------
CREATE TABLE certifications (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id      INT UNSIGNED NOT NULL,
  name           VARCHAR(150) NOT NULL,
  issuer         VARCHAR(120) NOT NULL,
  year           SMALLINT UNSIGNED NOT NULL,
  credential_url VARCHAR(255) DEFAULT NULL,
  CONSTRAINT fk_certs_member
    FOREIGN KEY (member_id) REFERENCES members(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. activities - foto kegiatan tim (galeri)
--    image : nama file di /uploads/activities/
-- ---------------------------------------------------------------------
CREATE TABLE activities (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(150) NOT NULL,
  activity_date DATE         NOT NULL,
  description   TEXT         NOT NULL,
  image         VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. milestones - perjalanan tim (timeline)
-- ---------------------------------------------------------------------
CREATE TABLE milestones (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  milestone_date DATE         NOT NULL,
  title          VARCHAR(150) NOT NULL,
  description    TEXT         NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. team_tools - software/tools yang dipakai tim, per kategori
-- ---------------------------------------------------------------------
CREATE TABLE team_tools (
  id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name     VARCHAR(80) NOT NULL,
  category VARCHAR(60) NOT NULL,
  note     VARCHAR(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. cs_messages - pesan live chat pengunjung & balasan tim
-- ---------------------------------------------------------------------
CREATE TABLE cs_messages (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_token   VARCHAR(64)  NOT NULL,
  visitor_name    VARCHAR(80)  NOT NULL,
  visitor_contact VARCHAR(120) NOT NULL,
  topic           VARCHAR(60)  NOT NULL DEFAULT 'Pertanyaan Umum',
  sender          ENUM('visitor','team') NOT NULL DEFAULT 'visitor',
  sender_name     VARCHAR(80)  NOT NULL,
  message         TEXT         NOT NULL,
  created_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_cs_session (session_token, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- =====================================================================
-- SEED DATA
-- =====================================================================

-- Admin default (password: admin123)
INSERT INTO admins (username, password_hash) VALUES
('admin', '$2y$10$24pE6eQa1Io76dMlOadjieMLVAoV7ZAsRPh8wqKv4i.TS/RLsD8Au');

-- 4 anggota kelompok
INSERT INTO members (name, role, bio, kesan_pesan, photo, status, github_username, github_url, linkedin_url, email, sort_order) VALUES
('RICKY Ganteng', 'Team Lead & Backend Developer',
 'Koordinator kelompok yang mengatur pembagian tugas dan menyatukan seluruh modul menjadi satu aplikasi. Fokus di PHP native, perancangan database, dan query PDO.',
 'Untuk teman-teman tim: terima kasih sudah kompak dari nol sampai demo. Semoga kebiasaan rapi di Git dan PDO terbawa terus ke proyek selanjutnya.',
 'ricky.jpg', 'Mahasiswa', 'rickyganteng', 'https://github.com/rickyganteng', 'https://www.linkedin.com/in/ricky-ganteng', 'ricky@example.com', 1),
('Zaki Ganteng', 'UI/UX Designer & Front-End',
 'Menerjemahkan kebutuhan pengguna menjadi antarmuka yang tenang dan mudah dibaca. Menyusun wireframe di Figma lalu mengimplementasikannya dengan HTML dan Tailwind CSS.',
 'Gila sih, ngerjain tampilan Warm Editorial Studio bareng tim ini seru banget. Revisi warna sama layout nggak abis-abis, tapi pas jadi, worth it parah!',
 'zaki.jpg', 'Freelance', 'zakifannani22', 'https://github.com/zakifannani22', 'https://www.linkedin.com/in/ahmad-zaki-1077213a9', 'zakifannani21@gmail.com', 2),
('Mong Ganteng', 'Back-End Developer',
 'Menangani integrasi API eksternal, cache file, dan validasi data di sisi server. Bekerja sebagai junior backend engineer sambil menyelesaikan masa studi.',
 'Integrasi GitHub API dan cache JSON lokal jadi bagian paling seru. Tetap semangat eksplorasi dan jangan takut debugging bareng.',
 'mong.jpg', 'Bekerja', 'mongganteng', 'https://github.com/Mong87', 'https://www.linkedin.com/in/raymond-tompeter-werang-3b317a30b/', 'raymondtompeter99@gmail.com', 3),
('Faiz Ganteng', 'QA & Dokumentasi',
 'Menguji setiap fitur sebelum demonstrasi dan menyusun dokumentasi teknis. Terbiasa mencatat bug dengan rapi agar mudah direproduksi anggota lain.',
 'Terima kasih sudah sabar menerima daftar temuan QA sebelum presentasi. Bangga melihat semua fitur berjalan mulus bersama-sama.',
 'faiz.jpg', 'Mahasiswa', 'faizganteng', 'https://github.com/faizganteng', 'https://www.linkedin.com/in/faiz-ganteng', 'faiz@example.com', 4);


-- (Data project & sertifikasi dummy dihapus — tambahkan project asli melalui Panel Admin)

-- Skills
INSERT INTO skills (member_id, name, level, category) VALUES
(1, 'PHP', 'Mahir', 'Bahasa Pemrograman'),
(1, 'MySQL', 'Mahir', 'Database'),
(1, 'PDO', 'Mahir', 'Database'),
(1, 'Git', 'Menengah', 'Tools'),
(2, 'Figma', 'Mahir', 'Design'),
(2, 'Tailwind CSS', 'Mahir', 'Framework'),
(2, 'HTML & CSS', 'Mahir', 'Bahasa Pemrograman'),
(2, 'JavaScript', 'Menengah', 'Bahasa Pemrograman'),
(3, 'PHP', 'Mahir', 'Bahasa Pemrograman'),
(3, 'cURL', 'Mahir', 'Tools'),
(3, 'MySQL', 'Mahir', 'Database'),
(3, 'Laragon', 'Menengah', 'Tools'),
(4, 'Manual Testing', 'Mahir', 'Quality Assurance'),
(4, 'Dokumentasi', 'Mahir', 'Soft Skill'),
(4, 'Markdown', 'Menengah', 'Tools'),
(4, 'MySQL', 'Pemula', 'Database');


-- Milestones / perjalanan tim
INSERT INTO milestones (milestone_date, title, description) VALUES
('2026-09-05', 'Kelompok Terbentuk',
 'Empat dari kami dikelompokkan pada pertemuan pertama mata kuliah Web Pemrograman. Pertemuan pertama dilakukan di ruang diskusi kampus untuk saling mengenal latar belakang.'),
('2026-09-19', 'Riset & Penentuan Ide',
 'Kami meneliti beberapa ide aplikasi, mulai dari sistem kasir hingga aplikasi manajemen tugas, lalu memilih satu ide utama dan menyusun rencana pembagian tugas.'),
('2026-10-03', 'Desain Awal & Wireframe',
 'Zaki menyusun wireframe di Figma sementara anggota lain mendesain struktur database. Kami juga memutuskan palet warna dan gaya visual aplikasi.'),
('2026-10-24', 'Sprint Pengembangan Pertama',
 'Modul autentikasi, CRUD anggota, dan integrasi database selesai dibangun. Mong menangani skrip migrasi tabel, sementara Ricky menyusun kerangka MVC sederhana.'),
('2026-11-14', 'Integrasi API & Pengujian Internal',
 'Integrasi GitHub API dengan cache file selesai dikerjakan. Faiz mulai menjalankan pengujian manual dan mencatat bug untuk diperbaiki sebelum demo.'),
('2026-12-21', 'Peluncuran & Presentasi',
 'Website portofolio tim diluncurkan dan dipresentasikan di depan dosen pengampu beserta dokumentasi teknis lengkapnya.');

-- Tools & software tim
INSERT INTO team_tools (name, category, note) VALUES
('PHP', 'Bahasa Pemrograman', 'Backend utama (native, tanpa framework)'),
('JavaScript', 'Bahasa Pemrograman', 'Interaksi frontend ringan'),
('HTML & CSS', 'Bahasa Pemrograman', 'Struktur dan styling halaman'),
('MySQL', 'Database', 'Basis data utama aplikasi'),
('Tailwind CSS', 'Framework', 'Styling cepat berbasis utility class'),
('Laragon', 'Tools', 'Lingkungan pengembangan lokal (PHP + MySQL)'),
('VS Code', 'Tools', 'Editor kode utama tim'),
('Git', 'Tools', 'Version control'),
('GitHub', 'Kolaborasi', 'Hosting repositori dan review kode'),
('Trello', 'Kolaborasi', 'Papan tugas dan manajemen sprint'),
('Discord', 'Kolaborasi', 'Komunikasi harian dan rapat online'),
('Figma', 'Design', 'Wireframe dan desain antarmuka');

