# DATABASE_SCHEMA.md — Rancangan Basis Data MVP

Skema ini telah dirampingkan khusus untuk **Functional MVP** agar menghindari duplikasi pencatatan (menyatukan transaksi marketplace dan pencatatan penjualan ke dalam `orders`, serta menyatukan seluruh arus kas ke `financial_transactions`).

> **Peringatan Penting:** Database `umkm-connect` sudah ada (*existing*). Cocokkan kolom tabel `users` yang sudah ada sebelum menjalankan migrasi tambahan.

---

## 1. Diagram Relasi Entitas (ERD Konseptual)

```text
users 1---* businesses (owner_user_id)
  |             |
  |             +---* products (business_id)
  |             |       |---1 inventories (product_id)
  |             |       +---* stock_movements (product_id, business_id)
  |             |
  |             +---* suppliers (business_id)
  |             +---* purchase_orders (business_id, supplier_id) ---* purchase_items
  |             +---* orders (business_id, customer_id) ---* order_items
  |             |       +---1 payments (order_id)
  |             |
  |             +---* financial_transactions (business_id)
  |             +---* ai_recommendations (business_id)
  |
  +---1 carts (customer_id) ---* cart_items (product_id)
```

---

## 2. Spesifikasi Tabel & Kolom

### A. Identitas & Usaha

#### 1. `users` *(Sesuaikan dengan tabel existing)*
- `id` (BIGINT PK, Auto Increment)
- `name` (VARCHAR 150)
- `email` (VARCHAR 150, UNIQUE)
- `password` (VARCHAR 255)
- `role` (ENUM: `'admin'`, `'umkm_owner'`, `'creative_partner'`, `'customer'`, default `'customer'`)
- `phone` (VARCHAR 30, NULLABLE)
- `remember_token`, `created_at`, `updated_at`

#### 2. `categories`
- `id` (BIGINT PK)
- `name` (VARCHAR 100) — *Contoh: Kuliner, Kerajinan, Fashion, Desain Grafis, Fotografi & Video*
- `slug` (VARCHAR 120, UNIQUE)
- `type` (ENUM: `'product'`, `'creative'`)
- `created_at`, `updated_at`

#### 3. `businesses`
- `id` (BIGINT PK)
- `user_id` (FK -> `users.id`, CASCADE)
- `category_id` (FK -> `categories.id`)
- `name` (VARCHAR 150)
- `slug` (VARCHAR 170, UNIQUE)
- `business_type` (ENUM: `'product'`, `'creative'`)
- `description` (TEXT, NULLABLE)
- `address` (TEXT)
- `district` (VARCHAR 100, INDEX) — *Kecamatan*
- `city` (VARCHAR 100, INDEX) — *Kota/Kabupaten*
- `bank_name` (VARCHAR 50, NULLABLE)
- `bank_account_number` (VARCHAR 50, NULLABLE)
- `bank_account_holder` (VARCHAR 100, NULLABLE)
- `logo_path` (VARCHAR 255, NULLABLE)
- `verification_status` (ENUM: `'pending'`, `'approved'`, `'revision_required'`, `'rejected'`, default `'pending'`, INDEX)
- `verification_note` (TEXT, NULLABLE)
- `created_at`, `updated_at`

---

### B. Katalog Produk & Inventori

#### 4. `products`
- `id` (BIGINT PK)
- `business_id` (FK -> `businesses.id`, CASCADE, INDEX)
- `category_id` (FK -> `categories.id`)
- `item_type` (ENUM: `'physical'`, `'creative_service'`, default `'physical'`)
- `name` (VARCHAR 150)
- `slug` (VARCHAR 170)
- `sku` (VARCHAR 50, NULLABLE)
- `description` (TEXT, NULLABLE)
- `price` (DECIMAL 15,2) — *Harga Jual*
- `cost_price` (DECIMAL 15,2, default 0) — *HPP / Modal per unit*
- `unit` (VARCHAR 30, default `'pcs'`) — *pcs, porsi, paket, proyek*
- `image_path` (VARCHAR 255, NULLABLE)
- `is_active` (BOOLEAN, default `true`, INDEX)
- `created_at`, `updated_at`

#### 5. `inventories` *(Hanya untuk `item_type = 'physical'`)*
- `id` (BIGINT PK)
- `product_id` (FK -> `products.id`, UNIQUE, CASCADE)
- `business_id` (FK -> `businesses.id`, CASCADE, INDEX)
- `current_stock` (INT, default 0)
- `min_stock` (INT, default 5) — *Berfungsi juga sebagai Safety Stock ($SS$)*
- `lead_time_days` (INT, default 3) — *Waktu tunggu pemasok ($T$)*
- `updated_at`

#### 6. `stock_movements`
- `id` (BIGINT PK)
- `business_id` (FK -> `businesses.id`, CASCADE, INDEX)
- `product_id` (FK -> `products.id`, CASCADE, INDEX)
- `type` (ENUM: `'initial'`, `'purchase_in'`, `'sale_out'`, `'return_in'`, `'adjustment'`)
- `qty_change` (INT) — *Positif untuk masuk, negatif untuk keluar*
- `balance_after` (INT)
- `reference_type` (VARCHAR 50, NULLABLE) — *Contoh: `order`, `purchase_order`, `manual`*
- `reference_id` (BIGINT, NULLABLE)
- `notes` (VARCHAR 255, NULLABLE)
- `created_by` (FK -> `users.id`)
- `created_at`

---

### C. Pemasok & Pembelian (Purchasing)

#### 7. `suppliers`
- `id` (BIGINT PK)
- `business_id` (FK -> `businesses.id`, CASCADE, INDEX)
- `name` (VARCHAR 150)
- `contact_person` (VARCHAR 100, NULLABLE)
- `phone` (VARCHAR 30, NULLABLE)
- `address` (TEXT, NULLABLE)
- `created_at`, `updated_at`

#### 8. `purchase_orders`
- `id` (BIGINT PK)
- `business_id` (FK -> `businesses.id`, CASCADE, INDEX)
- `supplier_id` (FK -> `suppliers.id`, NULLABLE)
- `po_number` (VARCHAR 50, UNIQUE)
- `total_amount` (DECIMAL 15,2)
- `status` (ENUM: `'draft'`, `'received'`, `'cancelled'`, default `'draft'`)
- `received_at` (TIMESTAMP, NULLABLE)
- `notes` (TEXT, NULLABLE)
- `created_at`, `updated_at`

#### 9. `purchase_items`
- `id` (BIGINT PK)
- `purchase_order_id` (FK -> `purchase_orders.id`, CASCADE)
- `product_id` (FK -> `products.id`)
- `qty` (INT)
- `unit_cost` (DECIMAL 15,2)
- `subtotal` (DECIMAL 15,2)

---

### D. Keranjang, Pesanan & Pembayaran

#### 10. `carts`
- `id` (BIGINT PK)
- `customer_id` (FK -> `users.id`, UNIQUE, CASCADE)
- `updated_at`

#### 11. `cart_items`
- `id` (BIGINT PK)
- `cart_id` (FK -> `carts.id`, CASCADE)
- `product_id` (FK -> `products.id`, CASCADE)
- `qty` (INT, default 1)
- `created_at`, `updated_at`

#### 12. `orders` *(Satu row = satu sub-pesanan untuk satu UMKM)*
- `id` (BIGINT PK)
- `order_group_code` (VARCHAR 40, INDEX) — *Mengelompokkan pesanan dalam satu kali checkout multi-toko*
- `order_number` (VARCHAR 50, UNIQUE) — *Nomor invoice spesifik toko*
- `business_id` (FK -> `businesses.id`, INDEX)
- `customer_id` (FK -> `users.id`, INDEX)
- `source_channel` (ENUM: `'marketplace'`, `'pos'`, default `'marketplace'`)
- `total_amount` (DECIMAL 15,2)
- `status` (ENUM: `'pending_payment'`, `'paid'`, `'processing'`, `'ready'`, `'completed'`, `'cancelled'`, default `'pending_payment'`, INDEX)
- `shipping_address` (TEXT, NULLABLE)
- `customer_notes` (TEXT, NULLABLE)
- `created_at`, `updated_at`

#### 13. `order_items`
- `id` (BIGINT PK)
- `order_id` (FK -> `orders.id`, CASCADE)
- `product_id` (FK -> `products.id`)
- `product_name_snapshot` (VARCHAR 150) — *Menjaga riwayat nama jika produk diubah*
- `item_type_snapshot` (ENUM: `'physical'`, `'creative_service'`)
- `qty` (INT)
- `unit_price` (DECIMAL 15,2)
- `unit_cost_snapshot` (DECIMAL 15,2) — *Untuk akurasi perhitungan profit historis*
- `subtotal` (DECIMAL 15,2)

#### 14. `payments`
- `id` (BIGINT PK)
- `order_id` (FK -> `orders.id`, UNIQUE, CASCADE)
- `payment_method` (VARCHAR 50, default `'manual_transfer'`)
- `amount` (DECIMAL 15,2)
- `proof_image_path` (VARCHAR 255, NULLABLE)
- `status` (ENUM: `'unpaid'`, `'proof_submitted'`, `'verified'`, `'rejected'`, default `'unpaid'`)
- `verified_by` (FK -> `users.id`, NULLABLE)
- `verified_at` (TIMESTAMP, NULLABLE)
- `rejection_reason` (VARCHAR 255, NULLABLE)
- `created_at`, `updated_at`

---

### E. Keuangan & Analitik AI

#### 15. `financial_transactions`
- `id` (BIGINT PK)
- `business_id` (FK -> `businesses.id`, CASCADE, INDEX)
- `type` (ENUM: `'income'`, `'expense'`, `'capital'`, INDEX)
- `category` (VARCHAR 80) — *Contoh: Penjualan Marketplace, Pembelian Stok, Operasional/Listrik, Modal Awal*
- `amount` (DECIMAL 15,2)
- `transaction_date` (DATE, INDEX)
- `reference_type` (VARCHAR 50, NULLABLE) — *`order`, `purchase_order`, `manual`*
- `reference_id` (BIGINT, NULLABLE)
- `description` (TEXT, NULLABLE)
- `created_by` (FK -> `users.id`)
- `created_at`, `updated_at`

#### 16. `ai_recommendations`
- `id` (BIGINT PK)
- `business_id` (FK -> `businesses.id`, CASCADE, INDEX)
- `product_id` (FK -> `products.id`, NULLABLE, CASCADE)
- `recommendation_type` (ENUM: `'restock'`, `'promotion_creative'`, `'pricing_alert'`, `'sales_forecast'`)
- `title` (VARCHAR 180)
- `summary` (TEXT) — *Penjelasan bahasa manusia yang mudah dipahami*
- `metrics_json` (JSON) — *Menyimpan angka dasar perhitungan ($D, T, SS, S, Q_{reorder}$, margin) agar dapat diaudit*
- `is_dismissed` (BOOLEAN, default `false`)
- `generated_at` (TIMESTAMP)