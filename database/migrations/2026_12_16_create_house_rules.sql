USE manajemen_indekos;

CREATE TABLE house_rules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rule_text TEXT NOT NULL,
    display_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO house_rules (rule_text, display_order) VALUES
    ('Jaga kebersihan kamar dan area bersama.', 1),
    ('Gunakan fasilitas bersama dengan tertib dan bertanggung jawab.', 2),
    ('Tamu wajib meminta izin kepada pengelola dan tidak menginap tanpa persetujuan.', 3),
    ('Bayar sewa dan tagihan sesuai tanggal jatuh tempo.', 4),
    ('Laporkan kerusakan fasilitas kepada pengelola.', 5),
    ('Hindari kebisingan pada malam hari agar kenyamanan penghuni terjaga.', 6),
    ('Dilarang melakukan aktivitas yang melanggar hukum di lingkungan kos.', 7);
