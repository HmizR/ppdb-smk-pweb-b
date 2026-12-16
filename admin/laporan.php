<?php
include_once __DIR__ . '/../includes/roles.php';
require_role(['admin', 'panitia']);
include_once __DIR__ . '/../config/database.php';

$tahun = trim($_GET['tahun_ajaran'] ?? '2026/2027');
$jurusanId = (int) ($_GET['id_jurusan'] ?? 0);
$status = $_GET['status'] ?? '';
$statusList = ['menunggu', 'diverifikasi', 'diterima', 'ditolak'];
$tahun = mysqli_real_escape_string($db, $tahun);
$where = 'p.tahun_ajaran = ?';
$types = 's';
$params = [$tahun];
if ($jurusanId > 0) { $where .= ' AND p.id_jurusan = ?'; $types .= 'i'; $params[] = $jurusanId; }
if (in_array($status, $statusList, true)) { $where .= ' AND p.status = ?'; $types .= 's'; $params[] = $status; }

$sql = "SELECT p.id_pendaftaran, p.tahun_ajaran, p.tanggal_daftar, p.status,
               s.nama_lengkap, s.asal_sekolah, j.kode_jurusan, j.nama_jurusan
        FROM pendaftaran p
        JOIN siswa s ON s.id_siswa = p.id_siswa
        JOIN jurusan j ON j.id_jurusan = p.id_jurusan
        WHERE $where ORDER BY p.tanggal_daftar DESC";
$stmt = mysqli_prepare($db, $sql);
$bindParams = [$types];
foreach ($params as $key => $value) $bindParams[] = &$params[$key];
call_user_func_array('mysqli_stmt_bind_param', array_merge([$stmt], $bindParams));
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rows = [];
while ($row = mysqli_fetch_assoc($result)) $rows[] = $row;

$majorQuery = mysqli_query($db, 'SELECT id_jurusan, kode_jurusan, nama_jurusan FROM jurusan ORDER BY nama_jurusan');
$majors = [];
if ($majorQuery) while ($major = mysqli_fetch_assoc($majorQuery)) $majors[] = $major;

if (isset($_GET['download'])) {
    $fpdfFile = __DIR__ . '/../includes/fpdf/fpdf.php';
    if (!file_exists($fpdfFile)) {
        http_response_code(500);
        exit('Library FPDF belum ditemukan. Letakkan fpdf.php di folder includes/fpdf/.');
    }
    require_once $fpdfFile;

    class LaporanPDF extends FPDF
    {
        function Header()
        {
            $this->SetFont('Arial', 'B', 16);
            $this->Cell(0, 9, 'SMK NUSANTARA', 0, 1, 'C');
            $this->SetFont('Arial', 'B', 12);
            $this->Cell(0, 8, 'LAPORAN DATA PENDAFTAR PPDB', 0, 1, 'C');
            $this->Ln(3);
        }
        function Footer()
        {
            $this->SetY(-12);
            $this->SetFont('Arial', 'I', 8);
            $this->Cell(0, 8, 'Halaman ' . $this->PageNo(), 0, 0, 'C');
        }
    }

    function pdfText($text)
    {
        return iconv('UTF-8', 'windows-1252//TRANSLIT', (string) $text) ?: '';
    }

    function pdfCellText($text, $limit)
    {
        return substr(pdfText($text), 0, $limit);
    }

    $pdf = new LaporanPDF('L', 'mm', 'A4');
    $pdf->SetMargins(14, 10, 14);
    $pdf->SetAutoPageBreak(true, 17);
    $pdf->AddPage();
    $majorLabel = 'Semua jurusan';
    foreach ($majors as $major) if ((int)$major['id_jurusan'] === $jurusanId) $majorLabel = $major['kode_jurusan'] . ' - ' . $major['nama_jurusan'];
    $statusLabel = $status == '' ? 'Semua status' : ucfirst($status);
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(0, 7, pdfText('Jurusan: ' . $majorLabel . '    |    Status: ' . $statusLabel . '    |    Tahun ajaran: ' . $tahun), 0, 1);

    $headers = ['No', 'No. Pendaftaran', 'Nama Lengkap', 'Sekolah Asal', 'Jurusan', 'Status', 'Tgl Daftar'];
    $widths = [9, 32, 47, 52, 39, 42, 48];
    $pdf->SetFillColor(35, 91, 166);
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 9);
    foreach ($headers as $i => $header) $pdf->Cell($widths[$i], 9, pdfText($header), 1, 0, 'C', true);
    $pdf->Ln();
    $pdf->SetTextColor(20, 35, 55);
    $pdf->SetFont('Arial', '', 8);
    foreach ($rows as $index => $row) {
        if ($pdf->GetY() > 180) {
            $pdf->AddPage();
            $pdf->SetFillColor(35, 91, 166);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetFont('Arial', 'B', 9);
            foreach ($headers as $i => $header) $pdf->Cell($widths[$i], 9, pdfText($header), 1, 0, 'C', true);
            $pdf->Ln();
            $pdf->SetTextColor(20, 35, 55);
            $pdf->SetFont('Arial', '', 8);
        }
        $number = 'PPDB-' . str_replace('/', '-', $row['tahun_ajaran']) . '-' . str_pad((string)$row['id_pendaftaran'], 5, '0', STR_PAD_LEFT);
        $values = [(string)($index + 1), $number, $row['nama_lengkap'], $row['asal_sekolah'] ?? '-', $row['kode_jurusan'], ucfirst($row['status']), date('d-m-Y', strtotime($row['tanggal_daftar']))];
        foreach ($values as $i => $value) $pdf->Cell($widths[$i], 8, pdfCellText($value, $i == 2 || $i == 3 ? 28 : 25), 1, 0, $i == 0 || $i == 4 ? 'C' : 'L');
        $pdf->Ln();
    }
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(0, 7, pdfText('Total pendaftar: ' . count($rows) . ' orang'), 0, 1);
    $recap = [];
    foreach ($rows as $row) $recap[$row['kode_jurusan']] = ($recap[$row['kode_jurusan']] ?? 0) + 1;
    $pdf->SetFont('Arial', '', 9);
    $pdf->Cell(0, 7, pdfText('Rekap per jurusan: ' . ($recap ? implode(', ', array_map(fn($key, $value) => "$key = $value", array_keys($recap), $recap)) : '-')), 0, 1);
    $pdf->Ln(8);
    $pdf->Cell(0, 7, pdfText('Dicetak pada: ' . date('d-m-Y')), 0, 1, 'R');
    $pdf->Cell(0, 7, 'Panitia PPDB', 0, 1, 'R');
    $pdf->Output('D', 'laporan-pendaftar-ppdb.pdf');
    exit;
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Laporan Pendaftar PPDB</title><link rel="stylesheet" href="../siswa/auth.css"></head><body>
<header class="auth-header"><a class="brand" href="dashboard.php"><span class="brand-logo">⌂</span><span>SMK<br><b>Nusantara</b></span></a><a class="back-link" href="../auth/logout.php">Keluar</a></header>
<main class="student-shell"><div class="student-top"><div><h1>Laporan Data Pendaftar PPDB</h1><p>Filter data lalu unduh laporan PDF.</p></div></div><div class="student-layout"><?php $activePage = 'reports'; include __DIR__ . '/../includes/admin_sidebar.php'; ?><section class="student-main-card">
<form method="get" class="form-grid"><div class="form-field"><label>Tahun Ajaran</label><input name="tahun_ajaran" value="<?= htmlspecialchars($tahun, ENT_QUOTES, 'UTF-8') ?>"></div><div class="form-field"><label>Jurusan</label><select name="id_jurusan"><option value="0">Semua jurusan</option><?php foreach ($majors as $major): ?><option value="<?= (int)$major['id_jurusan'] ?>" <?= $jurusanId == (int)$major['id_jurusan'] ? 'selected' : '' ?>><?= htmlspecialchars($major['kode_jurusan'] . ' - ' . $major['nama_jurusan'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div><div class="form-field"><label>Status</label><select name="status"><option value="">Semua status</option><?php foreach ($statusList as $item): ?><option value="<?= $item ?>" <?= $status == $item ? 'selected' : '' ?>><?= ucfirst($item) ?></option><?php endforeach; ?></select></div><div class="form-actions"><button class="btn-secondary">Terapkan Filter</button><button class="btn-primary" name="download" value="1">Unduh PDF</button></div></form>
<h2>Pratinjau Data (<?= count($rows) ?> pendaftar)</h2><div style="overflow-x:auto"><table class="data-table"><thead><tr><th>No</th><th>No. Pendaftaran</th><th>Nama</th><th>Sekolah Asal</th><th>Jurusan</th><th>Status</th><th>Tgl Daftar</th></tr></thead><tbody><?php foreach ($rows as $i => $row): ?><tr><td><?= $i + 1 ?></td><td>PPDB-<?= str_replace('/', '-', htmlspecialchars($row['tahun_ajaran'], ENT_QUOTES, 'UTF-8')) ?>-<?= str_pad((string)$row['id_pendaftaran'], 5, '0', STR_PAD_LEFT) ?></td><td><?= htmlspecialchars($row['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($row['asal_sekolah'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($row['kode_jurusan'], ENT_QUOTES, 'UTF-8') ?></td><td><?= ucfirst($row['status']) ?></td><td><?= date('d-m-Y', strtotime($row['tanggal_daftar'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
</section></div></main></body></html>
