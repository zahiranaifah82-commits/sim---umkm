# SIM UMKM Bandar Lampung

Aplikasi PHP 8 + MySQL/MariaDB untuk katalog dan pemesanan UMKM multitenant, disiapkan agar dapat dijalankan di XAMPP.

## Fitur

- Pendaftaran tenant dan pelanggan, login berbasis peran, password hashing, sesi aman, dan perlindungan CSRF.
- Isolasi data tenant pada katalog, stok, pesanan, staf, kurir, pembayaran, dan buku kas.
- Katalog kategori/produk, opsi tambahan, serta pengelolaan inventaris.
- Pemesanan pelanggan, ongkir berdasarkan jarak Haversine, alur status toko/kurir, serta pencatatan kas otomatis saat pesanan selesai.
- Administrasi super admin untuk mengubah status langganan tenant.

## Menjalankan di XAMPP

1. Salin atau letakkan folder proyek ini di `C:\xamppp\htdocs\sim umkm multitenant`.
2. Jalankan modul **Apache** dan **MySQL** melalui XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, pilih tab **Import**, lalu impor `database/schema.sql`. Skrip membuat database `sim_umkm` dan data referensi wilayah awal.
4. Sesuaikan akses MySQL di `config.php`, atau set environment variable `SIM_DB_DSN`, `SIM_DB_USER`, dan `SIM_DB_PASSWORD`. Konfigurasi awal memakai akun lokal XAMPP `root` tanpa kata sandi.
5. Buka `http://localhost/sim%20umkm%20multitenant/`.
6. Daftarkan toko atau akun pelanggan dari halaman **Gabung UMKM**. Tenant baru berstatus `trial`.

### Membuat akun super admin

Setelah skema diimpor, jalankan skrip satu kali dari PowerShell. Gunakan kata sandi unik minimal 12 karakter dan jangan menyimpannya di source code:

```powershell
$env:SIM_ADMIN_EMAIL = 'admin@example.local'
$env:SIM_ADMIN_PASSWORD = 'ganti-dengan-kata-sandi-kuat'
& 'C:\xamppp\php\php.exe' 'C:\xamppp\htdocs\sim umkm multitenant\scripts\create_super_admin.php'
Remove-Item Env:\SIM_ADMIN_EMAIL
Remove-Item Env:\SIM_ADMIN_PASSWORD
```

Super admin dapat mengubah status tenant melalui menu **Platform**. Pendaftaran publik hanya membuat akun tenant dan pelanggan, bukan akun staf/kurir atau super admin.

### Membuat toko contoh (opsional)

Setelah mengimpor skema, jalankan perintah berikut satu kali dari PowerShell untuk membuat tiga tenant DEMO, akun admin toko, kategori, dan produk contoh. Skrip mencetak kata sandi acak yang berbeda untuk setiap akun; simpan saat ditampilkan. Akun pelanggan tetap dibuat dari halaman **Gabung UMKM**.

```powershell
& 'C:\xamppp\php\php.exe' 'C:\xamppp\htdocs\sim umkm multitenant\scripts\create_demo_stores.php'
```

Toko dan produk yang dibuat sengaja berlabel `Demo`, menggunakan alamat serta nomor kontak contoh, dan tidak mewakili usaha sungguhan. Koordinat pada toko contoh hanya titik perkiraan untuk demonstrasi. Ganti informasi, alamat, koordinat, harga, dan stok sebelum penggunaan sungguhan. Skrip membuat semua contoh dalam satu transaksi dan berhenti tanpa mengubah data jika slug/email contoh sudah terdaftar.

Untuk menambahkan 30 toko demo berbeda dengan katalog dan akun admin masing-masing, jalankan skrip berikut satu kali. Simpan semua password yang dicetak karena tidak dapat ditampilkan ulang. Setiap toko demo tambahan memiliki 3 menu contoh dan data lokasi perkiraan.

```powershell
& 'C:\xamppp\php\php.exe' 'C:\xamppp\htdocs\sim umkm multitenant\scripts\add_demo_stores.php'
```

Skrip menambahkan toko dalam satu transaksi dan berhenti tanpa perubahan jika data toko demo tersebut sudah ada. Toko demo menggunakan alamat, nomor kontak, harga, stok, dan koordinat contoh; jangan digunakan untuk menerima pesanan sungguhan sebelum diperiksa dan disesuaikan.

### Mengisi katalog makanan dan minuman contoh

Jika tiga toko contoh sudah dibuat, jalankan skrip berikut untuk mengisi menu khas Lampung dan minuman kekinian, lengkap dengan harga, stok awal, opsi tambahan, serta ilustrasi lokal:

```powershell
& 'C:\xamppp\php\php.exe' 'C:\xamppp\htdocs\sim umkm multitenant\scripts\seed_demo_catalog.php'
```

Skrip aman dijalankan ulang, mempertahankan akun toko dan jumlah stok yang sudah ada, serta berhenti jika produk contoh sudah memiliki riwayat pesanan. Gambar menu adalah ilustrasi SVG buatan lokal, bukan foto produk asli. Menu, popularitas, harga, stok, alamat, dan koordinat hanya untuk demonstrasi; periksa dan sesuaikan dengan kondisi usaha sebelum menerima pesanan sungguhan.

## Catatan operasional

- Semua produk, harga, tenant, dan ongkir dihitung ulang di server ketika pesanan dibuat. Stok dikunci dan dikurangi saat toko mengonfirmasi pesanan; pembatalan sebelum pengantaran mengembalikan stok.
- Ongkir demo menggunakan Rp 3.000 per kilometer dengan minimum Rp 5.000. Koordinat pelanggan harus berada dalam rentang wilayah Bandar Lampung yang ditetapkan aplikasi.
- Gunakan pin lokasi usaha di peta untuk mengambil koordinat GPS yang benar. Angka latitude/longitude contoh hanya untuk uji coba dan bukan jaminan alamat toko sebenarnya.
- Pilihan QRIS, DANA, dan transfer masih berupa pencatatan manual. Aplikasi **belum** terhubung ke payment gateway, webhook, peta, atau layanan geocoding. Admin toko hanya boleh menandai pembayaran lunas setelah dana benar-benar diterima.
- Petunjuk DANA dan transfer SeaBank/BRI/BNI pada `config.php` dipakai bersama oleh ketiga toko demo sesuai permintaan pemilik akun. QRIS belum memiliki gambar kode; pelanggan diminta meminta kode langsung ke toko. Ganti informasi pembayaran di konfigurasi sebelum toko dipakai pemilik lain atau dibuka untuk penggunaan sungguhan.
- Referensi `districts` berisi satu contoh kelurahan untuk tiap kecamatan. Lengkapi/validasi data kelurahan dan kode pos resmi sebelum dipakai secara operasional.
- Untuk deployment publik, atur kredensial database non-root, HTTPS, backup database, kebijakan langganan, dan konfigurasi batas akses yang sesuai.
