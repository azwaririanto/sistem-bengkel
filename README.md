# Sistem Manajemen Bengkel

Sebuah sistem manajemen bengkel berbasis web sederhana yang dirancang untuk membantu mengelola pelanggan, inventaris, nota servis, dan laporan.

## Fitur

-   **Dashboard:** Ringkasan metrik utama seperti total pelanggan, nota bulanan, total barang, dan pendapatan bulanan.
-   **Manajemen Pelanggan:** Tambah, lihat, edit, dan hapus data pelanggan.
-   **Manajemen Nota Servis:** Buat, lihat, edit, hapus, dan cetak nota servis. Mendukung penambahan barang dari inventaris dan biaya servis kustom.
-   **Manajemen Inventaris:** Tambah, lihat, dan hapus barang inventaris. Kelola stok masuk dan keluar dengan pencatatan transaksi.
-   **Laporan:** Laporan penjualan (harian, mingguan, bulanan, total) dan laporan stok (barang stok menipis, stok habis, transaksi stok terbaru).
-   **Autentikasi Pengguna:** Sistem login dengan peran pengguna (Admin dan User).
    -   **Admin:** Dapat mengakses semua menu dan mengelola pengguna (tambah/hapus).
    -   **User Biasa:** Dapat mengakses semua menu kecuali `Inventaris` dan `Manajemen User`.

## Teknologi yang Digunakan

-   **Backend:** PHP
-   **Database:** MySQL
-   **Frontend:** HTML, CSS (Tailwind CSS), JavaScript

## Instalasi dan Setup

Ikuti langkah-langkah berikut untuk menyiapkan proyek di lingkungan lokal Anda:

### Prasyarat

Pastikan Anda memiliki perangkat lunak berikut terinstal di sistem Anda:

-   Web server (misalnya, Apache, Nginx) dengan dukungan PHP (versi 7.4 atau lebih tinggi direkomendasikan).
-   MySQL Database Server.
-   Browser web modern.

### Langkah-langkah Setup

1.  **Kloning Repositori (jika ada) atau Unduh Proyek:**
    Tempatkan semua file proyek ke dalam direktori root web server Anda (misalnya, `htdocs` untuk XAMPP/WAMP, `www` untuk MAMP).

2.  **Konfigurasi Database:**
    a.  Buat database MySQL baru (misalnya, `sistem_bengkel`).
    b.  Buka file `db_connect.php` dan perbarui kredensial database sesuai dengan pengaturan MySQL Anda:
        ```php
        <?php
        $servername = "localhost";
        $username = "root"; // Ganti dengan username MySQL Anda
        $password = "";     // Ganti dengan password MySQL Anda
        $dbname = "sistem_bengkel"; // Ganti dengan nama database Anda

        // Buat koneksi
        $mysqli = new mysqli($servername, $username, $password, $dbname);

        // Cek koneksi
        if ($mysqli->connect_error) {
            die("Koneksi database gagal: " . $mysqli->connect_error);
        }
        ?>
        ```

3.  **Inisialisasi Tabel Database:**
    a.  Akses `db_setup.php` melalui browser Anda (misalnya, `http://localhost/sistem-bengkel/db_setup.php`). Ini akan membuat tabel `customers`, `inventory_items`, `invoices`, dan `stock_transactions`.
    b.  Akses `auth_setup.php` melalui browser Anda (misalnya, `http://localhost/sistem-bengkel/auth_setup.php`). Ini akan membuat tabel `users` dan menambahkan user admin default.

    *Catatan: Anda hanya perlu menjalankan kedua file setup ini sekali. Jika Anda menjalankannya lagi, mereka akan memeriksa apakah tabel sudah ada dan tidak akan membuat duplikat.* 

## Penggunaan

1.  **Akses Aplikasi:** Buka browser Anda dan navigasikan ke direktori proyek Anda (misalnya, `http://localhost/sistem-bengkel/`).

2.  **Login:** Anda akan diarahkan ke halaman login. Gunakan kredensial default:
    -   **Username:** `admin`
    -   **Password:** `password`

3.  **Navigasi:** Setelah login, Anda dapat menavigasi melalui menu sidebar:
    -   **Dashboard:** Melihat ringkasan data.
    -   **Pelanggan:** Mengelola data pelanggan.
    -   **Nota:** Membuat dan mengelola nota servis.
    -   **Inventori (Hanya Admin):** Mengelola barang dan stok inventaris.
    -   **Laporan:** Melihat berbagai laporan.
    -   **Manajemen User (Hanya Admin):** Menambah atau menghapus pengguna lain.

4.  **Membuat User Biasa:** Sebagai admin, Anda dapat membuat user baru dengan peran `user` melalui menu `Manajemen User`. User biasa tidak akan memiliki akses ke menu `Inventori` dan `Manajemen User`.

## Kontribusi

Jika Anda ingin berkontribusi pada proyek ini, silakan ikuti panduan kontribusi standar:

1.  Fork repositori.
2.  Buat branch baru (`git checkout -b feature/nama-fitur`).
3.  Lakukan perubahan Anda.
4.  Commit perubahan Anda (`git commit -m 'Tambahkan fitur baru'`).
5.  Push ke branch (`git push origin feature/nama-fitur`).
6.  Buat Pull Request.
