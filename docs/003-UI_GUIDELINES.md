# UI & UX Design Guidelines: UMKM Connect

**Versi Dokumen:** 2.0 (Sinkronisasi Implementasi Laravel Blade)  
**Target Platform:** Web Responsif (Desktop `1440px` & Mobile-First `390px` / `<= 768px`)  
**Tujuan:** Panduan standar desain antarmuka, token visual, arsitektur informasi, aksesibilitas, dan pemetaan ke route Laravel existing untuk **UMKM CONNECT**.

---

## 1. Filosofi & Prinsip Utama Desain

Platform ini menghubungkan dua sisi ekosistem dalam satu antarmuka terpadu: **etalase belanja berbasis cerita** bagi pembeli dan **dashboard operasional ringan** bagi pelaku UMKM.

1. **Empati & Inklusivitas:** Dirancang ramah bagi pelaku usaha dengan beragam tingkat literasi digital. **Dilarang menggunakan ikon tunggal tanpa label teks** (seluruh tombol aksi, tab bottom bar, dan navigasi wajib memiliki label teks eksplisit atau pendamping visual yang jelas). Gunakan istilah bahasa Indonesia yang membumi dan pastikan ukuran elemen mudah dibaca serta disentuh.
2. **Alur Maksimal 3 Langkah:** Proses krusial—mulai dari mencari produk hingga checkout, atau mencatat transaksi pada Kasir POS—harus selesai dalam maksimal 3 langkah utama.
3. **Kejelasan Nilai & Dampak:** Proposisi nilai platform, status verifikasi usaha, dan indikator dampak ekonomi lokal harus langsung terlihat tanpa perlu menggulir halaman terlalu jauh.
4. **Identitas Lokal Modern:** Menggabungkan kehangatan visual produk Nusantara (`Warm Sand` & `Terracotta Warm`) dengan struktur tata letak digital yang bersih, terpercaya, dan profesional (`Deep Nusantara Navy`).

---

## 2. Arsitektur Informasi & Pemetaan Route Laravel Existing

Agar dokumentasi UI/UX selalu sinkron dengan implementasi di `routes/web.php` dan tidak merusak controller maupun test otomatis, setiap halaman dipetakan ke route Laravel resmi berikut:

### A. Sisi Publik & Pembeli (Discovery & Transaksi)
| Konsep Halaman | Route Laravel (`routes/web.php`) | Nama Route | Keterangan Implementasi |
| :--- | :--- | :--- | :--- |
| **Beranda (Storytelling Landing Page)** | `GET /` | `home` | Hero 2 kolom asimetris `#F9F6F0`, bilah pencarian terpadu, 3 kartu metrik dampak, 6 kartu Kategori Cepat, kurasi produk `4:3`, **Sorotan Cerita UMKM**, dan Banner 3 Langkah Ajakan Mitra. |
| **Eksplorasi Produk & Jasa** | `GET /catalog` | `marketplace.catalog` | Filter kata kunci (`q`), jenis item (`type`), kategori (`category`), wilayah (`city`, `district`), dan pengurutan (`sort`). |
| **Direktori Jasa Kreatif & Kolaborasi** | `GET /creative-services` | `marketplace.creative` | Katalog khusus layanan mitra kreatif (`creative_service`) untuk kolaborasi peningkatan kualitas brand UMKM. |
| **Dashboard Ekonomi Regional** | `GET /regional` | `marketplace.regional` | Statistik agregat UMKM terverifikasi, distribusi kota/kabupaten, dan sebaran kategori. |
| **Detail Produk / Jasa** | `GET /stores/{business:slug}/items/{productSlug}` | `marketplace.item.show` | Galeri foto rasio `4:3`, tab interaktif (*Deskripsi Produk*, *Cerita & Proses Produksi*, *Info Toko*), stepper kuantitas `- 1 +` dengan kalkulasi estimasi subtotal, serta kartu identitas pembuat usaha. |
| **Profil & Cerita UMKM** | `GET /stores/{business:slug}` | `marketplace.store.show` | Header cerita perjalanan usaha (*storytelling*), lokasi bengkel/dapur produksi, dan katalog lengkap toko. |
| **Keranjang & Checkout Multi-Toko** | `GET /cart`, `GET /checkout` | `cart.index`, `checkout.index` | Ringkasan keranjang terkelompok per `business_id`, checkout multi-toko dengan pemecahan pesanan otomatis. |
| **Pelacakan & Pembayaran Pesanan** | `GET /orders`, `GET /orders/{order}` | `orders.index`, `orders.show` | Riwayat transaksi konsumen, tombol salin rekening (`[data-copy]`), unggah bukti transfer, dan pembatalan pesanan dengan modal konfirmasi. |

### B. Sisi Pelaku UMKM (Merchant Dashboard)
| Konsep Halaman | Route Laravel (`routes/web.php`) | Nama Route | Keterangan Implementasi |
| :--- | :--- | :--- | :--- |
| **Ringkasan Usaha** | `GET /dashboard` | `dashboard` | Kartu metrik usaha (pemasukan, pesanan aktif, peringatan stok menipis, arus kas) dan tren penjualan 7 hari. |
| **Kasir Digital (Split-Screen Quick POS)** | `GET /dashboard/pos`, `POST /dashboard/pos` | `dashboard.pos.create`, `dashboard.pos.store` | Antarmuka *split-screen* (`65%` katalog kartu produk + filter kategori & pencarian; `35%` panel keranjang sticky), metode `cash`/`qris`/`manual_transfer`, dan modal konfirmasi transaksi. Struktur form tetap menggunakan `items[index][product_id]` & `items[index][qty]`. |
| **Manajemen Produk & Jasa** | `RESOURCE /dashboard/products` | `dashboard.products.*` | Tambah/ubah item fisik & jasa kreatif beserta harga modal vs harga jual. |
| **Inventaris, Pemasok & PO** | `/dashboard/inventories`, `/dashboard/suppliers`, `/dashboard/purchase-orders` | `dashboard.inventories.*`, `dashboard.suppliers.*`, `dashboard.purchase-orders.*` | Manajemen mutasi stok (`stock_movements`), daftar pemasok, dan penerimaan Purchase Order. |
| **Pesanan Masuk** | `GET /dashboard/orders`, `GET /dashboard/orders/{order}` | `dashboard.orders.index`, `dashboard.orders.show` | Verifikasi bukti pembayaran dan pembaruan status fulfillment berurutan (`paid` → `processing` → `ready` → `completed`). |
| **Laporan Arus Kas** | `GET /dashboard/finance` | `dashboard.finance.index` | Rekap pemasukan otomatis (POS + Marketplace), pengeluaran PO, dan pencatatan kas manual. |
| **AI Business Assistant** | `GET /dashboard/ai-assistant` | `dashboard.ai.index` | Rekomendasi restock deterministik, proyeksi penjualan, dan saran kolaborasi kreatif. |
| **Pengaturan Toko** | `GET /dashboard/business` | `dashboard.business.edit` | Profil usaha, rekening pencairan dana, dan status verifikasi mitra. |

### C. Sisi Kurator / Admin Ekosistem
| Konsep Halaman | Route Laravel (`routes/web.php`) | Nama Route | Keterangan Implementasi |
| :--- | :--- | :--- | :--- |
| **Overview Ekosistem** | `GET /admin/dashboard` | `admin.dashboard` | Ringkasan total usaha, antrean verifikasi pending, dan komposisi peran pengguna. |
| **Kurasi & Verifikasi Mitra** | `GET /admin/businesses`, `PATCH /admin/businesses/{business}/verify` | `admin.businesses.index`, `admin.businesses.verify` | Validasi profil calon mitra UMKM (`approved`, `revision_required`, `rejected`) dengan catatan kurator. |

---

## 3. Design System & Token Visual

### A. Palet Warna (Color Tokens)
Kombinasi warna gelap yang profesional dengan aksen terakota hangat dan latar krem lembut untuk kenyamanan mata.

| Peran Warna | Nama Token | Kode Hex | CSS Variable | Penggunaan Utama |
| :--- | :--- | :--- | :--- | :--- |
| **Primary (Brand)** | `Deep Nusantara Navy` | `#162B49` | `--color-primary` | Sidebar dashboard (`#162B49`), teks judul utama, header navigasi, tombol sekunder kontras. |
| **Accent (CTA)** | `Terracotta Warm` | `#D9532F` | `--color-accent` | Tombol aksi utama (*Jelajahi Katalog*, *Daftar Mitra UMKM*, *Bayar & Simpan Transaksi*), indikator aktif. |
| **Secondary** | `Slate Teal` | `#526D82` | `--color-secondary` | Elemen pendukung, ikon kategori, border aktif ringan, sub-navigasi, label metadata. |
| **Surface / Canvas** | `Warm Sand` | `#F9F6F0` | `--color-sand` | Latar belakang hero section, kartu **Sorotan Cerita UMKM**, permukaan lembut bernuansa lokal. |
| **Background** | `Pure Off-White` | `#FFFFFF` | `--color-surface` | Latar belakang kartu produk, panel transaksi POS, topbar, dan form utama. |
| **Semantic: Success** | `Sage Emerald` | `#1E7E5A` | `--color-success` | Badge *Terverifikasi*, indikator `• ONLINE`, status transaksi berhasil, dan stok aman. |
| **Semantic: Warning** | `Amber Gold` | `#D9822B` | `--color-warning` | Peringatan *Stok Menipis* dan status menunggu verifikasi. |
| **Semantic: Error** | `Crimson Alert` | `#C93B3B` | `--color-danger` | Pesan kesalahan input, stok habis, dan pembatalan transaksi. |

### B. Tipografi (Typography Scale)
Gunakan stack font lokal berkecepatan tinggi tanpa CDN eksternal: `'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif` untuk antarmuka, dan `'Lora', Georgia, serif` (opsional) untuk kutipan cerita pelaku usaha.

* **Display / Hero Title:** `40px` (Desktop) / `28px` (Mobile) — *Bold (700)*, Line Height `1.2`
* **Heading 1 (Page Title):** `32px` (Desktop) / `24px` (Mobile) — *Bold (700)*, Line Height `1.25`
* **Heading 2 (Section Title):** `24px` (Desktop) / `20px` (Mobile) — *SemiBold (600)*, Line Height `1.3`
* **Heading 3 (Card Title):** `18px` — *SemiBold (600)*, Line Height `1.4`
* **Body Large:** `16px` — *Regular (400)*, Line Height `1.5` *(Standar minimum teks paragraf)*
* **Body Small / Metadata:** `14px` — *Regular (400) / Medium (500)*, Line Height `1.4` *(Lokasi, kategori, label input)*
* **Caption / Badge:** `12px` — *SemiBold (600)*, Line Height `1.2` *(Status verifikasi, tag jenis item)*

### C. Grid, Layout & Spacing (8pt Grid)
* **Desktop Frame:** Maksimum kontainer `1280px`–`1440px` (12 kolom, *gutter* `24px`).
* **Mobile Frame:** `<= 768px` (target referensi `390px`, padding horizontal `16px`, *gutter* `16px`).
* **Skala Spasi (8pt Grid):** Gunakan kelipatan `8px` (`8px`, `16px`, `24px`, `32px`, `48px`, `64px`) untuk konsistensi jarak antar komponen.
* **Border Radius:**
  * Kartu & Kontainer Besar: `12px` (`--radius-card`)
  * Tombol & Input Form: `8px` (`--radius-control`)
  * Badge & Chip Filter: `999px` (`--radius-pill`)

---

## 4. Spesifikasi Struktur Halaman Utama

### A. Storytelling Landing Page (`/`)
1. **Top Navbar (Sticky, tinggi `72px`):**
   * *Kiri:* Logo brand (`UC` + `UMKM CONNECT`).
   * *Tengah:* Bilah pencarian ringkas (`q` & `city`) dan tautan navigasi utama (*Katalog*, *Jasa Kreatif*, *Data Regional*).
   * *Kanan:* Tombol sekunder *Masuk* dan tombol utama kontras Terracotta (`#D9532F`) *Daftar Mitra UMKM* (atau tombol *Dashboard* / *Pesanan Saya* & *Keranjang* saat login).
2. **Hero Section (2 Kolom Asimetris di atas `#F9F6F0` Warm Sand):**
   * *Kolom Kiri:* Eyebrow ekosistem lokal, headline solusi pemberdayaan (`40px`), subheadline 2 baris, bilah pencarian terpadu (kata kunci + pilihan kategori/wilayah), CTA Terracotta & Navy, serta **3 Kartu Metrik Dampak** (UMKM Terverifikasi, Produk Fisik, Jasa Kreatif).
   * *Kolom Kanan:* Kolase visual/sorotan ekosistem usaha lokal & keunggulan (*Kurasi Terverifikasi*, *Transaksi Transparan*, *Dukungan Mitra Kreatif*).
3. **Kategori Cepat:** Baris berisi **6 kartu Kategori Cepat** dengan ikon SVG lokal dan label teks jelas (misal: *Kuliner*, *Kerajinan*, *Fashion / Wastra*, *Desain Grafis*, *Fotografi & Video*, serta *Semua Katalog*).
4. **Kurasi Produk Unggulan & Jasa Kreatif:** Grid 4 kolom (Desktop) / 2 kolom (Mobile). Tiap kartu berisi foto rasio `4:3`, badge *Terverifikasi* / jenis item, nama produk, nama toko & kota asal, harga tebal, dan aksi cepat lihat detail.
5. **Sorotan Cerita UMKM:** Kontainer horizontal berlatar `#F9F6F0` berisi avatar/logo pemilik usaha, kutipan singkat proses produksi & nilai lokal, serta tombol *Baca Cerita Kami* yang menautkan ke `route('marketplace.store.show', $business->slug)`.
6. **Banner Ajakan Mitra (3 Langkah):** Kontainer kontras `#162B49` berisi 3 langkah ringkas bergabung (*1. Daftar Akun*, *2. Lengkapi Profil & Produk*, *3. Mulai Jualan*) dan tombol CTA besar Terracotta.

### B. Dashboard Kasir Digital / Split-Screen Quick POS (`/dashboard/pos`)
1. **Sidebar Navigasi (Lebar `240px`, latar `#162B49`):**
   * Identitas panel di bagian atas.
   * Daftar menu vertikal dengan ikon SVG + teks eksplisit: *Ringkasan Dashboard*, *Produk & Jasa*, *Inventaris*, *Pemasok*, *Purchase Order*, *Pesanan Masuk*, *Kasir (POS)*, *Keuangan & Arus Kas*, *AI Business Assistant*, dan *Profil Usaha*.
2. **Top Header Dashboard (`64px`–`72px`):** Nama toko, badge verifikasi, indikator status sinkronisasi (`• ONLINE` hijau `#1E7E5A`), tanggal hari ini, dan tombol *Lihat Toko Publik* / *Keluar*.
3. **Area Kerja Split-Screen:**
   * **Panel Kiri (`65%` — Katalog Kasir):** Pencarian instan nama produk/SKU dan tab filter kategori/jenis (*Semua*, *Produk Fisik*, *Jasa Kreatif*, serta kategori produk milik toko) di atas grid kartu produk. Tiap kartu menampilkan foto/ikon `4:3`, nama, stok tersedia, harga, serta tombol `+ Tambah` dan stepper `- 1 +` saat item sudah masuk keranjang.
   * **Panel Kanan (`35%` sticky — Keranjang Transaksi):** Pilihan pelanggan terdaftar atau walk-in (`customer_id`), daftar item terpilih yang disinkronkan dengan input form `items[index][product_id]` & `items[index][qty]`, catatan transaksi, pilihan metode pembayaran (`cash`, `qris`, `manual_transfer`), rincian *Subtotal* & *Total Tagihan* berukuran besar, serta tombol utama Terracotta *Konfirmasi & Simpan Transaksi* yang membuka modal pratinjau sebelum submit ke `POST /dashboard/pos`.

### C. Panduan Adaptasi Mobile (`<= 768px` / `390px`)
* **Mobile Bottom Navigation Bar:** Muncul pada layar `<= 768px` dengan 4–5 tab utama yang selalu menampilkan **ikon SVG + label teks eksplisit** (tidak pernah ikon saja), baik pada layout publik (*Beranda*, *Katalog*, *Jasa*, *Keranjang/Masuk*) maupun dashboard (*Ringkasan*, *Kasir POS*, *Pesanan*, *Produk*, *Profil*).
* **Grid Produk:** Berubah dari 4 kolom (Desktop) menjadi **2 kolom** (Mobile) agar gambar rasio `4:3` tetap proporsional dan mudah dipindai.
* **Keranjang POS Mobile:** Panel keranjang kanan tersusun rapi di bawah katalog dengan ringkasan total yang mudah dijangkau jari.

---

## 5. Standar Komponen UI, Aksesibilitas & Guardrail Teknis

1. **Ukuran Target Sentuh (Touch Target):** Seluruh tombol, *chip* filter, tab, dan input form memiliki `min-height: 44px` (dan lebar minimal `44px` untuk tombol ikon/stepper) dengan jarak antar tombol minimal `8px`.
2. **Kontras Warna (WCAG AA):** Rasio kontras antara teks dan latar belakang minimal `4.5:1` untuk teks normal dan `3:1` untuk teks berukuran besar (`>= 24px`).
3. **State Komponen Interaktif:** Setiap komponen interaktif wajib memiliki gaya tegas untuk kondisi `:hover`, `:active`, `:focus-visible` (focus ring `3px`), dan `:disabled`.
4. **Feedback Transaksi & Sistem:**
   * **Toast Notification Container:** Muncul di pojok kanan atas untuk flash message dan aksi cepat (tambah item POS, salin nomor rekening, ganti filter), dilengkapi tombol tutup dan auto-dismiss halus.
   * **Custom Accessible Confirmation Modal:** Menggantikan `window.confirm` pada atribut `[data-confirm]` maupun konfirmasi pembayaran POS (mendukung tombol `Escape`, klik backdrop, dan pengembalian fokus).
5. **Larangan Teknis Frontend:**
   * **0 inline `<style>`** dan **0 atribut `style="..."`** di seluruh file `resources/views/**/*.blade.php`.
   * **0 CDN eksternal** dan **0 framework CSS/JS eksternal** (murni Vanilla CSS di `public/assets/css/app.css` dan Vanilla JS di `public/assets/js/app.js`).
