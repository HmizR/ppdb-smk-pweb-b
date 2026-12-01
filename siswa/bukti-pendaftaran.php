<?php
include_once __DIR__ . '/../includes/student_layout.php';
require_student();

$siswa = get_student($db, $_SESSION['id_user']);
$registration = $siswa ? get_registration($db, (int) $siswa['id_siswa']) : false;
$email = '';
$userId = (int) $_SESSION['id_user'];
$userQuery = mysqli_query($db, "SELECT email FROM users WHERE id_user='$userId' LIMIT 1");
if ($userQuery && $user = mysqli_fetch_assoc($userQuery)) $email = $user['email'];

$photo = false;
$statusLabels = [
    'draft' => 'Draft / Belum dikirim',
    'menunggu' => 'Berhasil dikirim – Menunggu verifikasi',
    'diverifikasi' => 'Terverifikasi',
    'diterima' => 'Diterima',
    'ditolak' => 'Tidak diterima',
];
$gender = ['L' => 'Laki-laki', 'P' => 'Perempuan'];
$birthDate = !empty($siswa['tanggal_lahir']) ? date('d-m-Y', strtotime($siswa['tanggal_lahir'])) : '-';
$createdAt = $registration && !empty($registration['tanggal_daftar']) ? date('d-m-Y H:i', strtotime($registration['tanggal_daftar'])) : '-';
$submittedAt = $registration && !empty($registration['tanggal_kirim']) ? date('d-m-Y H:i', strtotime($registration['tanggal_kirim'])) : '-';
$fullAddress = !empty($siswa['alamat']) ? $siswa['alamat'] : '-';

if ($registration) {
    $idPendaftaran = (int) $registration['id_pendaftaran'];
    $photoQuery = mysqli_query($db, "SELECT id_berkas FROM berkas WHERE id_pendaftaran='$idPendaftaran' AND jenis_berkas='pas_foto' LIMIT 1");
    $photo = $photoQuery ? mysqli_fetch_assoc($photoQuery) : false;
}

student_header('Bukti Pendaftaran', 'bukti');
?>
<style>
.receipt-wrap{max-width:900px;margin:0 auto}.receipt-actions{display:flex;gap:10px;flex-wrap:wrap;margin:16px 0 22px}.receipt{background:#fff;border:1px solid #d8e3f1;border-radius:14px;overflow:hidden;box-shadow:0 8px 24px rgba(20,55,100,.08);color:#14243b}.receipt-head{background:linear-gradient(110deg,#103d78,#0876ce);color:#fff;padding:22px 26px;display:flex;justify-content:space-between;align-items:center;gap:16px}.receipt-brand{font-size:19px;font-weight:800;letter-spacing:.2px}.receipt-sub{font-size:12px;opacity:.9;margin-top:4px}.receipt-body{padding:24px 26px}.receipt-title{text-align:center;margin:0 0 6px;color:#153d70;font-size:22px;font-weight:800}.receipt-desc{text-align:center;color:#64748b;font-size:13px;margin:0 0 20px}.receipt-number{background:#eaf3ff;border:1px solid #c9def8;border-radius:10px;padding:13px 16px;text-align:center;margin-bottom:20px}.receipt-number small{display:block;color:#526780;font-size:11px}.receipt-number strong{display:block;color:#123e78;font-size:21px;letter-spacing:1px;margin-top:4px;overflow-wrap:anywhere}.receipt-grid{display:grid;grid-template-columns:150px 1fr;gap:22px;align-items:start}.receipt-photo{width:140px;height:180px;object-fit:cover;object-position:center;border:1px solid #cbd5e1;border-radius:8px;background:#f1f5f9;display:block}.photo-placeholder{width:140px;height:180px;border:1px dashed #94a3b8;border-radius:8px;display:flex;align-items:center;justify-content:center;text-align:center;color:#64748b;font-size:12px;padding:10px;background:#f8fafc}.receipt-table{width:100%;border-collapse:collapse;font-size:13px}.receipt-table td{padding:7px 8px;border-bottom:1px solid #e8eef5;vertical-align:top}.receipt-table td:first-child{width:155px;color:#64748b}.receipt-table td:nth-child(2){width:12px;color:#64748b}.receipt-section{margin-top:22px}.receipt-section h3{font-size:14px;color:#153d70;margin:0 0 9px;padding-bottom:7px;border-bottom:1px solid #dbe7f4}.status-box{display:flex;align-items:center;gap:12px;background:#effaf3;border:1px solid #c5ebd0;border-radius:9px;padding:12px 14px;margin-top:20px}.status-dot{width:34px;height:34px;display:flex;align-items:center;justify-content:center;border-radius:50%;background:#16a34a;color:#fff;font-weight:800;flex:none}.status-box strong{display:block;color:#166534;font-size:13px}.status-box small{display:block;color:#557361;margin-top:3px}.receipt-note{font-size:11px;color:#64748b;line-height:1.6;margin-top:18px}.receipt-foot{border-top:1px solid #e5edf6;padding:12px 26px;display:flex;justify-content:space-between;gap:12px;color:#64748b;font-size:10px}.btn-pdf{background:#fff!important;color:#16477f!important;border:1px solid #16477f!important}.btn-print{background:#145db5!important;color:#fff!important}.receipt-actions button{cursor:pointer}
@media(max-width:650px){.receipt-head{padding:17px;align-items:flex-start}.receipt-body{padding:17px}.receipt-grid{grid-template-columns:1fr}.receipt-photo,.photo-placeholder{width:120px;height:154px}.receipt-table td:first-child{width:115px}.receipt-number strong{font-size:17px}.receipt-foot{padding:12px 17px;flex-direction:column}}
@media print{@page{size:A4;margin:14mm}body{background:#fff!important;color:#111!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.auth-header,.student-top,.student-sidebar,.receipt-actions,.alert,.no-print{display:none!important}.student-shell{max-width:none!important;margin:0!important;padding:0!important}.student-layout{display:block!important;margin:0!important}.student-main-card{box-shadow:none!important;border:0!important;padding:0!important;margin:0!important}.receipt-wrap{max-width:none!important;margin:0!important}.receipt{box-shadow:none!important;border:1px solid #cbd5e1!important;border-radius:0!important;break-inside:avoid}.receipt-head{background:#16477f!important;color:#fff!important}.receipt-body{padding:18px!important}.receipt-table{font-size:11px!important}.receipt-photo,.photo-placeholder{width:115px;height:150px}a{color:inherit!important;text-decoration:none!important}}
</style>
<?php if (!$registration): ?>
<div class="alert alert-info">Data pendaftaran belum tersedia. Buat pendaftaran terlebih dahulu melalui dashboard.</div>
<?php else: $statusLabel = $statusLabels[$registration['status']] ?? ucfirst($registration['status']); ?>
<div class="receipt-wrap">
    <div class="receipt-actions no-print">
        <button type="button" class="btn-primary btn-print" onclick="window.print()">&#128424; Cetak Bukti</button>
        <button type="button" class="btn-secondary btn-pdf" onclick="window.print()">&#8681; Unduh PDF</button>
        <a class="btn-secondary" href="dashboard.php">Kembali ke Dashboard</a>
    </div>
    <article class="receipt" id="receipt">
        <header class="receipt-head"><div><div class="receipt-brand">SMK NUSANTARA</div><div class="receipt-sub">Penerimaan Peserta Didik Baru · Tahun Ajaran <?= student_escape($registration['tahun_ajaran']) ?></div></div><div style="text-align:right;font-size:12px;font-weight:700">PPDB ONLINE<br><span style="font-weight:400">BUKTI PENDAFTARAN</span></div></header>
        <div class="receipt-body">
            <h2 class="receipt-title">BUKTI PENDAFTARAN</h2>
            <p class="receipt-desc">Penerimaan Peserta Didik Baru (PPDB) SMK Nusantara</p>
            <div class="receipt-number"><small>NOMOR PENDAFTARAN</small><strong>PPDB-<?= str_replace('/', '-', student_escape($registration['tahun_ajaran'])) ?>-<?= str_pad((string) $registration['id_pendaftaran'], 5, '0', STR_PAD_LEFT) ?></strong></div>
            <div class="receipt-grid"><div><?php if ($photo): ?><img class="receipt-photo" src="lihat-foto.php?id=<?= (int) $photo['id_berkas'] ?>" alt="Foto calon peserta didik"><?php else: ?><div class="photo-placeholder">Foto pendaftar<br>belum diunggah</div><?php endif; ?></div>
            <div><table class="receipt-table">
                <tr><td>Nama lengkap</td><td>:</td><td><strong><?= student_escape($siswa['nama_lengkap'] ?? $_SESSION['user'] ?? '-') ?></strong></td></tr>
                <tr><td>NISN</td><td>:</td><td><?= student_escape($siswa['nisn'] ?? '-') ?></td></tr>
                <tr><td>Jenis kelamin</td><td>:</td><td><?= student_escape($gender[$siswa['jenis_kelamin'] ?? ''] ?? '-') ?></td></tr>
                <tr><td>Tempat, tanggal lahir</td><td>:</td><td><?= student_escape($siswa['tempat_lahir'] ?? '-') ?>, <?= student_escape($birthDate) ?></td></tr>
                <tr><td>Asal sekolah</td><td>:</td><td><?= student_escape($siswa['asal_sekolah'] ?? '-') ?></td></tr>
                <tr><td>Nomor HP</td><td>:</td><td><?= student_escape($siswa['no_hp'] ?? '-') ?></td></tr>
                <tr><td>Email</td><td>:</td><td><?= student_escape($email) ?></td></tr>
            </table></div></div>
            <section class="receipt-section"><h3>INFORMASI PENDAFTARAN</h3><table class="receipt-table">
                <tr><td>Tahun ajaran</td><td>:</td><td><?= student_escape($registration['tahun_ajaran']) ?></td></tr>
                <tr><td>Pilihan jurusan</td><td>:</td><td><strong><?= student_escape($registration['nama_jurusan'] ?? '-') ?><?= !empty($registration['kode_jurusan']) ? ' (' . student_escape($registration['kode_jurusan']) . ')' : '' ?></strong></td></tr>
                <tr><td>Tanggal pendaftaran</td><td>:</td><td><?= student_escape($createdAt) ?></td></tr>
                <tr><td>Tanggal pengiriman</td><td>:</td><td><?= student_escape($submittedAt) ?></td></tr>
                <tr><td>Alamat</td><td>:</td><td><?= student_escape($fullAddress) ?></td></tr>
            </table></section>
            <div class="status-box"><div class="status-dot">&#10003;</div><div><strong>STATUS: <?= student_escape(strtoupper($statusLabel)) ?></strong><small><?= $registration['status'] == 'draft' ? 'Lengkapi dan kirim formulir untuk memperoleh bukti final.' : 'Data pendaftaran telah tercatat dalam sistem PPDB Online SMK Nusantara.' ?></small></div></div>
            <p class="receipt-note"><strong>Catatan:</strong><br>1. Simpan bukti pendaftaran ini sebagai tanda registrasi.<br>2. Nomor pendaftaran digunakan untuk memantau proses seleksi.<br>3. Bukti ini bukan surat keputusan penerimaan siswa.</p>
        </div>
        <footer class="receipt-foot"><span>PPDB Online SMK Nusantara · <?= student_escape($registration['tahun_ajaran']) ?></span><span>Dicetak pada: <?= date('d-m-Y H:i') ?> WIB</span></footer>
    </article>
    <p class="muted no-print" style="font-size:12px;margin-top:12px">Untuk mengunduh PDF, klik <b>Unduh PDF</b>, lalu pilih tujuan printer <b>Save as PDF / Simpan sebagai PDF</b> pada dialog cetak browser.</p>
</div>
<?php endif; ?>
<?php student_footer(); ?>
