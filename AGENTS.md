# AGENTS.md — UMKM CONNECT Engineering Guardrails

Dokumen ini adalah kontrak teknis utama bagi AI Coding Agent selama pengembangan **Functional MVP UMKM CONNECT**. Patuhi seluruh aturan di bawah ini sebelum membaca, membuat, atau memodifikasi kode.

---

## 1. Identitas & Lingkungan Proyek
- **Nama Produk:** UMKM CONNECT (Integrated Regional Business Ecosystem)
- **Framework & Runtime:** Laravel 12, PHP 8.3
- **Database:** MySQL 8 (`umkm_connect` — **Existing Database**)
- **Frontend:** Laravel Blade, HTML5, CSS3 (Vanilla CSS Variables), Vanilla JavaScript
- **Local Environment:** FlyEnv (Windows)

---

## 2. Larangan Keras (Hard Guardrails)
1. **DILARANG MERUSAK DATABASE EXISTING:**
   - **JANGAN PERNAH** menjalankan `php artisan migrate:fresh`, `php artisan migrate:refresh`, `php artisan migrate:reset`, atau `php artisan db:wipe`.
   - **JANGAN PERNAH** menghapus tabel `users` atau tabel lain yang sudah ada di database `umkm_connect`.
   - Selalu periksa `php artisan migrate:status` dan struktur tabel existing sebelum membuat atau menjalankan migration baru.
2. **DILARANG MENAMBAH FRAMEWORK FRONTEND/CSS EKSTERNAL:**
   - Jangan menginstal React, Vue, Livewire, Alpine.js, Tailwind CSS, atau Bootstrap.
   - Gunakan murni **Laravel Blade**, **Vanilla CSS** (`public/assets/css/app.css`), dan **Vanilla JS** (`public/assets/js/app.js`).
3. **DILARANG MENGUBAH DEPENDENCY SECARA ACAK:**
   - Jangan menjalankan `composer update` atau menginstal paket Composer baru tanpa instruksi eksplisit.
4. **DILARANG OVER-ENGINEERING:**
   - Kerjakan **hanya fitur P0** yang tercantum di `docs/MVP_PRD.md`. Jangan membuat integrasi Payment Gateway, ekspedisi, chat real-time, atau aplikasi mobile.

---

## 3. Standar Arsitektur & Pola Kode
Ikuti pola **Monolithic Modular Architecture** dengan pemisahan tanggung jawab yang tegas:

```text
Route (web.php) -> Middleware (Auth/Role/Tenant) -> Controller -> FormRequest -> Service -> Eloquent Model -> MySQL
```

- **Controllers (`app/Http/Controllers/`):** Harus tipis (*thin controllers*). Hanya bertugas menerima request tervalidasi, memanggil `Service`, dan mengembalikan `View` atau `RedirectResponse`.
- **Form Requests (`app/Http/Requests/`):** Semua validasi input form wajib menggunakan kelas `FormRequest`, bukan validasi inline di controller.
- **Services (`app/Services/`):** Semua logika bisnis inti (checkout, pemecahan sub-pesanan, mutasi stok, pencatatan keuangan, kalkulasi AI) wajib berada di dalam Service class.
- **Database Transactions:** Proses yang mengubah lebih dari satu tabel (contoh: checkout pesanan, verifikasi pembayaran, penerimaan stok) **wajib** dibungkus dalam `DB::transaction(function () { ... })`.
- **Keamanan Query:** Gunakan Eloquent ORM atau Query Builder dengan parameter binding. Dilarang menulis raw SQL dari input pengguna.

---

## 4. Aturan Isolasi Multi-Tenant (CRITICAL)
- Sistem mendukung banyak UMKM dalam satu database. Setiap entitas operasional UMKM (`products`, `orders`, `stock_movements`, `financial_transactions`, `suppliers`, `purchase_orders`, `ai_recommendations`) wajib terikat pada `business_id`.
- **Every Query Rule:** Setiap query baca, ubah, atau hapus pada panel operasional UMKM **wajib** memfilter berdasarkan `business_id` milik pengguna yang sedang login (`auth()->user()->currentBusiness()->id`) serta diverifikasi melalui Laravel Policy.
- UMKM dengan status verifikasi selain `approved` tidak boleh tampil di katalog publik Marketplace dan tidak dapat menerima pesanan.

---

## 5. Aturan Bisnis & AI
1. **Barang Fisik vs Jasa Kreatif:** Produk bertipe `physical` wajib memiliki manajemen stok dan mutasi stok. Item bertipe `creative_service` tidak menggunakan stok fisik (kolom stok bernilai `null` dan diabaikan saat validasi checkout).
2. **Alur Keuangan & Stok:** Stok berkurang dan pendapatan tercatat di `financial_transactions` **hanya** ketika pembayaran telah diverifikasi (`verified`), bukan saat pesanan baru dibuat (`pending_payment`).
3. **Explainable AI:** Rekomendasi stok dan profitabilitas harus dihitung secara deterministik di `app/Services/Analytics/` menggunakan data aktual database. Layanan AI generatif eksternal bersifat opsional dan wajib memiliki *fallback* berbasis template teks lokal.

---

## 6. Protokol Eksekusi Tugas
1. Baca `docs/TASKS.md` dan kerjakan **satu tugas spesifik** per sesi.
2. Rujuk nama tabel dan kolom secara presisi ke `docs/DATABASE_SCHEMA.md`.
3. Rujuk struktur layout dan kelas CSS ke `docs/UI_GUIDELINES.md`.
4. Setelah menyelesaikan kode, jalankan pengecekan sintaks atau feature test terkait sebelum menandai tugas selesai (`[x]`) di `docs/TASKS.md`.