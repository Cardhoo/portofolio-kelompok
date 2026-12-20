# Portofolio Tim — Confused man

Website portofolio kelompok mata kuliah **Web Pemrograman** berbasis PHP native, MySQL (PDO), Tailwind CSS, dan integrasi GitHub REST API.

## Cara Menjalankan di Lokal (Laragon)

1. Clone repository ini ke folder `C:\laragon\www\WEB_PROGRAMMING\portofolio-tim` (atau root web server lokal Anda).
2. Nyalakan **Apache** & **MySQL** di Laragon.
3. Buat database bernama `portofolio_tim` lalu impor file `database.sql`.
4. Cek konfigurasi koneksi di `config/database.php` (default Laragon: user `root`, password kosong).
5. Buka `http://localhost/WEB_PROGRAMMING/portofolio-tim` di browser.

## Panduan Kolaborasi Tim (Git Workflow)

1. **Pull** perubahan terbaru dari `main` sebelum mulai bekerja:
   ```bash
   git pull origin main
   ```
2. **Buat branch baru** untuk fitur/perbaikan masing-masing:
   ```bash
   git checkout -b fitur/nama-fitur
   ```
3. **Commit & Push** ke branch tersebut:
   ```bash
   git add .
   git commit -m "Deskripsi singkat perubahan"
   git push -u origin fitur/nama-fitur
   ```
4. Buat **Pull Request (PR)** di GitHub ke branch `main` untuk direview bersama sebelum di-merge.

## Struktur Halaman

| Halaman | Keterangan |
| --- | --- |
| `index.php` | Beranda: hero, tim, project, perjalanan, tools. |
| `member.php?id=N` | Halaman profil anggota: job desk, GitHub activity, project, skill, sertifikasi. |
| `gallery.php` | Galeri kegiatan tim. |
| `admin/` | Panel admin (akses langsung lewat `/admin/login.php`). |

Kartu anggota di beranda mengarah ke `member.php?id=N`. Halaman anggota juga menautkan balik ke `index.php?member=N#projects` untuk menyaring project milik anggota tersebut.
