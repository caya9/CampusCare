# CampusCare – Sistem Pengaduan Fasilitas Kampus

[![Demo CampusCare](https://img.shields.io/badge/Demo-Online-1684C7)](https://campuscaree.42web.io/)

## 1. Deskripsi Aplikasi

CampusCare merupakan sistem informasi pengaduan fasilitas kampus yang digunakan untuk membantu mahasiswa menyampaikan laporan kerusakan atau kendala fasilitas, serta memudahkan petugas dalam memantau dan mengelola proses penanganannya. Melalui aplikasi ini, informasi laporan dapat dicatat secara terstruktur sehingga proses tindak lanjut lebih mudah dipantau.

Aplikasi menyediakan portal mahasiswa dan panel petugas. Mahasiswa dapat membuat dan memantau pengaduan, sedangkan petugas dapat mengelola laporan, data teknisi, notifikasi, serta penilaian layanan.

## 2. Tujuan Pengembangan

- Memudahkan mahasiswa melaporkan kerusakan fasilitas kampus.
- Membantu petugas mengelola dan memantau laporan pengaduan.
- Menyediakan informasi status dan perkembangan penanganan laporan.
- Menyimpan data pengaduan secara terorganisasi.
- Menyediakan sarana evaluasi layanan melalui rating dan ulasan.

## 3. Teknologi dan Tools

Berdasarkan struktur proyek dan dokumentasi implementasi, aplikasi menggunakan teknologi berikut:

- **PHP** sebagai bahasa pemrograman sisi server.
- **MySQL** sebagai sistem pengelolaan basis data.
- **HTML, CSS, dan JavaScript** untuk membangun tampilan dan interaksi antarmuka.
- **Web browser** untuk menjalankan dan mengakses aplikasi.
- **phpMyAdmin** untuk mengelola database selama pengembangan.

## 4. Demo Aplikasi

Aplikasi dapat diakses melalui tautan berikut:

**[Buka Demo CampusCare](https://campuscaree.42web.io/)**

### Akun Demo

Gunakan akun berikut untuk mencoba aplikasi melalui website demo:

| Peran | Username / NIM | Password |
|---|---|---|
| Mahasiswa | `312510197` | `Chaya090907` |
| Admin / Petugas | `ADMIN001` | `Admin123!` |

**Catatan keamanan:** akun di atas merupakan kredensial untuk keperluan demonstrasi. Jangan gunakan password yang sama dengan akun pribadi atau akun penting lainnya. Jika repository GitHub dibuat publik, pertimbangkan mengganti password demo secara berkala karena informasi ini dapat dilihat siapa saja.

## 5. Fitur Aplikasi

### 5.1 Fitur Mahasiswa

1. **Login dan registrasi** – masuk ke aplikasi atau membuat akun.
2. **Dashboard** – melihat halaman utama portal mahasiswa.
3. **Buat pengaduan** – mengirim laporan kerusakan fasilitas dengan kategori dan lokasi.
4. **Riwayat pengaduan** – melihat laporan yang pernah dikirim.
5. **Notifikasi** – menerima informasi terkait aktivitas aplikasi.
6. **Profil** – melihat informasi akun mahasiswa.
7. **Rating dan ulasan** – memberikan penilaian terhadap layanan setelah proses penanganan.

### 5.2 Fitur Petugas

1. **Dashboard petugas** – melihat ringkasan aktivitas pengaduan.
2. **Manajemen pengaduan** – melihat dan mengelola laporan yang masuk.
3. **Detail dan status pengaduan** – memeriksa informasi laporan serta perkembangan penanganannya.
4. **Data teknisi** – mengelola informasi teknisi kampus.
5. **Rating dan ulasan** – memantau penilaian layanan.
6. **Notifikasi** – melihat pemberitahuan pada panel petugas.
7. **Profil petugas** – melihat informasi akun petugas.

## 6. Dokumentasi Tampilan dan Penjelasan

Bagian ini menampilkan screenshot aplikasi yang diambil selama pengembangan dan pengujian. Setiap gambar disertai penjelasan fungsi halaman atau bagian yang terlihat.

### Dashboard mahasiswa

![Dashboard mahasiswa](screenshots/01-dashboard-mahasiswa.png)

Halaman utama portal mahasiswa yang menjadi titik awal untuk mengakses layanan CampusCare. Melalui dashboard, mahasiswa dapat melihat ringkasan informasi dan menuju fitur pengaduan fasilitas.

### Halaman beranda publik

![Halaman beranda publik](screenshots/02-landing-page.png)

Halaman pengenalan CampusCare yang menjelaskan layanan pelaporan kerusakan fasilitas kampus dan mengarahkan pengguna untuk masuk ke aplikasi.

### Halaman login

![Halaman login](screenshots/03-login-mahasiswa.png)

Halaman autentikasi pengguna untuk masuk ke CampusCare menggunakan akun yang telah terdaftar.

### Halaman lupa password

![Halaman lupa password](screenshots/04-lupa-password.png)

Halaman bantuan bagi pengguna yang tidak dapat mengingat kata sandi. Pengguna dapat memulai proses pemulihan akun melalui halaman ini.

### Halaman registrasi

![Halaman registrasi](screenshots/05-registrasi.png)

Halaman pendaftaran akun pengguna baru. Informasi akun diisi melalui formulir agar pengguna dapat menggunakan layanan CampusCare.

### Formulir buat pengaduan

![Formulir buat pengaduan](screenshots/06-form-buat-pengaduan.png)

Mahasiswa mengisi kategori fasilitas, gedung, lantai, ruangan atau area, judul, dan deskripsi kerusakan. Formulir juga menyediakan arahan agar laporan memiliki lokasi dan informasi yang jelas.

### Lampiran foto dan opsi pengaduan anonim

![Lampiran foto dan opsi pengaduan anonim](screenshots/07-lampiran-dan-anonim.png)

Bagian lanjutan formulir pengaduan menyediakan unggah foto bukti kerusakan. Mahasiswa juga dapat memilih opsi pengaduan anonim; keterangan pada layar menjelaskan bahwa identitas disembunyikan dari daftar laporan petugas, sementara laporan tetap terhubung ke akun untuk pemantauan.

### Dialog validasi laporan

![Dialog validasi laporan](screenshots/08-dialog-validasi-laporan.png)

Dialog konfirmasi yang muncul saat sistem mendeteksi kemungkinan laporan serupa. Fitur ini membantu mengingatkan pengguna agar memeriksa laporan yang sudah ada sebelum mengirim laporan baru.

### Halaman notifikasi

![Halaman notifikasi](screenshots/09-notifikasi-mahasiswa.png)

Daftar pemberitahuan yang diterima pengguna. Informasi ditampilkan agar mahasiswa dapat mengetahui perkembangan aktivitas pada aplikasi.

### Profil mahasiswa

![Profil mahasiswa](screenshots/10-profil-mahasiswa.png)

Halaman profil yang menampilkan informasi akun mahasiswa. Pengguna dapat memeriksa data profil yang digunakan pada sistem.

### Dashboard petugas

![Dashboard petugas](screenshots/11-dashboard-petugas.png)

Halaman ringkasan pada panel petugas. Dashboard menyajikan informasi umum mengenai aktivitas dan data pengaduan yang dikelola.

### Statistik dan analisis pengaduan

![Statistik dan analisis pengaduan](screenshots/12-statistik-pengaduan.png)

Tampilan visual ringkasan data pengaduan melalui grafik. Informasi ini membantu petugas melihat gambaran kategori maupun status laporan.

### Manajemen pengaduan

![Manajemen pengaduan](screenshots/13-manajemen-pengaduan.png)

Halaman pengelolaan laporan pada sisi petugas. Petugas dapat meninjau data pengaduan dan mengakses tindakan pengelolaan yang tersedia.

### Daftar pengaduan

![Daftar pengaduan](screenshots/14-daftar-pengaduan.png)

Tabel yang menampilkan laporan masuk beserta informasi penting seperti identitas atau judul laporan dan statusnya. Halaman ini memudahkan petugas menelusuri laporan.

### Data teknisi kampus

![Data teknisi kampus](screenshots/15-data-teknisi.png)

Halaman pengelolaan teknisi yang memuat nama, unit atau spesialisasi, kontak, beban tugas, dan status teknisi. Tersedia tindakan untuk mengelola data teknisi.

### Rating dan ulasan

![Rating dan ulasan](screenshots/16-rating-ulasan.png)

Halaman pengelolaan atau pemantauan penilaian layanan. Rating dan ulasan menjadi masukan untuk evaluasi pelayanan penanganan fasilitas.

### Profil petugas

![Profil petugas](screenshots/17-profil-petugas.png)

Halaman informasi akun petugas atau administrator yang sedang menggunakan panel pengelolaan CampusCare.

### Detail pengaduan

![Detail pengaduan](screenshots/18-detail-pengaduan.png)

Tampilan rincian sebuah laporan, termasuk informasi kerusakan dan data pendukung yang diperlukan petugas untuk memahami masalah.

### Proses penanganan pengaduan

![Proses penanganan pengaduan](screenshots/19-proses-penanganan.png)

Tampilan perkembangan penanganan laporan. Informasi status membantu petugas dan pelapor mengetahui bahwa laporan sedang diproses.

### Pembaruan status pengaduan

![Pembaruan status pengaduan](screenshots/20-pembaruan-status.png)

Tampilan laporan setelah terdapat pembaruan proses. Status digunakan untuk menginformasikan perkembangan penanganan kepada pelapor.

### Informasi penyelesaian pengaduan

![Informasi penyelesaian pengaduan](screenshots/21-detail-penyelesaian.png)

Tampilan informasi lanjutan pada laporan setelah penanganan. Bagian ini mendukung transparansi proses penyelesaian pengaduan.

### Ulasan terhadap layanan

![Ulasan terhadap layanan](screenshots/22-ulasan-pengaduan.png)

Tampilan yang berkaitan dengan penilaian atau tanggapan pengguna terhadap layanan penanganan pengaduan.

### Notifikasi panel petugas

![Notifikasi panel petugas](screenshots/23-notifikasi-petugas.png)

Halaman pemberitahuan pada panel petugas untuk membantu memantau informasi dan aktivitas yang perlu diperhatikan.

### Ringkasan rating dan ulasan

![Ringkasan rating dan ulasan](screenshots/24-ringkasan-rating.png)

Tampilan ringkasan penilaian layanan, termasuk nilai rating dan informasi ulasan yang dapat digunakan sebagai bahan evaluasi.

### Struktur folder API

![Struktur folder API](screenshots/25-struktur-api.png)

Screenshot struktur folder API yang berisi berkas endpoint untuk kebutuhan seperti pemeriksaan kemiripan laporan, notifikasi, dan jumlah notifikasi belum dibaca.

### Struktur folder halaman aplikasi

![Struktur folder halaman aplikasi](screenshots/26-struktur-halaman.png)

Struktur direktori halaman yang memisahkan fitur autentikasi, halaman utama, serta halaman berdasarkan peran pengguna.

### Struktur folder konfigurasi dan komponen

![Struktur folder konfigurasi dan komponen](screenshots/27-struktur-includes.png)

Folder berisi konfigurasi serta komponen yang digunakan bersama, seperti koneksi database, autentikasi, header, footer, sidebar, dan fungsi pendukung.

### Struktur modul mahasiswa dan petugas

![Struktur modul mahasiswa dan petugas](screenshots/28-struktur-modul-pengguna.png)

Struktur direktori modul yang memisahkan halaman dan proses untuk mahasiswa maupun petugas sehingga kode lebih terorganisasi.

### Struktur database

![Struktur database](screenshots/29-database.png)

Tampilan database melalui phpMyAdmin. Database digunakan untuk menyimpan data yang diperlukan aplikasi, seperti data pengguna dan data pengaduan.

## 7. Struktur Direktori Proyek

Berikut gambaran pengelompokan direktori berdasarkan screenshot struktur proyek:

```text
CampusCare/
├── api/                 # Endpoint untuk kebutuhan aplikasi
├── assets/              # File CSS, JavaScript, dan gambar
├── config/              # Konfigurasi dan koneksi database
├── includes/            # Komponen dan fungsi yang digunakan bersama
├── mahasiswa/           # Halaman dan proses untuk mahasiswa
├── petugas/             # Halaman dan proses untuk petugas
└── ...                  # Berkas halaman utama dan autentikasi
```

Struktur di atas merupakan ringkasan berdasarkan screenshot folder yang tersedia. Nama file dan susunan lengkap dapat berbeda mengikuti versi source code pada repository.

## 8. Alur Penggunaan Aplikasi

### 8.1 Alur Mahasiswa

1. Mahasiswa membuka website CampusCare.
2. Mahasiswa login menggunakan akun yang terdaftar atau melakukan registrasi jika belum memiliki akun.
3. Mahasiswa masuk ke dashboard.
4. Mahasiswa membuka menu **Buat Pengaduan**.
5. Mahasiswa mengisi kategori fasilitas, lokasi, judul, dan deskripsi kerusakan serta informasi lain yang diminta pada formulir.
6. Mahasiswa mengirim laporan.
7. Mahasiswa memantau perkembangan laporan melalui riwayat pengaduan dan notifikasi.
8. Setelah layanan ditangani, mahasiswa dapat memberikan rating dan ulasan jika fitur tersebut tersedia pada laporan.

### 8.2 Alur Petugas

1. Petugas login ke panel petugas.
2. Petugas melihat ringkasan pada dashboard.
3. Petugas membuka menu manajemen pengaduan untuk memeriksa laporan masuk.
4. Petugas melihat detail laporan dan melakukan tindak lanjut sesuai kebutuhan.
5. Petugas memperbarui informasi atau status penanganan laporan.
6. Petugas dapat mengelola data teknisi serta memantau rating dan ulasan.

## 9. Database

Aplikasi menggunakan database MySQL untuk menyimpan data yang diperlukan dalam proses autentikasi, pengelolaan pengguna, pengaduan fasilitas, dan aktivitas pendukung lainnya. Screenshot phpMyAdmin pada dokumentasi menunjukkan database yang digunakan selama pengembangan.

## 10. Cara Menjalankan Secara Lokal

Langkah umum untuk menjalankan project PHP dan MySQL secara lokal:

1. Instal dan jalankan web server lokal seperti XAMPP.
2. Salin folder project ke direktori web server, misalnya `htdocs`.
3. Jalankan Apache dan MySQL dari control panel XAMPP.
4. Buka phpMyAdmin dan buat database sesuai konfigurasi project.
5. Impor file database SQL project jika tersedia.
6. Periksa file konfigurasi koneksi database dan sesuaikan host, nama database, username, serta password dengan pengaturan lokal.
7. Buka alamat project melalui browser, misalnya `http://localhost/CampusCare/`.

> Nama database, file SQL, dan nilai konfigurasi harus mengikuti source code yang disertakan pada repository.

## 11. Pengujian

Pengujian dilakukan dengan membuka halaman-halaman aplikasi dan memeriksa alur penggunaan berdasarkan peran mahasiswa dan petugas. Screenshot pada bagian dokumentasi memperlihatkan tampilan halaman utama, formulir pengaduan, pengelolaan laporan, data teknisi, notifikasi, rating, serta struktur proyek dan database.

## 12. Dokumentasi Video

Link video demonstrasi (YouTube): **[Tambahkan link video di sini]**

Video demonstrasi disarankan memperlihatkan proses login, pembuatan pengaduan oleh mahasiswa, pemantauan riwayat atau status, serta pengelolaan laporan dari sisi petugas.

## 13. Informasi Akun Demo

Username dan password: **belum dicantumkan**.

Jika dosen memerlukan akun untuk mencoba fitur yang membutuhkan login, tambahkan kredensial akun demo yang memang sudah dibuat dan dapat digunakan. Jangan memasukkan password pribadi atau kredensial administrator utama ke repository publik.

## 14. Penutup

CampusCare dikembangkan sebagai sarana digital untuk mendukung proses pengaduan fasilitas kampus. Dengan adanya portal mahasiswa dan panel petugas, proses penyampaian laporan, pemantauan, dan pengelolaan pengaduan diharapkan menjadi lebih terstruktur dan mudah diakses.


