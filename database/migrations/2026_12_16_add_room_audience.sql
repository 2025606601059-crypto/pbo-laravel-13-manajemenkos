USE manajemen_indekos;

ALTER TABLE rooms
    ADD COLUMN room_audience ENUM('Keluarga', 'Mahasiswa')
    NOT NULL DEFAULT 'Mahasiswa' AFTER room_type;
