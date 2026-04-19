
CREATE DATABASE IF NOT EXISTS pembukuan_akuntansi;
USE pembukuan_akuntansi;

CREATE TABLE pengguna (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    peran ENUM('admin', 'akuntan', 'manager', 'staff') DEFAULT 'staff',
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    tanggal_dibuat DATETIME DEFAULT CURRENT_TIMESTAMP,
    terakhir_login DATETIME NULL
);

CREATE TABLE mata_uang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_mata_uang VARCHAR(3) UNIQUE NOT NULL,
    nama_mata_uang VARCHAR(50) NOT NULL,
    simbol VARCHAR(5) NOT NULL,
    negara VARCHAR(50) NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif'
);

CREATE TABLE kurs_mata_uang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_mata_uang INT NOT NULL,
    mata_uang_base VARCHAR(3) NOT NULL DEFAULT 'IDR',
    nilai_kurs DECIMAL(15,4) NOT NULL,
    tanggal_kurs DATE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_mata_uang) REFERENCES mata_uang(id),
    UNIQUE KEY unique_kurs (id_mata_uang, tanggal_kurs)
);

CREATE TABLE akun_akuntansi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_akun VARCHAR(20) UNIQUE NOT NULL,
    nama_akun VARCHAR(100) NOT NULL,
    jenis_akun ENUM('aset', 'kewajiban', 'ekuitas', 'pendapatan', 'beban') NOT NULL,
    golongan_akun ENUM('neraca', 'laba_rugi') NOT NULL,
    saldo_normal ENUM('debit', 'kredit') NOT NULL,
    tingkat_akun ENUM('header', 'detail') DEFAULT 'detail',
    akun_induk INT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (akun_induk) REFERENCES akun_akuntansi(id)
);

CREATE TABLE pelanggan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_pelanggan VARCHAR(20) UNIQUE NOT NULL,
    nama_pelanggan VARCHAR(100) NOT NULL,
    alamat TEXT,
    kota VARCHAR(50),
    provinsi VARCHAR(50),
    negara VARCHAR(50),
    kode_pos VARCHAR(10),
    telepon VARCHAR(20),
    email VARCHAR(100),
    npwp VARCHAR(20),
    kontak_person VARCHAR(50),
    batas_kredit DECIMAL(15,2) DEFAULT 0,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE pemasok (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_pemasok VARCHAR(20) UNIQUE NOT NULL,
    nama_pemasok VARCHAR(100) NOT NULL,
    alamat TEXT,
    kota VARCHAR(50),
    provinsi VARCHAR(50),
    negara VARCHAR(50),
    kode_pos VARCHAR(10),
    telepon VARCHAR(20),
    email VARCHAR(100),
    npwp VARCHAR(20),
    kontak_person VARCHAR(50),
    rekening VARCHAR(50),
    bank VARCHAR(50),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE transaksi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_transaksi VARCHAR(30) UNIQUE NOT NULL,
    tanggal_transaksi DATE NOT NULL,
    jenis_transaksi ENUM('penjualan', 'pembelian', 'penerimaan_kas', 'pengeluaran_kas', 'penyesuaian') NOT NULL,
    id_pelanggan INT NULL,
    id_pemasok INT NULL,
    id_mata_uang INT NOT NULL,
    kurs_mata_uang DECIMAL(15,4) NOT NULL DEFAULT 1,
    total_transaksi DECIMAL(15,2) NOT NULL,
    total_pajak DECIMAL(15,2) DEFAULT 0,
    total_diskon DECIMAL(15,2) DEFAULT 0,
    keterangan TEXT,
    status ENUM('draft', 'posted', 'batal') DEFAULT 'draft',
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id),
    FOREIGN KEY (id_pemasok) REFERENCES pemasok(id),
    FOREIGN KEY (id_mata_uang) REFERENCES mata_uang(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

CREATE TABLE detail_transaksi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_transaksi INT NOT NULL,
    id_akun INT NOT NULL,
    keterangan VARCHAR(255),
    jumlah DECIMAL(15,2) NOT NULL,
    tipe ENUM('debit', 'kredit') NOT NULL,
    id_mata_uang INT NOT NULL,
    kurs DECIMAL(15,4) NOT NULL DEFAULT 1,
    jumlah_idr DECIMAL(15,2) GENERATED ALWAYS AS (jumlah * kurs) STORED,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id) ON DELETE CASCADE,
    FOREIGN KEY (id_akun) REFERENCES akun_akuntansi(id),
    FOREIGN KEY (id_mata_uang) REFERENCES mata_uang(id)
);

CREATE TABLE jurnal_umum (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_jurnal VARCHAR(30) UNIQUE NOT NULL,
    tanggal_jurnal DATE NOT NULL,
    keterangan TEXT,
    id_transaksi INT NULL,
    status ENUM('draft', 'posted') DEFAULT 'draft',
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

CREATE TABLE detail_jurnal (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_jurnal INT NOT NULL,
    id_akun INT NOT NULL,
    keterangan VARCHAR(255),
    debit DECIMAL(15,2) NOT NULL DEFAULT 0,
    kredit DECIMAL(15,2) NOT NULL DEFAULT 0,
    id_mata_uang INT NOT NULL,
    kurs DECIMAL(15,4) NOT NULL DEFAULT 1,
    debit_idr DECIMAL(15,2) GENERATED ALWAYS AS (debit * kurs) STORED,
    kredit_idr DECIMAL(15,2) GENERATED ALWAYS AS (kredit * kurs) STORED,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_jurnal) REFERENCES jurnal_umum(id) ON DELETE CASCADE,
    FOREIGN KEY (id_akun) REFERENCES akun_akuntansi(id),
    FOREIGN KEY (id_mata_uang) REFERENCES mata_uang(id)
);

CREATE TABLE hutang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_hutang VARCHAR(30) UNIQUE NOT NULL,
    id_pemasok INT NOT NULL,
    id_transaksi INT NOT NULL,
    jumlah_hutang DECIMAL(15,2) NOT NULL,
    jumlah_bayar DECIMAL(15,2) DEFAULT 0,
    sisa_hutang DECIMAL(15,2) GENERATED ALWAYS AS (jumlah_hutang - jumlah_bayar) STORED,
    tanggal_jatuh_tempo DATE NOT NULL,
    status ENUM('belum_lunas', 'lunas', 'lebih_bayar') DEFAULT 'belum_lunas',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pemasok) REFERENCES pemasok(id),
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id)
);

CREATE TABLE piutang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_piutang VARCHAR(30) UNIQUE NOT NULL,
    id_pelanggan INT NOT NULL,
    id_transaksi INT NOT NULL,
    jumlah_piutang DECIMAL(15,2) NOT NULL,
    jumlah_bayar DECIMAL(15,2) DEFAULT 0,
    sisa_piutang DECIMAL(15,2) GENERATED ALWAYS AS (jumlah_piutang - jumlah_bayar) STORED,
    tanggal_jatuh_tempo DATE NOT NULL,
    status ENUM('belum_lunas', 'lunas', 'lebih_bayar') DEFAULT 'belum_lunas',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id),
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id)
);

CREATE TABLE pembayaran_hutang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_pembayaran VARCHAR(30) UNIQUE NOT NULL,
    id_hutang INT NOT NULL,
    tanggal_pembayaran DATE NOT NULL,
    jumlah_bayar DECIMAL(15,2) NOT NULL,
    id_mata_uang INT NOT NULL,
    kurs DECIMAL(15,4) NOT NULL DEFAULT 1,
    keterangan TEXT,
    id_transaksi INT NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_hutang) REFERENCES hutang(id),
    FOREIGN KEY (id_mata_uang) REFERENCES mata_uang(id),
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

CREATE TABLE pembayaran_piutang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_pembayaran VARCHAR(30) UNIQUE NOT NULL,
    id_piutang INT NOT NULL,
    tanggal_pembayaran DATE NOT NULL,
    jumlah_bayar DECIMAL(15,2) NOT NULL,
    id_mata_uang INT NOT NULL,
    kurs DECIMAL(15,4) NOT NULL DEFAULT 1,
    keterangan TEXT,
    id_transaksi INT NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_piutang) REFERENCES piutang(id),
    FOREIGN KEY (id_mata_uang) REFERENCES mata_uang(id),
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

CREATE TABLE log_aktivitas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_pengguna INT NOT NULL,
    aktivitas VARCHAR(100) NOT NULL,
    tabel_terkait VARCHAR(50),
    id_terkait INT,
    detail_aktivitas TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id)
);

CREATE TABLE pengaturan_sistem (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_pengaturan VARCHAR(50) UNIQUE NOT NULL,
    nilai_pengaturan TEXT,
    keterangan TEXT,
    updated_by INT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES pengguna(id)
);

INSERT INTO mata_uang (kode_mata_uang, nama_mata_uang, simbol, negara) VALUES
('IDR', 'Rupiah Indonesia', 'Rp', 'Indonesia'),
('USD', 'Dollar Amerika', '$', 'Amerika Serikat'),
('EUR', 'Euro', '€', 'Uni Eropa'),
('GBP', 'Pound Sterling', '£', 'Inggris'),
('JPY', 'Yen Jepang', '¥', 'Jepang'),
('CNY', 'Yuan China', '¥', 'China'),
('INR', 'Rupee India', '₹', 'India'),
('SGD', 'Dollar Singapura', 'S$', 'Singapura'),
('MYR', 'Ringgit Malaysia', 'RM', 'Malaysia'),
('AUD', 'Dollar Australia', 'A$', 'Australia');

INSERT INTO kurs_mata_uang (id_mata_uang, mata_uang_base, nilai_kurs, tanggal_kurs) VALUES
(1, 'IDR', 1, CURDATE()),
(2, 'IDR', 15800, CURDATE()),
(3, 'IDR', 17200, CURDATE()),
(4, 'IDR', 20200, CURDATE()),
(5, 'IDR', 106, CURDATE()),
(6, 'IDR', 2200, CURDATE()),
(7, 'IDR', 190, CURDATE()),
(8, 'IDR', 11700, CURDATE()),
(9, 'IDR', 3600, CURDATE()),
(10, 'IDR', 10300, CURDATE());

INSERT INTO akun_akuntansi (kode_akun, nama_akun, jenis_akun, golongan_akun, saldo_normal, tingkat_akun) VALUES
('1', 'ASET', 'aset', 'neraca', 'debit', 'header'),
('11', 'ASET LANCAR', 'aset', 'neraca', 'debit', 'header'),
('111', 'KAS DAN BANK', 'aset', 'neraca', 'debit', 'header'),
('1111', 'KAS', 'aset', 'neraca', 'debit', 'detail'),
('1112', 'BANK', 'aset', 'neraca', 'debit', 'detail'),
('112', 'PIUTANG USAHA', 'aset', 'neraca', 'debit', 'header'),
('1121', 'PIUTANG DAGANG', 'aset', 'neraca', 'debit', 'detail'),
('113', 'PERSEDIAAN', 'aset', 'neraca', 'debit', 'header'),
('1131', 'BARANG DAGANG', 'aset', 'neraca', 'debit', 'detail'),
('12', 'ASET TETAP', 'aset', 'neraca', 'debit', 'header'),
('121', 'TANAH', 'aset', 'neraca', 'debit', 'detail'),
('122', 'GEDUNG', 'aset', 'neraca', 'debit', 'detail'),
('2', 'KEWAJIBAN', 'kewajiban', 'neraca', 'kredit', 'header'),
('21', 'KEWAJIBAN LANCAR', 'kewajiban', 'neraca', 'kredit', 'header'),
('211', 'HUTANG USAHA', 'kewajiban', 'neraca', 'kredit', 'header'),
('2111', 'HUTANG DAGANG', 'kewajiban', 'neraca', 'kredit', 'detail'),
('3', 'EKUITAS', 'ekuitas', 'neraca', 'kredit', 'header'),
('31', 'MODAL', 'ekuitas', 'neraca', 'kredit', 'header'),
('311', 'MODAL SAHAM', 'ekuitas', 'neraca', 'kredit', 'detail'),
('32', 'LABA DITAHAN', 'ekuitas', 'neraca', 'kredit', 'detail'),
('4', 'PENDAPATAN', 'pendapatan', 'laba_rugi', 'kredit', 'header'),
('41', 'PENDAPATAN USAHA', 'pendapatan', 'laba_rugi', 'kredit', 'header'),
('411', 'PENJUALAN', 'pendapatan', 'laba_rugi', 'kredit', 'detail'),
('5', 'BEBAN', 'beban', 'laba_rugi', 'debit', 'header'),
('51', 'HARGA POKOK PENJUALAN', 'beban', 'laba_rugi', 'debit', 'header'),
('511', 'HPP', 'beban', 'laba_rugi', 'debit', 'detail'),
('52', 'BEBAN USAHA', 'beban', 'laba_rugi', 'debit', 'header'),
('521', 'BEBAN GAJI', 'beban', 'laba_rugi', 'debit', 'detail'),
('522', 'BEBAN SEWA', 'beban', 'laba_rugi', 'debit', 'detail');

-- Insert pengaturan sistem awal
INSERT INTO pengaturan_sistem (nama_pengaturan, nilai_pengaturan, keterangan) VALUES
('nama_perusahaan', 'PLANET', 'Nama perusahaan'),
('alamat_perusahaan', 'JL Talagasari, No. 35, Kawalimukti, Kawali, Kawalimukti, Ciamis, Kabupaten Ciamis, Jawa Barat 46253', 'Alamat perusahaan'),
('telepon_perusahaan', '+62-857-9565-3902', 'Telepon perusahaan'),
('email_perusahaan', 'planet@gmail.com', 'Email perusahaan'),
('mata_uang_default', 'IDR', 'Mata uang default sistem'),
('periode_akuntansi', '2026', 'Periode akuntansi aktif');

INSERT INTO pengguna (username, email, password_hash, nama_lengkap, peran) VALUES
('admin', 'admin@company.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator Sistem', 'admin');

-- =====================================================
-- MODUL KHUSUS EKSPOR - IMPOR
-- =====================================================

-- Tabel Barang (Data barang yang diperjualbelikan)
CREATE TABLE barang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_barang VARCHAR(30) UNIQUE NOT NULL,
    nama_barang VARCHAR(200) NOT NULL,
    deskripsi_barang TEXT,
    satuan VARCHAR(20) NOT NULL,
    harga_beli_default DECIMAL(15,2) DEFAULT 0,
    harga_jual_default DECIMAL(15,2) DEFAULT 0,
    berat DECIMAL(10,3) DEFAULT 0, -- dalam kg
    volume DECIMAL(10,3) DEFAULT 0, -- dalam m3
    negara_asal VARCHAR(50),
    kategori_barang VARCHAR(100),
    kode_hs VARCHAR(20), -- Kode Harmonized System untuk bea cukai
    status_barang ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

-- Tabel Gudang
CREATE TABLE gudang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_gudang VARCHAR(20) UNIQUE NOT NULL,
    nama_gudang VARCHAR(100) NOT NULL,
    lokasi VARCHAR(255) NOT NULL,
    alamat TEXT,
    kota VARCHAR(50),
    provinsi VARCHAR(50),
    negara VARCHAR(50),
    kode_pos VARCHAR(10),
    telepon VARCHAR(20),
    penanggung_jawab VARCHAR(100),
    kapasitas_maksimal DECIMAL(15,2) DEFAULT 0,
    status_gudang ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

-- Tabel Stok Barang (Relasi barang & gudang)
CREATE TABLE stok_barang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_barang INT NOT NULL,
    id_gudang INT NOT NULL,
    jumlah_stok DECIMAL(15,3) NOT NULL DEFAULT 0,
    stok_minimum DECIMAL(15,3) DEFAULT 0,
    stok_maksimum DECIMAL(15,3) DEFAULT 0,
    harga_rata_rata DECIMAL(15,2) DEFAULT 0, -- HPP rata-rata (FIFO/Average)
    tanggal_update_terakhir DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_barang_gudang (id_barang, id_gudang),
    FOREIGN KEY (id_barang) REFERENCES barang(id),
    FOREIGN KEY (id_gudang) REFERENCES gudang(id)
);

-- Tabel Mutasi Stok (Tracking stok masuk/keluar)
CREATE TABLE mutasi_stok (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_barang INT NOT NULL,
    id_gudang INT NOT NULL,
    tipe_mutasi ENUM('masuk', 'keluar', 'penyesuaian', 'transfer') NOT NULL,
    jumlah_mutasi DECIMAL(15,3) NOT NULL,
    stok_sebelum DECIMAL(15,3) NOT NULL,
    stok_sesudah DECIMAL(15,3) NOT NULL,
    harga_satuan DECIMAL(15,2) DEFAULT 0,
    total_nilai DECIMAL(15,2) DEFAULT 0,
    referensi_tipe VARCHAR(50), -- pembelian, penjualan, penyesuaian, transfer
    referensi_id INT,
    keterangan TEXT,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id),
    FOREIGN KEY (id_gudang) REFERENCES gudang(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

-- Tabel Pengiriman Internasional
CREATE TABLE pengiriman_internasional (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_transaksi INT NOT NULL,
    jenis_pengiriman ENUM('laut', 'udara', 'darat', 'ekspres') NOT NULL,
    no_kontainer VARCHAR(50),
    no_pengiriman VARCHAR(50) UNIQUE NOT NULL,
    pelabuhan_asal VARCHAR(100),
    pelabuhan_tujuan VARCHAR(100),
    negara_asal VARCHAR(50),
    negara_tujuan VARCHAR(50),
    tanggal_berangkat DATE,
    estimasi_tiba DATE,
    tanggal_tiba_actual DATE,
    status_pengiriman ENUM('disiapkan', 'dalam_perjalanan', 'tiba', 'selesai', 'batal') DEFAULT 'disiapkan',
    nama_pengirim VARCHAR(100),
    nama_penerima VARCHAR(100),
    alamat_pengirim TEXT,
    alamat_penerima TEXT,
    berat_total DECIMAL(10,3) DEFAULT 0,
    volume_total DECIMAL(10,3) DEFAULT 0,
    keterangan TEXT,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

-- =====================================================
-- BIAYA EKSPOR - IMPOR
-- =====================================================

-- Tabel Biaya Impor Ekspor
CREATE TABLE biaya_impor_ekspor (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_transaksi INT NOT NULL,
    id_pengiriman INT NULL,
    jenis_biaya ENUM('bea_cukai', 'pajak_impor', 'pajak_ekspor', 'ongkir', 'asuransi', 'handling', 'trucking', 'biaya_lain') NOT NULL,
    nama_biaya VARCHAR(100),
    jumlah_biaya DECIMAL(15,2) NOT NULL,
    id_mata_uang INT NOT NULL,
    kurs DECIMAL(15,4) NOT NULL DEFAULT 1,
    jumlah_idr DECIMAL(15,2) GENERATED ALWAYS AS (jumlah_biaya * kurs) STORED,
    persentase_dari_transaksi DECIMAL(5,2) DEFAULT 0, -- Jika biaya berdasarkan % dari nilai transaksi
    keterangan TEXT,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id),
    FOREIGN KEY (id_pengiriman) REFERENCES pengiriman_internasional(id),
    FOREIGN KEY (id_mata_uang) REFERENCES mata_uang(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

-- =====================================================
-- SELISIH KURS (PENTING BANGET)
-- =====================================================

-- Tabel Selisih Kurs
CREATE TABLE selisih_kurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_transaksi INT NOT NULL,
    id_pembayaran INT NULL, -- Untuk pembayaran yang kursnya berbeda
    kurs_awal DECIMAL(15,4) NOT NULL, -- Kurs saat transaksi
    kurs_bayar DECIMAL(15,4) NOT NULL, -- Kurs saat pembayaran
    jumlah_transaksi DECIMAL(15,2) NOT NULL, -- Jumlah dalam mata uang asing
    selisih_kurs DECIMAL(15,2) GENERATED ALWAYS AS ((kurs_bayar - kurs_awal) * jumlah_transaksi) STORED,
    id_akun_selisih_kurs INT NOT NULL, -- Akun untuk mencatat selisih kurs
    tipe_selisih ENUM('rugi', 'untung') GENERATED ALWAYS AS (
        CASE WHEN (kurs_bayar - kurs_awal) * jumlah_transaksi >= 0 THEN 'untung' ELSE 'rugi' END
    ) STORED,
    keterangan TEXT,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id),
    FOREIGN KEY (id_pembayaran) REFERENCES pembayaran_piutang(id),
    FOREIGN KEY (id_akun_selisih_kurs) REFERENCES akun_akuntansi(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

-- =====================================================
-- PERSEDIAAN AKUNTANSI
-- =====================================================

-- Tabel Mutasi Persediaan
CREATE TABLE mutasi_persediaan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_barang INT NOT NULL,
    tipe_mutasi ENUM('masuk', 'keluar', 'penyesuaian') NOT NULL,
    jumlah_mutasi DECIMAL(15,3) NOT NULL,
    harga_satuan DECIMAL(15,2) NOT NULL,
    total_nilai DECIMAL(15,2) GENERATED ALWAYS AS (jumlah_mutasi * harga_satuan) STORED,
    metode_penilaian ENUM('FIFO', 'AVERAGE', 'LIFO') DEFAULT 'FIFO',
    referensi_tipe VARCHAR(50), -- pembelian, penjualan, penyesuaian
    referensi_id INT,
    saldo_awal DECIMAL(15,3) NOT NULL,
    saldo_akhir DECIMAL(15,3) GENERATED ALWAYS AS (saldo_awal + jumlah_mutasi) STORED,
    nilai_persediaan_awal DECIMAL(15,2) NOT NULL,
    nilai_persediaan_akhir DECIMAL(15,2) GENERATED ALWAYS AS (nilai_persediaan_awal + (jumlah_mutasi * harga_satuan)) STORED,
    keterangan TEXT,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_barang) REFERENCES barang(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

-- =====================================================
-- DOKUMEN PERDAGANGAN INTERNASIONAL
-- =====================================================

-- Tabel Dokumen Perdagangan
CREATE TABLE dokumen_perdagangan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_transaksi INT NOT NULL,
    id_pengiriman INT NULL,
    jenis_dokumen ENUM('invoice', 'packing_list', 'bill_of_lading', 'surat_jalan', 'dokumen_bea_cukai', 'certificate_origin', 'dokumen_lain') NOT NULL,
    nomor_dokumen VARCHAR(100),
    tanggal_dokumen DATE,
    file_path VARCHAR(500), -- Path untuk upload file
    file_name VARCHAR(255), -- Original filename
    file_size DECIMAL(10,2), -- File size in KB
    mime_type VARCHAR(100),
    keterangan TEXT,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id),
    FOREIGN KEY (id_pengiriman) REFERENCES pengiriman_internasional(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

-- =====================================================
-- PAJAK
-- =====================================================

-- Tabel Pajak Transaksi
CREATE TABLE pajak_transaksi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    id_transaksi INT NOT NULL,
    jenis_pajak ENUM('PPN', 'PPH_21', 'PPH_22', 'PPH_23', 'PPH_25', 'PPH_26', 'bea_masuk', 'bea_keluar', 'pajak_lain') NOT NULL,
    nama_pajak VARCHAR(100),
    persentase_pajak DECIMAL(5,2) NOT NULL,
    dasar_pengenaan_pajak DECIMAL(15,2) NOT NULL,
    nilai_pajak DECIMAL(15,2) NOT NULL,
    id_mata_uang INT NOT NULL,
    kurs DECIMAL(15,4) NOT NULL DEFAULT 1,
    nilai_pajak_idr DECIMAL(15,2) GENERATED ALWAYS AS (nilai_pajak * kurs) STORED,
    nomor_faktur_pajak VARCHAR(50),
    tanggal_faktur_pajak DATE,
    status_pajak ENUM('dipungut', 'dibayar', 'dalam_proses') DEFAULT 'dipungut',
    keterangan TEXT,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_transaksi) REFERENCES transaksi(id),
    FOREIGN KEY (id_mata_uang) REFERENCES mata_uang(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id)
);

-- =====================================================
-- TUTUP BUKU & PERIODE AKUNTANSI
-- =====================================================

-- Tabel Periode Akuntansi
CREATE TABLE periode_akuntansi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_periode VARCHAR(20) UNIQUE NOT NULL,
    nama_periode VARCHAR(100) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    status_periode ENUM('terbuka', 'tutup', 'lock') DEFAULT 'terbuka',
    periode_sebelumnya_id INT NULL,
    periode_berikutnya_id INT NULL,
    total_transaksi INT DEFAULT 0,
    total_nilai_transaksi DECIMAL(15,2) DEFAULT 0,
    keterangan TEXT,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (periode_sebelumnya_id) REFERENCES periode_akuntansi(id),
    FOREIGN KEY (periode_berikutnya_id) REFERENCES periode_akuntansi(id),
    FOREIGN KEY (created_by) REFERENCES pengguna(id),
    CONSTRAINT chk_tanggal CHECK (tanggal_selesai > tanggal_mulai)
);

-- =====================================================
-- AUDIT LOG DETAIL
-- =====================================================

-- Tabel Audit Trail
CREATE TABLE audit_trail (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tabel_terkait VARCHAR(50) NOT NULL,
    id_terkait INT NOT NULL,
    jenis_aksi ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    data_lama JSON, -- Data sebelum perubahan
    data_baru JSON, -- Data setelah perubahan,
    kolom_yang_berubah JSON, -- List kolom yang berubah
    waktu_perubahan DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_pengguna INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    sql_query TEXT, -- Query yang dieksekusi
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id)
);

-- =====================================================
-- UPDATE TABEL TRANSAKSI UNTUK EKSPOR IMPOR
-- =====================================================

-- Update tabel transaksi untuk mendukung ekspor-impor
ALTER TABLE transaksi 
ADD COLUMN id_pengiriman INT NULL AFTER id_mata_uang,
ADD COLUMN jenis_transaksi_ekspor_impor ENUM('ekspor', 'impor', 'lokal') DEFAULT 'lokal' AFTER jenis_transaksi,
ADD COLUMN no_invoice_ekspor VARCHAR(50) NULL AFTER no_transaksi,
ADD COLUMN no_po VARCHAR(50) NULL AFTER no_invoice_ekspor,
ADD COLUMN tanggal_po DATE NULL AFTER no_po,
ADD COLUMN incoterms VARCHAR(10) NULL AFTER keterangan, -- FOB, CIF, EXW, dll
ADD COLUMN nilai_asuransi DECIMAL(15,2) DEFAULT 0 AFTER incoterms,
ADD COLUMN nilai_freight DECIMAL(15,2) DEFAULT 0 AFTER nilai_asuransi,
ADD COLUMN total_biaya_tambahan DECIMAL(15,2) DEFAULT 0 AFTER total_diskon,
ADD COLUMN id_periode_akuntansi INT NULL AFTER created_by,
ADD FOREIGN KEY (id_pengiriman) REFERENCES pengiriman_internasional(id),
ADD FOREIGN KEY (id_periode_akuntansi) REFERENCES periode_akuntansi(id);

-- Update tabel detail_transaksi untuk mendukung barang
ALTER TABLE detail_transaksi 
ADD COLUMN id_barang INT NULL AFTER id_akun,
ADD COLUMN jumlah_barang DECIMAL(15,3) DEFAULT 0 AFTER jumlah,
ADD COLUMN harga_satuan_barang DECIMAL(15,2) DEFAULT 0 AFTER jumlah_barang,
ADD FOREIGN KEY (id_barang) REFERENCES barang(id);

-- =====================================================
-- TRIGGER UNTUK AUDIT TRAIL
-- =====================================================

DELIMITER //

-- Trigger untuk audit INSERT
CREATE TRIGGER audit_insert AFTER INSERT ON pengguna
FOR EACH ROW
BEGIN
    INSERT INTO audit_trail (tabel_terkait, id_terkait, jenis_aksi, data_baru, id_pengguna, ip_address, user_agent)
    VALUES ('pengguna', NEW.id, 'INSERT', JSON_OBJECT(
        'username', NEW.username,
        'email', NEW.email,
        'nama_lengkap', NEW.nama_lengkap,
        'peran', NEW.peran,
        'status', NEW.status
    ), NEW.id, CONNECTION_ID(), USER());
END//

-- Trigger untuk audit UPDATE
CREATE TRIGGER audit_update AFTER UPDATE ON pengguna
FOR EACH ROW
BEGIN
    DECLARE changes JSON;
    SET changes = JSON_OBJECT();
    
    IF OLD.nama_lengkap != NEW.nama_lengkap THEN
        SET changes = JSON_SET(changes, '$.nama_lengkap', JSON_OBJECT('old', OLD.nama_lengkap, 'new', NEW.nama_lengkap));
    END IF;
    
    IF OLD.email != NEW.email THEN
        SET changes = JSON_SET(changes, '$.email', JSON_OBJECT('old', OLD.email, 'new', NEW.email));
    END IF;
    
    IF OLD.status != NEW.status THEN
        SET changes = JSON_SET(changes, '$.status', JSON_OBJECT('old', OLD.status, 'new', NEW.status));
    END IF;
    
    IF JSON_LENGTH(changes) > 0 THEN
        INSERT INTO audit_trail (tabel_terkait, id_terkait, jenis_aksi, data_lama, data_baru, kolom_yang_berubah, id_pengguna, ip_address, user_agent)
        VALUES ('pengguna', NEW.id, 'UPDATE', 
                JSON_OBJECT('nama_lengkap', OLD.nama_lengkap, 'email', OLD.email, 'status', OLD.status),
                JSON_OBJECT('nama_lengkap', NEW.nama_lengkap, 'email', NEW.email, 'status', NEW.status),
                changes, NEW.id, CONNECTION_ID(), USER());
    END IF;
END//

DELIMITER ;

-- =====================================================
-- INSERT DATA AWAL UNTUK MODUL BARU
-- =====================================================

-- Insert data awal gudang
INSERT INTO gudang (kode_gudang, nama_gudang, lokasi, alamat, kota, provinsi, negara, penanggung_jawab, created_by) VALUES
('GUD001', 'Gudang Utama Jakarta', 'Jl. Raya Jakarta No. 100', 'Jl. Raya Jakarta No. 100, Kelapa Gading', 'Jakarta', 'DKI Jakarta', 'Indonesia', 'Budi Santoso', 1),
('GUD002', 'Gudang Surabaya', 'Jl. Raya Surabaya No. 50', 'Jl. Raya Surabaya No. 50, Gubeng', 'Surabaya', 'Jawa Timur', 'Indonesia', 'Ahmad Wijaya', 1),
('GUD003', 'Gudang Batam', 'Kawasan FTZ Batam', 'Kawasan Free Trade Zone Batam Center', 'Batam', 'Kepulauan Riau', 'Indonesia', 'Siti Nurhaliza', 1);

-- Insert data awal barang
INSERT INTO barang (kode_barang, nama_barang, deskripsi_barang, satuan, harga_beli_default, harga_jual_default, berat, volume, negara_asal, kategori_barang, kode_hs, created_by) VALUES
('BRG001', 'Komputer Laptop ASUS ROG', 'Laptop gaming ASUS ROG dengan spesifikasi tinggi', 'unit', 15000000, 18000000, 2.5, 0.005, 'China', 'Elektronik', '84713000', 1),
('BRG002', 'Smartphone Samsung Galaxy', 'Smartphone Samsung Galaxy series', 'unit', 8000000, 9500000, 0.2, 0.0005, 'Korea Selatan', 'Elektronik', '85171300', 1),
('BRG003', 'Kemeja Batik Premium', 'Kemeja batik premium kualitas ekspor', 'pcs', 150000, 250000, 0.3, 0.001, 'Indonesia', 'Tekstil', '62063000', 1),
('BRG004', 'Kopi Arabica Specialty', 'Kopi arabica specialty grade A', 'kg', 120000, 180000, 1, 0.002, 'Indonesia', 'Agrikultur', '09011100', 1),
('BRG005', 'Minyak Kelapa Sawit', 'Minyak kelapa sawit kualitas ekspor', 'liter', 15000, 20000, 0.9, 0.001, 'Indonesia', 'Agrikultur', '15119020', 1);

-- Insert stok awal
INSERT INTO stok_barang (id_barang, id_gudang, jumlah_stok, stok_minimum, harga_rata_rata) VALUES
(1, 1, 50, 10, 15000000),
(2, 1, 100, 20, 8000000),
(3, 2, 200, 50, 150000),
(4, 3, 500, 100, 120000),
(5, 3, 1000, 200, 15000);

-- Insert periode akuntansi awal
INSERT INTO periode_akuntansi (kode_periode, nama_periode, tanggal_mulai, tanggal_selesai, status_periode, created_by) VALUES
('PA2024', 'Periode Akuntansi 2024', '2024-01-01', '2024-12-31', 'terbuka', 1),
('PA2023', 'Periode Akuntansi 2023', '2023-01-01', '2023-12-31', 'tutup', 1);

-- Update transaksi untuk periode akuntansi
UPDATE transaksi SET id_periode_akuntansi = 1 WHERE id_periode_akuntansi IS NULL;

-- Tambahkan akun akuntansi untuk modul ekspor-impor
INSERT INTO akun_akuntansi (kode_akun, nama_akun, jenis_akun, golongan_akun, saldo_normal, tingkat_akun) VALUES
('1132', 'PERSEDIAAN BARANG DAGANG', 'aset', 'neraca', 'debit', 'detail'),
('5111', 'HARGA POKOK PENJUALAN EKSPOR', 'beban', 'laba_rugi', 'debit', 'detail'),
('5112', 'HARGA POKOK PENJUALAN LOKAL', 'beban', 'laba_rugi', 'debit', 'detail'),
('523', 'BEBAN EKSPOR IMPOR', 'beban', 'laba_rugi', 'debit', 'header'),
('5231', 'BEBA CUKAI', 'beban', 'laba_rugi', 'debit', 'detail'),
('5232', 'ONGKIR EKSPOR IMPOR', 'beban', 'laba_rugi', 'debit', 'detail'),
('5233', 'ASURANSI PENGIRIMAN', 'beban', 'laba_rugi', 'debit', 'detail'),
('5234', 'HANDLING CHARGE', 'beban', 'laba_rugi', 'debit', 'detail'),
('5235', 'BIAYA BANK EKSPOR IMPOR', 'beban', 'laba_rugi', 'debit', 'detail'),
('4111', 'PENJUALAN EKSPOR', 'pendapatan', 'laba_rugi', 'kredit', 'detail'),
('4112', 'PENJUALAN LOKAL', 'pendapatan', 'laba_rugi', 'kredit', 'detail'),
('4113', 'PENDAPATAN SELISIH KURS', 'pendapatan', 'laba_rugi', 'kredit', 'detail'),
('5236', 'RUGI SELISIH KURS', 'beban', 'laba_rugi', 'debit', 'detail'),
('212', 'PAJAK DIPUNGUT', 'kewajiban', 'neraca', 'kredit', 'header'),
('2121', 'PPN KELUARAN', 'kewajiban', 'neraca', 'kredit', 'detail'),
('2122', 'PPH TERUTANG', 'kewajiban', 'neraca', 'kredit', 'detail'),
('114', 'PIUTANG PAJAK', 'aset', 'neraca', 'debit', 'header'),
('1141', 'PPN MASUKAN', 'aset', 'neraca', 'debit', 'detail'),
('1142', 'PPH DIPOTONG', 'aset', 'neraca', 'debit', 'detail');

-- Update pengaturan sistem untuk modul baru
INSERT INTO pengaturan_sistem (nama_pengaturan, nilai_pengaturan, keterangan) VALUES
('metode_penilaian_persediaan', 'FIFO', 'Metode penilaian persediaan default'),
('periode_akuntansi_aktif', '1', 'ID periode akuntansi yang sedang aktif'),
('auto_generate_selisih_kurs', 'true', 'Otomatis generate selisih kurs saat pembayaran'),
('require_dokumen_ekspor', 'true', 'Wajib upload dokumen untuk transaksi ekspor'),
('default_incoterms', 'FOB', 'Incoterms default untuk transaksi ekspor'),
('mata_uang_reporting', 'IDR', 'Mata uang untuk laporan keuangan');
