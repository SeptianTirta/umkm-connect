# MVP_PRD.md — Product Requirements Document (Functional MVP)

Dokumen ini mengunci ruang lingkup **Functional MVP UMKM CONNECT** (Prioritas P0 + fondasi katalog kreatif). Fitur di luar dokumen ini dianggap *out-of-scope* untuk fase MVP.

---

## 1. Tujuan MVP
Membuktikan satu siklus ekosistem bisnis lokal yang utuh dan berjalan secara fungsional:
> **UMKM mendaftar & diverifikasi -> Mengelola produk/jasa & stok -> Pembeli bertransaksi di Marketplace (multi-toko) -> UMKM verifikasi bayar & kelola keuangan -> Sistem menghasilkan rekomendasi stok & profitabilitas berbasis data aktual.**

---

## 2. Aktor & Hak Akses (Roles)
1. **`admin` (Platform Administrator):** Memverifikasi pengajuan UMKM, mengelola kategori global, memantau dashboard agregat regional.
2. **`umkm_owner` (Pemilik Usaha):** Mengelola profil usaha, produk/jasa, inventori, pemasok, pesanan masuk, verifikasi pembayaran, keuangan, dan melihat analitik AI.
3. **`creative_partner` (Pelaku Jasa Kreatif):** Memiliki profil usaha kategori kreatif, mengelola portofolio dan paket layanan kreatif (tanpa stok fisik), serta menerima pesanan jasa.
4. **`customer` (Konsumen / Mitra Lokal):** Menjelajah marketplace regional, memfilter produk/jasa berdasarkan kategori & wilayah, mengelola keranjang lintas toko, checkout, dan mengunggah bukti transfer.

---

## 3. Spesifikasi Fitur Inti (Scope P0)

### F-01: Autentikasi & Onboarding UMKM
- **Input:** Data registrasi akun (`name`, `email`, `password`, `role`), dilanjutkan form profil usaha (`business_name`, `category_id`, `business_type` [`product` | `creative`], `district`, `city`, `address`, `phone`, `bank_account_info`, `description`).
- **Aturan Bisnis:**
  - Akun baru dengan peran `umkm_owner` atau `creative_partner` berstatus awal `pending`.
  - Admin mengubah status menjadi `approved`, `revision_required`, atau `rejected`.
  - Hanya usaha berstatus `approved` yang muncul di publik dan dapat bertransaksi.
- **Output:** Akun aktif dan isolasi tenant `business_id` terbentuk.

### F-02: Manajemen Produk Fisik & Jasa Kreatif
- **Input:** `name`, `category_id`, `item_type` (`physical` | `creative_service`), `price`, `cost_price` (HPP), `description`, `image`, serta khusus `physical`: `initial_stock`, `min_stock`, `lead_time_days`.
- **Aturan Bisnis:**
  - Item `physical` otomatis membuat record di tabel `inventories` dan mencatat saldo awal ke `stock_movements` (`type: initial`).
  - Item `creative_service` tidak memiliki record stok dan selalu tersedia selama status `is_active = true`.
- **Output:** Katalog item tampil di dashboard UMKM dan etalase toko publik.

### F-03: Manajemen Persediaan & Pembelian (Purchasing)
- **Input:** Data pemasok (`suppliers`), pencatatan pembelian masuk (`purchase_orders` -> status `received`), atau penyesuaian stok manual (`adjustment`).
- **Aturan Bisnis:**
  - Setiap perubahan kuantitas stok wajib mencatat baris baru di `stock_movements` lengkap dengan `reference_type`, `reference_id`, `qty_change`, dan `balance_after`.
  - Stok tidak boleh bernilai negatif (`< 0`).
  - Peringatan muncul di dashboard jika `current_stock <= min_stock`.
- **Output:** Riwayat mutasi stok teraudit dan nilai persediaan terhitung otomatis.

### F-04: Digital Marketplace & Multi-Store Checkout
- **Input:** Pencarian kata kunci, filter `city`/`district`, filter `category_id`, tambah ke keranjang (`carts`), dan proses checkout.
- **Aturan Bisnis:**
  - Customer dapat memasukkan item dari beberapa UMKM berbeda ke dalam satu keranjang.
  - Saat checkout, sistem **wajib memecah pesanan menjadi sub-pesanan terpisah per `business_id`** (`orders` memiliki `order_group_code` yang sama, namun `order_number` dan pengelolaan status terpisah per toko).
  - Stok divalidasi ulang saat checkout. Jika stok item `physical` kurang, checkout ditolak dengan pesan spesifik.
  - Metode pembayaran MVP: Transfer manual ke rekening UMKM + unggah file bukti transfer (`payment_proof`).
- **Output:** Pesanan terbentuk dengan status `pending_payment` -> `proof_submitted`.

### F-05: Pemrosesan Pesanan & Pencatatan Keuangan
- **Input:** UMKM memeriksa bukti bayar lalu menekan tombol **Verifikasi Pembayaran**, memproses pesanan (`processing` -> `ready` -> `completed`), serta mencatat pemasukan/pengeluaran manual (`financial_transactions`).
- **Aturan Bisnis:**
  - Saat pembayaran diubah menjadi `verified`:
    1. Status pesanan berubah menjadi `paid`.
    2. Jika item bertipe `physical`, stok berkurang dan tercatat di `stock_movements` (`type: sale_out`).
    3. Otomatis tercatat sebagai `income` di `financial_transactions` sebesar total pesanan.
  - Jika pesanan dibatalkan setelah `verified`, stok dikembalikan (`type: return_in`) dan dicatat transaksi pembalik (`expense` / refund).
  - UMKM dapat mencatat pengeluaran operasional manual (listrik, kemasan, bahan baku, modal) di modul keuangan.
- **Output:** Laporan ringkasan Pemasukan, Pengeluaran, Laba Kotor/Bersih, dan Arus Kas periode berjalan.

### F-06: AI & Business Intelligence Engine
- **Komponen Wajib MVP (Berbasis Data Aktual):**
  1. **AI Stock Recommendation:** Menghitung kebutuhan restock dengan rumus:
     $$Q_{reorder} = \max(0, (D \times T) + SS - S)$$
     *(di mana $D$ = rata-rata penjualan harian 14/30 hari terakhir, $T$ = `lead_time_days`, $SS$ = `min_stock` sebagai safety stock, $S$ = `current_stock`)*.
  2. **Sales Forecasting Sederhana:** Menggunakan *Simple Moving Average (SMA)* 7 hari/30 hari untuk memproyeksikan tren penjualan periode berikutnya.
  3. **Profitability & Cross-Collaboration Insight:** Mengidentifikasi produk dengan margin tinggi (`(price - cost_price) / price`) namun volume penjualan rendah, lalu merekomendasikan promosi atau kolaborasi jasa kreatif (misal: foto produk/desain kemasan dari direktori `creative_partner`).
  4. **AI Business Assistant (Interactive Q&A Panel):** Antarmuka tanya-jawab cepat (dengan tombol pertanyaan siap klik + input teks) yang menjawab pertanyaan seputar stok kritis, produk terlaris, laba bulan ini, dan saran restock berdasarkan angka riil dari `AnalyticsService`.

### F-07: Regional Economic Dashboard (Publik / Agregat)
- **Output:** Menampilkan statistik agregat platform tanpa membocorkan data finansial privat per toko:
  - Total UMKM aktif terverifikasi & pelaku kreatif.
  - Distribusi UMKM per kategori dan wilayah (`city`/`district`).
  - Daftar produk/jasa lokal unggulan.
  - Total volume transaksi lokal yang berhasil difasilitasi ekosistem.

---

## 4. State Machine Status Utama
- **Status Verifikasi Bisnis (`businesses.verification_status`):**
  `pending` -> `approved` | `revision_required` | `rejected`
- **Status Pesanan (`orders.status`):**
  `pending_payment` -> `paid` -> `processing` -> `ready` -> `completed` (atau `cancelled`)
- **Status Pembayaran (`payments.status`):**
  `unpaid` -> `proof_submitted` -> `verified` | `rejected`

---

## 5. Kriteria Penerimaan (Acceptance Criteria MVP)
1. UMKM A tidak bisa mengakses, mengedit, atau melihat data produk, order, dan keuangan UMKM B melalui manipulasi URL ID.
2. Checkout keranjang berisi produk dari Toko A dan Toko B menghasilkan 2 nomor pesanan berbeda dengan 1 kode grup checkout.
3. Stok produk fisik tidak berkurang saat `pending_payment`, dan langsung berkurang serta tercatat di `stock_movements` dan `financial_transactions` saat pembayaran diverifikasi (`verified`).
4. Jasa kreatif dapat dibeli tanpa error validasi stok.
5. Rekomendasi AI di dashboard berubah secara dinamis ketika data penjualan atau stok diubah.