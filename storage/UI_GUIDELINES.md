# UI_GUIDELINES.md — Standar Antarmuka & Pengalaman Pengguna (Vanilla CSS + Blade)

Dokumen ini memastikan tampilan **UMKM CONNECT** konsisten, ringan, responsif, dan inklusif tanpa menggunakan framework CSS eksternal (tanpa Tailwind/Bootstrap).

---

## 1. Filosofi Desain: "Clean, Trustworthy & Inclusive"
- **Target Pengguna Beragam:** Antarmuka harus mudah dipahami oleh pelaku UMKM dengan literasi digital dasar sekaligus terlihat profesional dan berbasis data bagi juri kompetisi.
- **Ringan & Cepat:** Menggunakan sistem grid CSS modern (`display: grid` & `flexbox`) dengan satu file stylesheet terpusat (`public/assets/css/app.css`) dan skrip interaksi minimal (`public/assets/js/app.js`).
- **Dilarang Inline CSS:** Hindari atribut `style="..."` atau blok `<style>` di dalam file `.blade.php`. Gunakan kelas utilitas dan komponen yang didefinisikan di `app.css`.

---

## 2. Design Tokens (CSS Variables)
Wajib didefinisikan di `:root` pada bagian paling atas `public/assets/css/app.css`:

```css
:root {
  /* Warna Utama - Merepresentasikan Pertumbuhan Ekonomi Lokal */
  --color-primary: #0f766e;        /* Deep Teal */
  --color-primary-hover: #115e59;
  --color-primary-soft: #ccfbf1;

  /* Warna Aksen - Energi & Kreativitas */
  --color-accent: #d97706;         /* Warm Amber */
  --color-accent-soft: #fef3c7;

  /* Warna Netral & Permukaan */
  --color-bg: #f8fafc;             /* Slate 50 */
  --color-surface: #ffffff;
  --color-border: #e2e8f0;         /* Slate 200 */
  --color-text-main: #0f172a;      /* Slate 900 */
  --color-text-muted: #475569;     /* Slate 600 */

  /* Warna Status Semantik */
  --color-success: #15803d;
  --color-success-bg: #dcfce7;
  --color-warning: #b45309;
  --color-warning-bg: #fef3c7;
  --color-danger: #b91c1c;
  --color-danger-bg: #fee2e2;
  --color-info: #0369a1;
  --color-info-bg: #e0f2fe;

  /* Tipografi & Ukuran */
  --font-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  --radius-sm: 6px;
  --radius-md: 10px;
  --radius-lg: 14px;
  --shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.06);
  --shadow-md: 0 4px 12px rgba(15, 23, 42, 0.08);
  --sidebar-width: 260px;
}
```

---

## 3. Struktur Layout Blade (`resources/views/layouts/`)
Gunakan tepat **3 master layout** berikut:

1. **`layouts/public.blade.php`**
   - **Untuk:** Landing Page, Katalog Marketplace, Detail Toko/Produk, Direktori Jasa Kreatif, Regional Economic Dashboard, serta halaman Auth (Login/Register).
   - **Struktur:** Top Navbar (Logo, Pencarian Cepat, Filter Wilayah, Menu Direktori, Tombol Keranjang dengan counter, Tombol Masuk/Dashboard) + Main Container (`max-width: 1200px`) + Footer Ringkas.

2. **`layouts/dashboard.blade.php`**
   - **Untuk:** Panel operasional `umkm_owner` dan `creative_partner`.
   - **Struktur:**
     - **Sidebar Kiri (260px, collapsible di mobile):** Ringkasan Dashboard, Produk & Jasa, Stok & Pembelian, Pesanan Masuk (dengan badge jumlah pesanan baru), Keuangan & Arus Kas, AI Business Assistant, Profil Usaha.
     - **Topbar:** Nama Usaha + Lencana Status Verifikasi (`Approved` / `Pending`), tombol cepat *"Lihat Toko Publik"*, dan menu Logout.

3. **`layouts/admin.blade.php`**
   - **Untuk:** Panel `admin` platform.
   - **Struktur:** Sidebar khusus Admin (Overview Ekosistem, Verifikasi UMKM, Master Kategori, Moderasi) + Konten Utama.

---

## 4. Standar Aksesibilitas & Inklusivitas UMKM
1. **Ukuran Target Sentuh (`Touch Target`):** Semua tombol aksi utama (`.btn`), tautan navigasi, dan input form wajib memiliki tinggi minimal **`44px`** agar nyaman digunakan oleh pelaku usaha melalui layar ponsel.
2. **Label Formulir Eksplisit:** Jangan hanya mengandalkan `placeholder`. Setiap `<input>` dan `<select>` wajib memiliki `<label>` di atasnya dengan bahasa Indonesia yang lugas (misal: *"Harga Jual (Rp)"*, *"Batas Stok Minimum"*).
3. **Hierarki Informasi KPI:** Pada Dashboard UMKM, tampilkan maksimal **4 kartu metrik utama** di baris pertama (`Penjualan Bulan Ini`, `Pesanan Perlu Diproses`, `Produk Stok Menipis`, `Estimasi Laba Bersih`), diikuti panel **Rekomendasi AI** yang menonjol dengan latar `--color-primary-soft`.

---

## 5. Komponen Blade Reusable (`resources/views/components/`)
Agent wajib membuat dan menggunakan kembali komponen berikut agar kode tampilan ringkas:
- `<x-alert />` — Menampilkan flash message `success`, `error`, atau `warning` dari session Laravel.
- `<x-status-badge :status="$order->status" />` — Mengonversi status database (`pending_payment`, `paid`, `approved`, dll.) menjadi label bahasa Indonesia beserta warna badge semantik yang konsisten.
- `<x-metric-card title="..." value="..." subtitle="..." />` — Kartu angka statistik untuk Dashboard UMKM dan Regional Dashboard.
- `<x-empty-state title="..." description="..." actionUrl="..." actionLabel="..." />` — Tampilan ramah saat tabel/katalog belum memiliki data.