-- ====================================================================
-- BakeChain - DATA UJI UI (PostgreSQL)
-- Jalankan SETELAH semua migrasi (php artisan migrate).
-- ====================================================================

CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- Fungsi bantu (hanya hidup selama sesi ini): hash bcrypt yang dikenali Laravel.
-- Postgres menghasilkan awalan $2a$, Laravel mengharapkan $2y$ (isinya setara).
CREATE OR REPLACE FUNCTION pg_temp.laravel_hash(plain text)
RETURNS text
LANGUAGE sql
VOLATILE
AS $fn$
    SELECT replace(crypt(plain, gen_salt('bf', 12)), '$2a$', '$2y$')
$fn$;

BEGIN;

-- ====================================================================
-- 1. PENGGUNA
-- ====================================================================

-- Akun inti (sama dengan seeder; dilewati jika sudah ada)
INSERT INTO users (name, email, password, role, created_at, updated_at)
SELECT v.nama, v.email, pg_temp.laravel_hash(v.pw), v.peran, NOW(), NOW()
FROM (VALUES
    ('Admin BakeChain',        'admin@bakechain.com',    'admin12345',     'admin'),
    ('Pemilik BakeChain',      'pemilik@bakechain.com',  'bakechain12345', 'pemilik'),
    ('Supplier Tepung Makmur', 'supplier@bakechain.com', 'supplier12345',  'supplier')
) AS v(nama, email, pw, peran)
ON CONFLICT (email) DO NOTHING;

-- Customer bernama (dipakai untuk Pre-Order)
INSERT INTO users (name, email, password, role, created_at, updated_at)
SELECT v.nama, v.email, pg_temp.laravel_hash('customer12345'), 'customer',
       NOW() - v.umur, NOW() - v.umur
FROM (VALUES
    ('Budi Santoso',    'budi.santoso@example.com',  INTERVAL '30 days'),
    ('Siti Rahmawati',  'siti.rahmawati@example.com', INTERVAL '25 days'),
    ('Agus Pratama',    'agus.pratama@example.com',  INTERVAL '20 days')
) AS v(nama, email, umur)
ON CONFLICT (email) DO NOTHING;

-- Customer tambahan agar daftar pengguna Admin punya lebih dari 1 halaman
INSERT INTO users (name, email, password, role, created_at, updated_at)
SELECT 'Customer Uji ' || n,
       'customer' || n || '@example.com',
       pg_temp.laravel_hash('customer12345'),
       'customer',
       NOW() - (n || ' days')::interval,
       NOW() - (n || ' days')::interval
FROM generate_series(1, 10) AS n
ON CONFLICT (email) DO NOTHING;

-- ====================================================================
-- 2. SUPPLIER  (kontak, telepon, alamat sengaja NULL: kolom terenkripsi)
-- ====================================================================

-- Supplier yang tertaut ke akun supplier@bakechain.com
INSERT INTO suppliers (user_id, nama_supplier, email, created_at, updated_at)
SELECT u.id, 'CV Tepung Makmur', 'tepungmakmur@example.com', NOW(), NOW()
FROM users u
WHERE u.email = 'supplier@bakechain.com'
  AND NOT EXISTS (SELECT 1 FROM suppliers s WHERE s.user_id = u.id);

-- Supplier tanpa akun login
INSERT INTO suppliers (nama_supplier, email, created_at, updated_at)
SELECT v.nama, v.email, NOW(), NOW()
FROM (VALUES
    ('UD Sumber Manis',        'sumbermanis@example.com'),
    ('Peternakan Telur Jaya',  'telurjaya@example.com'),
    ('PT Susu Nusantara',      'susunusantara@example.com'),
    ('Toko Bahan Kue Sentosa', 'sentosa@example.com')
) AS v(nama, email)
WHERE NOT EXISTS (SELECT 1 FROM suppliers s WHERE s.nama_supplier = v.nama);

-- ====================================================================
-- 3. BAHAN BAKU  (stok dihitung ulang di akhir skrip)
-- ====================================================================

INSERT INTO bahan_baku (nama_bahan, kategori, satuan, stok, stok_minimum, catatan, created_at, updated_at)
SELECT v.nama, v.kategori, v.satuan, 0, v.minimum, v.catatan, NOW(), NOW()
FROM (VALUES
    ('Tepung Terigu',  'Tepung & Serealia',    'kg',    25,  'Protein tinggi untuk roti'),
    ('Gula Pasir',     'Pemanis',              'kg',    20,  NULL),
    ('Mentega',        'Lemak & Minyak',       'kg',    10,  'Simpan di tempat sejuk'),
    ('Telur',          'Telur & Produk Susu',  'butir', 100, NULL),
    ('Ragi Instan',    'Pengembang',           'gram',  300, NULL),
    ('Susu Cair',      'Telur & Produk Susu',  'liter', 10,  'Simpan di lemari pendingin'),
    ('Cokelat Batang', 'Lainnya',              'kg',    5,   NULL),
    ('Garam',          'Lainnya',              'gram',  500, NULL),
    ('Minyak Goreng',  'Lemak & Minyak',       'liter', 5,   NULL)
) AS v(nama, kategori, satuan, minimum, catatan)
ON CONFLICT (nama_bahan) DO UPDATE
    SET kategori = COALESCE(bahan_baku.kategori, EXCLUDED.kategori);

-- ====================================================================
-- 4. PEMBELIAN BAHAN  (semua status tercakup)
-- ====================================================================

INSERT INTO pembelian_bahan
    (supplier_id, bahan_baku_id, kode_pembelian, tanggal_pesan, tanggal_estimasi_kirim,
     jumlah, harga_per_unit, total_estimasi, status, catatan,
     diproses_at, dikirim_at, diterima_at, catatan_pengiriman, created_at, updated_at)
SELECT s.id, b.id, v.kode,
       CURRENT_DATE - v.hari,
       CURRENT_DATE - v.hari + 7,
       v.jumlah, v.harga, v.jumlah * v.harga, v.status, v.catatan,
       CASE WHEN v.status IN ('diproses', 'dikirim', 'diterima')
            THEN NOW() - make_interval(days => v.hari - 1) END,
       CASE WHEN v.status IN ('dikirim', 'diterima')
            THEN NOW() - make_interval(days => v.hari - 2) END,
       CASE WHEN v.status = 'diterima'
            THEN NOW() - make_interval(days => v.hari - 3) END,
       v.kirim,
       NOW() - make_interval(days => v.hari),
       NOW() - make_interval(days => v.hari)
FROM (VALUES
    -- supplier, bahan, kode, hari lalu, jumlah, harga, status, catatan, catatan pengiriman
    ('CV Tepung Makmur',      'Tepung Terigu', 'PB-UJI-01',  1,  100, 11500, 'direncanakan', 'Untuk stok produksi minggu depan', NULL),
    ('CV Tepung Makmur',      'Gula Pasir',    'PB-UJI-02',  3,   50, 14000, 'diproses',     'Pesanan rutin', NULL),
    ('CV Tepung Makmur',      'Mentega',       'PB-UJI-03',  6,   20, 68000, 'dikirim',      'Kualitas premium', 'JNE Trucking, resi JT123456'),
    ('CV Tepung Makmur',      'Telur',         'PB-UJI-04', 14,  300,  2300, 'diterima',     'Untuk produksi donat dan bolu', 'Kurir toko, tiba pagi hari'),
    ('CV Tepung Makmur',      'Ragi Instan',   'PB-UJI-05',  9, 2000,    90, 'dibatalkan',   'Dibatalkan: stok supplier kosong', NULL),
    ('CV Tepung Makmur',      'Tepung Terigu', 'PB-UJI-06', 30,  150, 11000, 'diterima',     'Pembelian bulanan', 'Diantar truk supplier'),
    ('UD Sumber Manis',       'Gula Pasir',    'PB-UJI-07', 20,   25, 14500, 'diterima',     NULL, NULL),
    ('PT Susu Nusantara',     'Susu Cair',     'PB-UJI-08', 12,   40, 16000, 'diterima',     'Simpan di lemari pendingin', NULL),
    ('PT Susu Nusantara',     'Cokelat Batang','PB-UJI-09', 45,   10, 95000, 'diterima',     NULL, NULL),
    ('Peternakan Telur Jaya', 'Telur',         'PB-UJI-10',  5,  200,  2400, 'dikirim',      'Pengiriman bertahap', 'Tahap 1 dari 2 sudah tiba'),
    ('PT Susu Nusantara',     'Susu Cair',     'PB-UJI-11',  0,   30, 16500, 'direncanakan', 'Untuk produksi akhir pekan', NULL),
    ('PT Susu Nusantara',     'Mentega',       'PB-UJI-12', 18,   25, 68500, 'diterima',     NULL, NULL),
    ('CV Tepung Makmur',      'Ragi Instan',   'PB-UJI-13', 22, 1000,    95, 'diterima',     NULL, NULL)
) AS v(supplier, bahan, kode, hari, jumlah, harga, status, catatan, kirim)
JOIN suppliers  s ON s.nama_supplier = v.supplier
JOIN bahan_baku b ON b.nama_bahan   = v.bahan
ON CONFLICT (kode_pembelian) DO NOTHING;

-- ====================================================================
-- 5. PENERIMAAN BAHAN
--    PB-UJI-10 sengaja diterima sebagian (120 dari 200 butir).
-- ====================================================================

INSERT INTO penerimaan_bahan (pembelian_bahan_id, tanggal_terima, jumlah, catatan, created_at, updated_at)
SELECT p.id, CURRENT_DATE - v.hari, v.jumlah, v.catatan, NOW(), NOW()
FROM (VALUES
    ('PB-UJI-04', 11,  300, 'Kondisi baik, tidak ada yang pecah'),
    ('PB-UJI-06', 27,  150, 'Kemasan utuh'),
    ('PB-UJI-07', 17,   25, NULL),
    ('PB-UJI-08',  9,   40, 'Suhu penerimaan dingin'),
    ('PB-UJI-09', 42,   10, NULL),
    ('PB-UJI-10',  1,  120, 'Penerimaan tahap 1 (120 dari 200 butir)'),
    ('PB-UJI-12', 15,   25, NULL),
    ('PB-UJI-13', 19, 1000, NULL)
) AS v(kode, hari, jumlah, catatan)
JOIN pembelian_bahan p ON p.kode_pembelian = v.kode
WHERE NOT EXISTS (SELECT 1 FROM penerimaan_bahan r WHERE r.pembelian_bahan_id = p.id);

-- ====================================================================
-- 6. BATCH BAHAN
-- ====================================================================

-- 6a. Batch dibuat Pemilik dari penerimaan (jumlah_sisa dihitung ulang di akhir)
INSERT INTO batch_bahan
    (bahan_baku_id, supplier_id, pembelian_bahan_id, penerimaan_bahan_id, kode_batch,
     jumlah, jumlah_sisa, tanggal_masuk, tanggal_kadaluarsa, status, catatan, created_at, updated_at)
SELECT p.bahan_baku_id, p.supplier_id, p.id, r.id, v.kode_batch,
       v.jumlah, v.jumlah, r.tanggal_terima, CURRENT_DATE + v.kadaluarsa,
       'tersedia', v.catatan, NOW(), NOW()
FROM (VALUES
    -- pembelian, kode batch, jumlah, kedaluwarsa (hari dari sekarang), catatan
    ('PB-UJI-06', 'TP-UJI-00',   10,  30, 'Batch lama, akan habis lebih dulu (FEFO)'),
    ('PB-UJI-06', 'TP-UJI-01',  140, 120, NULL),
    ('PB-UJI-04', 'TL-UJI-01',  300,  14, 'Segera kedaluwarsa'),
    ('PB-UJI-10', 'TL-UJI-02',  120,  21, NULL),
    ('PB-UJI-07', 'GP-UJI-01',   25,  25, NULL),
    ('PB-UJI-08', 'SU-UJI-01',   40,   9, 'Segera kedaluwarsa'),
    ('PB-UJI-09', 'CK-UJI-01',   10,  -5, 'Sudah lewat tanggal kedaluwarsa'),
    ('PB-UJI-12', 'MT-UJI-01',   25,  60, NULL),
    ('PB-UJI-13', 'RG-UJI-01', 1000, 150, NULL)
) AS v(kode, kode_batch, jumlah, kadaluarsa, catatan)
JOIN pembelian_bahan  p ON p.kode_pembelian = v.kode
JOIN penerimaan_bahan r ON r.pembelian_bahan_id = p.id
ON CONFLICT (supplier_id, kode_batch) DO NOTHING;

-- 6b. Batch dibuat Supplier (tanpa data penerimaan; tidak masuk stok produksi)
INSERT INTO batch_bahan
    (bahan_baku_id, supplier_id, pembelian_bahan_id, kode_batch,
     jumlah, tanggal_kadaluarsa, status, created_at, updated_at)
SELECT p.bahan_baku_id, p.supplier_id, p.id, v.kode_batch,
       v.jumlah, CURRENT_DATE + v.kadaluarsa, v.status, NOW(), NOW()
FROM (VALUES
    ('PB-UJI-02', 'GP-UJI-S1', 30, 240, 'disiapkan'),
    ('PB-UJI-03', 'MT-UJI-S1', 20,  90, 'dikirim')
) AS v(kode, kode_batch, jumlah, kadaluarsa, status)
JOIN pembelian_bahan p ON p.kode_pembelian = v.kode
ON CONFLICT (supplier_id, kode_batch) DO NOTHING;

-- ====================================================================
-- 7. PRODUK + RESEP
--    "Brownies Cokelat" sengaja tidak bisa diproduksi (cokelat kedaluwarsa),
--    untuk menguji pesan "stok tidak mencukupi".
-- ====================================================================

INSERT INTO produk (nama_produk, kategori, deskripsi, harga, stok, satuan, created_at, updated_at)
SELECT v.nama, v.kategori, v.deskripsi, v.harga, 0, v.satuan, NOW(), NOW()
FROM (VALUES
    ('Roti Tawar',       'Roti',       'Roti tawar lembut untuk sarapan keluarga.',          18000, 'pcs'),
    ('Donat Gula',       'Pastry',     'Donat empuk dengan taburan gula halus, isi 6 buah.', 30000, 'box'),
    ('Bolu Pandan',      'Kue',        'Bolu pandan wangi, satu loyang.',                    65000, 'loyang'),
    ('Brownies Cokelat', 'Kue',        'Brownies panggang dengan cokelat pekat.',            85000, 'loyang'),
    ('Roti Sobek Susu',  'Roti',       'Roti sobek susu yang lembut.',                       25000, 'pack'),
    ('Cookies Mentega',  'Kue Kering', 'Cookies renyah beraroma mentega, satu box.',         45000, 'box')
) AS v(nama, kategori, deskripsi, harga, satuan)
WHERE NOT EXISTS (SELECT 1 FROM produk p WHERE LOWER(p.nama_produk) = LOWER(v.nama));

INSERT INTO resep_produk (produk_id, bahan_baku_id, jumlah_per_produk, created_at, updated_at)
SELECT p.id, b.id, v.jumlah, NOW(), NOW()
FROM (VALUES
    ('Roti Tawar',       'Tepung Terigu',  0.400),
    ('Roti Tawar',       'Gula Pasir',     0.040),
    ('Roti Tawar',       'Mentega',        0.030),
    ('Roti Tawar',       'Ragi Instan',    8.000),
    ('Roti Tawar',       'Susu Cair',      0.150),

    ('Donat Gula',       'Tepung Terigu',  0.300),
    ('Donat Gula',       'Gula Pasir',     0.050),
    ('Donat Gula',       'Telur',          2.000),
    ('Donat Gula',       'Mentega',        0.040),
    ('Donat Gula',       'Ragi Instan',    7.000),
    ('Donat Gula',       'Susu Cair',      0.100),

    ('Bolu Pandan',      'Tepung Terigu',  0.250),
    ('Bolu Pandan',      'Gula Pasir',     0.200),
    ('Bolu Pandan',      'Telur',          6.000),
    ('Bolu Pandan',      'Mentega',        0.150),
    ('Bolu Pandan',      'Susu Cair',      0.200),

    ('Brownies Cokelat', 'Tepung Terigu',  0.200),
    ('Brownies Cokelat', 'Gula Pasir',     0.250),
    ('Brownies Cokelat', 'Mentega',        0.200),
    ('Brownies Cokelat', 'Telur',          5.000),
    ('Brownies Cokelat', 'Cokelat Batang', 0.250),

    ('Roti Sobek Susu',  'Tepung Terigu',  0.350),
    ('Roti Sobek Susu',  'Gula Pasir',     0.050),
    ('Roti Sobek Susu',  'Mentega',        0.040),
    ('Roti Sobek Susu',  'Ragi Instan',    8.000),
    ('Roti Sobek Susu',  'Susu Cair',      0.200),

    ('Cookies Mentega',  'Tepung Terigu',  0.250),
    ('Cookies Mentega',  'Gula Pasir',     0.100),
    ('Cookies Mentega',  'Mentega',        0.150),
    ('Cookies Mentega',  'Telur',          2.000)
) AS v(produk, bahan, jumlah)
JOIN produk     p ON p.nama_produk = v.produk
JOIN bahan_baku b ON b.nama_bahan  = v.bahan
ON CONFLICT (produk_id, bahan_baku_id) DO NOTHING;

-- ====================================================================
-- 8. PRODUKSI + PEMAKAIAN BATCH (urutan FEFO)
-- ====================================================================

INSERT INTO produksi (produk_id, tanggal_produksi, jumlah, catatan, created_at, updated_at)
SELECT p.id, CURRENT_DATE - v.hari, v.jumlah, v.catatan,
       NOW() - make_interval(days => v.hari), NOW() - make_interval(days => v.hari)
FROM (VALUES
    ('Roti Tawar',  8, 40, 'Produksi pagi (data uji 1)'),
    ('Donat Gula',  5, 30, 'Produksi pagi (data uji 2)'),
    ('Bolu Pandan', 2, 12, 'Pesanan akhir pekan (data uji 3)')
) AS v(produk, hari, jumlah, catatan)
JOIN produk p ON p.nama_produk = v.produk
WHERE NOT EXISTS (SELECT 1 FROM produksi x WHERE x.catatan = v.catatan);

-- Jumlah di bawah = jumlah resep x jumlah produksi
INSERT INTO detail_produksi (produksi_id, batch_bahan_id, jumlah, created_at, updated_at)
SELECT pr.id, bt.id, v.jumlah, NOW(), NOW()
FROM (VALUES
    -- Roti Tawar x40: tepung 16 kg (habiskan batch TP-UJI-00 dulu), gula 1,6, mentega 1,2, ragi 320, susu 6
    ('Produksi pagi (data uji 1)',       'TP-UJI-00',  10.000),
    ('Produksi pagi (data uji 1)',       'TP-UJI-01',   6.000),
    ('Produksi pagi (data uji 1)',       'GP-UJI-01',   1.600),
    ('Produksi pagi (data uji 1)',       'MT-UJI-01',   1.200),
    ('Produksi pagi (data uji 1)',       'RG-UJI-01', 320.000),
    ('Produksi pagi (data uji 1)',       'SU-UJI-01',   6.000),
    -- Donat Gula x30
    ('Produksi pagi (data uji 2)',       'TP-UJI-01',   9.000),
    ('Produksi pagi (data uji 2)',       'GP-UJI-01',   1.500),
    ('Produksi pagi (data uji 2)',       'TL-UJI-01',  60.000),
    ('Produksi pagi (data uji 2)',       'MT-UJI-01',   1.200),
    ('Produksi pagi (data uji 2)',       'RG-UJI-01', 210.000),
    ('Produksi pagi (data uji 2)',       'SU-UJI-01',   3.000),
    -- Bolu Pandan x12
    ('Pesanan akhir pekan (data uji 3)', 'TP-UJI-01',   3.000),
    ('Pesanan akhir pekan (data uji 3)', 'GP-UJI-01',   2.400),
    ('Pesanan akhir pekan (data uji 3)', 'TL-UJI-01',  72.000),
    ('Pesanan akhir pekan (data uji 3)', 'MT-UJI-01',   1.800),
    ('Pesanan akhir pekan (data uji 3)', 'SU-UJI-01',   2.400)
) AS v(catatan, kode_batch, jumlah)
JOIN produksi    pr ON pr.catatan    = v.catatan
JOIN batch_bahan bt ON bt.kode_batch = v.kode_batch
WHERE NOT EXISTS (SELECT 1 FROM detail_produksi d WHERE d.produksi_id = pr.id);

-- Hitung ulang sisa batch dari pemakaian produksi (batch yang habis berstatus 'habis')
UPDATE batch_bahan b
SET jumlah_sisa = GREATEST(
        b.jumlah - COALESCE((SELECT SUM(d.jumlah) FROM detail_produksi d WHERE d.batch_bahan_id = b.id), 0), 0),
    status = CASE
        WHEN b.jumlah - COALESCE((SELECT SUM(d.jumlah) FROM detail_produksi d WHERE d.batch_bahan_id = b.id), 0) <= 0
        THEN 'habis' ELSE 'tersedia' END,
    updated_at = NOW()
WHERE b.penerimaan_bahan_id IS NOT NULL
  AND b.kode_batch LIKE '%-UJI-%';

-- Stok bahan baku = total sisa batch buatan Pemilik (sama seperti perhitungan aplikasi)
UPDATE bahan_baku bb
SET stok = COALESCE((
        SELECT SUM(b.jumlah_sisa)
        FROM batch_bahan b
        WHERE b.bahan_baku_id = bb.id AND b.penerimaan_bahan_id IS NOT NULL
    ), 0),
    updated_at = NOW();

-- Stok produk = total hasil produksi
UPDATE produk p
SET stok = COALESCE((SELECT SUM(x.jumlah) FROM produksi x WHERE x.produk_id = p.id), 0),
    updated_at = NOW();

-- ====================================================================
-- 9. PRE-ORDER (semua status; satu pesanan manual oleh Pemilik)
-- ====================================================================

INSERT INTO pre_orders
    (user_id, kode_po, nama_pelanggan, tanggal_pesan, tanggal_pengambilan,
     total_harga, status, catatan, created_at, updated_at)
SELECT u.id, v.kode, COALESCE(v.nama, u.name),
       CURRENT_DATE - v.pesan, CURRENT_DATE + v.ambil,
       0, v.status, v.catatan,
       NOW() - make_interval(days => v.pesan), NOW() - make_interval(days => v.pesan)
FROM (VALUES
    -- kode, email pemilik akun, nama (NULL = nama akun), hari lalu dipesan, hari menuju ambil, status, catatan
    ('PO-UJI-001', 'budi.santoso@example.com',   NULL,                          1,  3, 'menunggu',     NULL),
    ('PO-UJI-002', 'budi.santoso@example.com',   NULL,                          4,  1, 'diproses',     NULL),
    ('PO-UJI-003', 'siti.rahmawati@example.com', NULL,                          6, -1, 'selesai',      NULL),
    ('PO-UJI-004', 'siti.rahmawati@example.com', NULL,                          2,  2, 'siap_diambil', NULL),
    ('PO-UJI-005', 'agus.pratama@example.com',   NULL,                         10, -6, 'dibatalkan',   'Dibatalkan: bahan cokelat tidak tersedia'),
    ('PO-UJI-006', 'agus.pratama@example.com',   NULL,                          0,  5, 'menunggu',     'Mohon dikemas terpisah'),
    ('PO-UJI-007', 'siti.rahmawati@example.com', NULL,                         12, -8, 'selesai',      NULL),
    ('PO-UJI-008', 'pemilik@bakechain.com',      'Ibu Ratna (pesan langsung)',  0,  2, 'menunggu',     'Pesanan lewat telepon')
) AS v(kode, email, nama, pesan, ambil, status, catatan)
JOIN users u ON u.email = v.email
ON CONFLICT (kode_po) DO NOTHING;

INSERT INTO detail_pre_orders
    (pre_order_id, produk_id, nama_produk, jumlah, harga, subtotal, created_at, updated_at)
SELECT po.id, pr.id, pr.nama_produk, v.jumlah, pr.harga, pr.harga * v.jumlah, NOW(), NOW()
FROM (VALUES
    ('PO-UJI-001', 'Roti Tawar',       5),
    ('PO-UJI-001', 'Donat Gula',       2),
    ('PO-UJI-002', 'Bolu Pandan',      2),
    ('PO-UJI-003', 'Roti Tawar',      10),
    ('PO-UJI-003', 'Cookies Mentega',  3),
    ('PO-UJI-004', 'Donat Gula',       4),
    ('PO-UJI-005', 'Brownies Cokelat', 1),
    ('PO-UJI-006', 'Roti Sobek Susu',  6),
    ('PO-UJI-006', 'Cookies Mentega',  2),
    ('PO-UJI-007', 'Bolu Pandan',      1),
    ('PO-UJI-007', 'Roti Tawar',       2),
    ('PO-UJI-008', 'Donat Gula',       3),
    ('PO-UJI-008', 'Roti Sobek Susu',  2)
) AS v(kode, produk, jumlah)
JOIN pre_orders po ON po.kode_po     = v.kode
JOIN produk     pr ON pr.nama_produk = v.produk
WHERE NOT EXISTS (SELECT 1 FROM detail_pre_orders d WHERE d.pre_order_id = po.id);

UPDATE pre_orders po
SET total_harga = COALESCE((SELECT SUM(d.subtotal) FROM detail_pre_orders d WHERE d.pre_order_id = po.id), 0)
WHERE po.kode_po LIKE 'PO-UJI-%';

COMMIT;

-- ====================================================================
-- VERIFIKASI (hasil pada database yang tadinya kosong)
-- ====================================================================
SELECT 'users' AS tabel, COUNT(*) AS jumlah FROM users                       -- 16
UNION ALL SELECT 'suppliers',         COUNT(*) FROM suppliers               -- 5
UNION ALL SELECT 'bahan_baku',        COUNT(*) FROM bahan_baku              -- 9
UNION ALL SELECT 'pembelian_bahan',   COUNT(*) FROM pembelian_bahan         -- 13
UNION ALL SELECT 'penerimaan_bahan',  COUNT(*) FROM penerimaan_bahan        -- 8
UNION ALL SELECT 'batch_bahan',       COUNT(*) FROM batch_bahan             -- 11
UNION ALL SELECT 'produk',            COUNT(*) FROM produk                  -- 6
UNION ALL SELECT 'resep_produk',      COUNT(*) FROM resep_produk            -- 30
UNION ALL SELECT 'produksi',          COUNT(*) FROM produksi                -- 3
UNION ALL SELECT 'detail_produksi',   COUNT(*) FROM detail_produksi         -- 17
UNION ALL SELECT 'pre_orders',        COUNT(*) FROM pre_orders              -- 8
UNION ALL SELECT 'detail_pre_orders', COUNT(*) FROM detail_pre_orders;      -- 13