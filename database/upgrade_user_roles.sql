USE db_ppdb_smk;

ALTER TABLE users
    MODIFY role ENUM('admin', 'panitia', 'verifikator', 'siswa') NOT NULL DEFAULT 'siswa',
    ADD COLUMN status_user ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif' AFTER role;

-- Jalankan sekali untuk menjadikan akun yang sudah ada sebagai admin.
-- Ganti email di bawah dengan email akun admin yang akan digunakan.
-- UPDATE users SET role = 'admin' WHERE email = 'admin@smknusantara.sch.id';
