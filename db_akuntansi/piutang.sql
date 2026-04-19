CREATE TABLE customer (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_customer VARCHAR(100) NOT NULL
);

CREATE TABLE piutang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_customer INT NOT NULL,
    no_invoice VARCHAR(50) NOT NULL,
    tanggal DATE NOT NULL,
    jumlah DECIMAL(15,2) NOT NULL DEFAULT 0,
    status ENUM('lunas','belum') NOT NULL DEFAULT 'belum',
    FOREIGN KEY (id_customer) REFERENCES customer(id)
);

INSERT INTO customer (nama_customer) VALUES 
('PT. Alpha'),
('CV. Beta');

INSERT INTO piutang (id_customer, no_invoice, tanggal, jumlah, status) VALUES
(1, 'INV-001', '2026-01-05', 1000000, 'belum'),
(2, 'INV-002', '2026-01-10', 500000, 'lunas');
