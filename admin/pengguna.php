<?php
include_once __DIR__ . '/../includes/roles.php';
require_role('admin');
include_once __DIR__ . '/../config/database.php';

$roles = ['admin', 'panitia', 'verifikator', 'siswa'];
$pesan = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!role_csrf_valid()) {
        $pesan = 'Permintaan tidak valid. Muat ulang halaman.';
    } else {
        $aksi = $_POST['aksi'] ?? '';
        $id = (int) ($_POST['id_user'] ?? 0);
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? '';
        $status = $_POST['status_user'] ?? 'aktif';

        if ($aksi == 'tambah' && in_array($role, $roles, true) && in_array($status, ['aktif', 'nonaktif'], true) && $nama != '' && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($_POST['password'] ?? '') >= 8) {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($db, 'INSERT INTO users (nama,email,password,role,status_user) VALUES (?,?,?,?,?)');
            mysqli_stmt_bind_param($stmt, 'sssss', $nama, $email, $hash, $role, $status);
            $pesan = mysqli_stmt_execute($stmt) ? 'Pengguna berhasil ditambahkan.' : 'Gagal menambah pengguna. Email mungkin sudah digunakan.';
        } elseif ($aksi == 'ubah' && $id > 0 && in_array($role, $roles, true) && in_array($status, ['aktif', 'nonaktif'], true) && $nama != '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($id == (int) $_SESSION['id_user'] && ($role != 'admin' || $status != 'aktif')) {
                $pesan = 'Role dan status akun admin yang sedang digunakan tidak dapat diubah.';
            } elseif (!empty($_POST['password']) && strlen($_POST['password']) < 8) {
                $pesan = 'Password baru minimal 8 karakter.';
            } else {
                $stmt = mysqli_prepare($db, 'UPDATE users SET nama=?,email=?,role=?,status_user=? WHERE id_user=?');
                mysqli_stmt_bind_param($stmt, 'ssssi', $nama, $email, $role, $status, $id);
                if (mysqli_stmt_execute($stmt)) {
                    if (!empty($_POST['password'])) {
                        $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
                        $passwordStmt = mysqli_prepare($db, 'UPDATE users SET password=? WHERE id_user=?');
                        mysqli_stmt_bind_param($passwordStmt, 'si', $hash, $id);
                        mysqli_stmt_execute($passwordStmt);
                    }
                    $pesan = 'Data pengguna berhasil diperbarui.';
                } else {
                    $pesan = 'Gagal memperbarui pengguna. Email mungkin sudah dipakai akun lain.';
                }
            }
        } elseif ($aksi == 'hapus' && $id > 0 && $id != (int) $_SESSION['id_user']) {
            $stmt = mysqli_prepare($db, 'DELETE FROM users WHERE id_user=?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            $pesan = mysqli_stmt_execute($stmt) ? 'Pengguna berhasil dihapus.' : 'Gagal menghapus pengguna yang masih memiliki data terkait.';
        } else {
            $pesan = 'Periksa kembali data pengguna.';
        }
    }
}

$cari = mysqli_real_escape_string($db, trim($_GET['cari'] ?? ''));
$filterRole = $_GET['role'] ?? '';
$sql = "SELECT id_user,nama,email,role,status_user FROM users WHERE (nama LIKE '%$cari%' OR email LIKE '%$cari%')";
if (in_array($filterRole, $roles, true)) $sql .= " AND role='" . mysqli_real_escape_string($db, $filterRole) . "'";
$sql .= ' ORDER BY id_user DESC';
$users = mysqli_query($db, $sql);
$editUser = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $editQuery = mysqli_query($db, "SELECT id_user,nama,email,role,status_user FROM users WHERE id_user='$editId' LIMIT 1");
    $editUser = $editQuery ? mysqli_fetch_assoc($editQuery) : null;
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Manajemen Pengguna | PPDB</title><link rel="stylesheet" href="../siswa/auth.css"><style>.user-actions{display:flex;gap:6px}.user-table{width:100%;border-collapse:collapse;margin:18px 0;font-size:13px}.user-table th,.user-table td{padding:10px;border-bottom:1px solid #e5edf6;text-align:left}.user-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:15px 0;padding:16px;background:#f7faff;border-radius:12px}.user-form label{font-size:12px;font-weight:bold}.user-form input,.user-form select{display:block;width:100%;padding:10px;margin-top:5px;border:1px solid #d5e2f1;border-radius:8px}@media(max-width:700px){.user-form{grid-template-columns:1fr}.user-table{font-size:11px}}</style></head><body>
<header class="auth-header"><a class="brand" href="dashboard.php"><span class="brand-logo">⌂</span><span>SMK<br><b>Nusantara</b></span></a><a class="back-link" href="../auth/logout.php">Keluar</a></header>
<main class="student-shell"><div class="student-top"><div><h1>Manajemen Pengguna</h1><p>Kelola akun, role, dan status pengguna PPDB.</p></div><p>Admin: <b><?= htmlspecialchars($_SESSION['user'], ENT_QUOTES, 'UTF-8') ?></b></p></div><div class="student-layout"><aside class="student-sidebar"><nav class="student-nav"><a href="dashboard.php">▦ Dashboard</a><a class="active" href="pengguna.php">♙ Manajemen Pengguna</a></nav></aside><section class="student-main-card">
<?php if ($pesan != ''): ?><div class="alert alert-info"><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<h2><?= $editUser ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h2>
<form class="user-form" method="post" action="pengguna.php<?= $editUser ? '?edit=' . (int) $editUser['id_user'] : '' ?>"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(role_csrf_token(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="aksi" value="<?= $editUser ? 'ubah' : 'tambah' ?>"><?php if ($editUser): ?><input type="hidden" name="id_user" value="<?= (int) $editUser['id_user'] ?>"><?php endif; ?>
<label>Nama Lengkap<input name="nama" required value="<?= htmlspecialchars($editUser['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label><label>Email<input type="email" name="email" required value="<?= htmlspecialchars($editUser['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label><label>Password <?= $editUser ? '(kosongkan jika tidak diubah)' : '' ?><input type="password" name="password" <?= $editUser ? '' : 'required minlength="8"' ?>></label><label>Role<select name="role" required><?php foreach ($roles as $role): ?><option value="<?= $role ?>" <?= ($editUser['role'] ?? 'siswa') == $role ? 'selected' : '' ?>><?= ucfirst($role) ?></option><?php endforeach; ?></select></label><?php if ($editUser): ?><label>Status<select name="status_user"><option value="aktif" <?= $editUser['status_user'] == 'aktif' ? 'selected' : '' ?>>Aktif</option><option value="nonaktif" <?= $editUser['status_user'] == 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option></select></label><?php endif; ?><div><button class="btn-primary" type="submit"><?= $editUser ? 'Simpan Perubahan' : 'Tambah Pengguna' ?></button><?php if ($editUser): ?> <a class="btn-secondary" href="pengguna.php">Batal</a><?php endif; ?></div></form>
<form method="get" action="pengguna.php" class="form-actions"><input name="cari" placeholder="Cari nama atau email" value="<?= htmlspecialchars($_GET['cari'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><select name="role"><option value="">Semua Role</option><?php foreach ($roles as $role): ?><option value="<?= $role ?>" <?= $filterRole == $role ? 'selected' : '' ?>><?= ucfirst($role) ?></option><?php endforeach; ?></select><button class="btn-secondary">Cari</button></form>
<div style="overflow-x:auto"><table class="user-table"><thead><tr><th>No</th><th>Nama Lengkap</th><th>Email</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php $no=1; if ($users): while ($row=mysqli_fetch_assoc($users)): ?><tr><td><?= $no++ ?></td><td><?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></td><td><?= ucfirst($row['role']) ?></td><td><?= ucfirst($row['status_user']) ?></td><td><div class="user-actions"><a class="btn-secondary" href="pengguna.php?edit=<?= (int) $row['id_user'] ?>">Edit</a><?php if ((int) $row['id_user'] != (int) $_SESSION['id_user']): ?><form method="post" onsubmit="return confirm('Hapus akun ini?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(role_csrf_token(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_user" value="<?= (int) $row['id_user'] ?>"><button class="btn-danger" type="submit">Hapus</button></form><?php endif; ?></div></td></tr><?php endwhile; endif; ?></tbody></table></div>
</section></div></main></body></html>
