# TASKS.md — Checklist Eksekusi Bertahap (MVP)

Gunakan file ini untuk memandu AI Coding Agent mengerjakan proyek secara bertahap (**1 tugas per sesi**). Ubah `[ ]` menjadi `[x]` setelah fitur teruji berjalan tanpa error.

---

## Fase 1: Fondasi Sistem, Database & Autentikasi
- [x] **T-01: Inspeksi Database Existing & Konfigurasi Dasar**
  - Periksa koneksi database `umkm_connect`, struktur tabel `users` existing, dan jalankan `php artisan migrate:status`.
  - Siapkan struktur folder `app/Services/` (`Business`, `Inventory`, `Order`, `Finance`, `Analytics`) dan file `public/assets/css/app.css` + `public/assets/js/app.js`.
- [x] **T-02: Migrasi Skema MVP & Seeder Master Data**
  - Buat migration sesuai `docs/DATABASE_SCHEMA.md` (`categories`, `businesses`, `products`, `inventories`, `stock_movements`, `suppliers`, `purchase_orders`, `purchase_items`, `carts`, `cart_items`, `orders`, `order_items`, `payments`, `financial_transactions`, `ai_recommendations`).
  - Buat `CategorySeeder` (Kuliner, Kerajinan, Fashion, Desain Grafis, Fotografi & Video) dan akun `AdminSeeder`.
- [x] **T-03: Master Layout Blade & Komponen UI**
  - Implementasikan CSS Variables di `public/assets/css/app.css`.
  - Buat `layouts/public.blade.php`, `layouts/dashboard.blade.php`, `layouts/admin.blade.php`, serta komponen `<x-alert>`, `<x-status-badge>`, `<x-metric-card>`, dan `<x-empty-state>`.
- [x] **T-04: Autentikasi Multi-Role & Onboarding Profil UMKM**
  - Buat registrasi dengan pilihan peran (`customer`, `umkm_owner`, `creative_partner`), login, dan middleware pengecekan role.
  - Buat halaman pendaftaran/edit profil usaha (`businesses`) dengan status default `pending`.
- [x] **T-05: Panel Admin & Verifikasi UMKM**
  - Buat halaman daftar pengajuan UMKM/Mitra Kreatif untuk role `admin` beserta aksi ubah status (`approved`, `revision_required`, `rejected`) dan catatan verifikasi.

---

## Fase 2: Operasional Bisnis (Produk, Jasa Kreatif & Inventori)
- [x] **T-06: CRUD Produk Fisik & Jasa Kreatif**
  - Implementasikan pengelolaan item milik UMKM dengan isolasi `business_id` dan `ProductPolicy`.
  - Pisahkan logika input antara `item_type = physical` (wajib stok awal, stok minimum, lead time) dan `item_type = creative_service` (tanpa stok).
- [x] **T-07: Manajemen Inventori & Mutasi Stok**
  - Buat `InventoryService` untuk mencatat setiap penambahan/pengurangan stok ke `stock_movements` dalam `DB::transaction`.
  - Buat tampilan riwayat mutasi stok dan fitur penyesuaian stok manual (`adjustment`).
- [x] **T-08: Manajemen Pemasok & Purchase Order**
  - Buat CRUD `suppliers` dan pencatatan `purchase_orders`.
  - Saat status PO diubah menjadi `received`, otomatis tambah stok produk terkait (`purchase_in`) dan catat pengeluaran ke `financial_transactions` (`expense`).

---

## Fase 3: Digital Marketplace & Transaksi Multi-Toko
- [x] **T-09: Landing Page, Katalog Marketplace & Filter Wilayah**
  - Tampilkan hanya produk/jasa dari usaha berstatus `approved`.
  - Implementasikan pencarian nama item, filter kategori, filter kota/kecamatan (`city`/`district`), dan halaman profil toko publik.
- [x] **T-10: Keranjang Belanja Multi-Toko**
  - Buat fitur tambah/ubah/hapus item keranjang (`carts`, `cart_items`) untuk customer, dengan validasi status produk/usaha dan batas stok.
  - Kelompokkan ringkasan keranjang berdasarkan `business_id` serta hitung subtotal toko dan grand total.
- [x] **T-11: Checkout Multi-Toko, Pemecahan Pesanan & Riwayat Pesanan Konsumen**
  - Validasi keranjang dan stok terkini, pecah checkout per `business_id`, simpan snapshot item serta pembayaran awal `unpaid`, lalu kosongkan keranjang tanpa memotong stok.
  - Sediakan riwayat/detail pesanan konsumen, instruksi rekening transfer, dan pembatalan pesanan `pending_payment` dengan isolasi pemilik.

---

## Fase 4: Fulfillment Pesanan, POS & Keuangan
- [x] **T-12: Unggah Bukti Pembayaran Manual, Verifikasi & Pemotongan Stok**
  - Sediakan unggah dan unggah ulang bukti pembayaran manual oleh konsumen serta verifikasi/penolakan oleh pemilik usaha.
  - Saat pembayaran diverifikasi, catat mutasi `sale_out` dan kurangi stok fisik secara atomik; jasa kreatif tidak menggunakan inventaris.
- [x] **T-13: Fulfillment Pesanan Masuk & Kasir Offline (POS)**
  - Batasi perubahan status pesanan pada transisi berurutan `paid` → `processing` → `ready` → `completed` dengan otorisasi pemilik usaha.
  - Sediakan transaksi POS untuk pelanggan walk-in atau pelanggan terdaftar, simpan snapshot pesanan dan pembayaran terverifikasi, serta catat `sale_out` atomik hanya untuk produk fisik.
- [x] **T-14: Keuangan, Pencatatan Pemasukan Otomatis & Laporan Arus Kas**
  - Catat pemasukan, pengeluaran, dan modal manual serta pemasukan otomatis yang idempoten saat pesanan marketplace/POS selesai; pertahankan pengeluaran otomatis dari PO.
  - Tampilkan KPI arus kas, laba operasional, estimasi HPP/laba kotor, dan buku kas berfilter periode serta jenis transaksi dengan isolasi `business_id`.

---

## Fase 5: Regional Dashboard, Seeding Demo & Finalisasi Kompetisi
- [x] **T-15: Regional Economic Dashboard (Agregat Publik)**
  - Buat halaman statistik ekosistem daerah: jumlah UMKM terverifikasi per kategori, sebaran wilayah (`city`/`district`), produk lokal unggulan, dan total perputaran transaksi ekosistem.
- [x] **T-16: DemoDatasetSeeder & Uji End-to-End**
  - Buat `DemoDatasetSeeder` berisi 8–10 UMKM simulasi (kuliner, kerajinan, fashion, jasa kreatif), produk, dan 50+ riwayat transaksi historis agar grafik BI dan prediksi AI langsung terlihat hidup saat demonstrasi juri.
  - Jalankan pengujian skenario lintas-tenant (memastikan UMKM A tidak bisa mengakses data UMKM B).