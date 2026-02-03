<?php
require_once '../config.php';
checkRole('siswa');

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

// Get laporan detail
$query = "SELECT l.*, u.nama_lengkap as teknisi_nama, p.nama_lengkap as pelapor_nama 
          FROM laporan l 
          LEFT JOIN users u ON l.assigned_to = u.user_id 
          LEFT JOIN users p ON l.user_id = p.user_id
          WHERE l.report_id = ? AND l.user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $report_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$laporan = mysqli_fetch_assoc($result);

if (!$laporan) {
    header('Location: riwayat_laporan.php');
    exit();
}

// Get tracking progress
$query_tracking = "SELECT t.*, u.nama_lengkap as teknisi_nama 
                   FROM tracking_progress t 
                   LEFT JOIN users u ON t.technician_id = u.user_id 
                   WHERE t.report_id = ? 
                   ORDER BY t.timestamp ASC";
$stmt_tracking = mysqli_prepare($conn, $query_tracking);
mysqli_stmt_bind_param($stmt_tracking, "i", $report_id);
mysqli_stmt_execute($stmt_tracking);
$tracking_result = mysqli_stmt_get_result($stmt_tracking);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan</title>
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: Arial, sans-serif;
        background-color: #f5f5f5;
    }

    .navbar {
        background-color: #FFFDD0;
        padding: 15px 30px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .navbar h1 {
        font-size: 24px;
        color: #333;
    }

    .navbar .back-btn {
        background-color: #333;
        color: white;
        padding: 8px 20px;
        text-decoration: none;
        border-radius: 5px;
    }

    .container {
        max-width: 900px;
        margin: 30px auto;
        padding: 0 20px;
    }

    .card {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        margin-bottom: 20px;
    }

    .detail-row {
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }

    .detail-row:last-child {
        border-bottom: none;
    }

    .detail-label {
        font-weight: bold;
        color: #666;
        margin-bottom: 5px;
    }

    .detail-value {
        color: #333;
        font-size: 15px;
    }

    .status-badge {
        display: inline-block;
        padding: 8px 15px;
        border-radius: 5px;
        font-size: 14px;
        font-weight: bold;
    }

    .status-open {
        background-color: #fff3cd;
        color: #856404;
    }

    .status-process {
        background-color: #cfe2ff;
        color: #084298;
    }

    .status-done {
        background-color: #d1e7dd;
        color: #0f5132;
    }

    .status-reject {
        background-color: #f8d7da;
        color: #842029;
    }

    .foto-container img {
        max-width: 100%;
        border-radius: 5px;
        margin-top: 10px;
    }

    h3 {
        margin-bottom: 20px;
        color: #333;
    }

    .tracking-item {
        background-color: #f9f9f9;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 10px;
        border-left: 4px solid #FFFDD0;
    }

    .tracking-time {
        font-size: 13px;
        color: #666;
    }

    .tracking-change {
        font-weight: bold;
        margin: 5px 0;
    }

    .no-tracking {
        text-align: center;
        color: #666;
        padding: 20px;
    }
    </style>
</head>

<body>
    <div class="navbar">
        <h1>Detail Laporan</h1>
        <a href="riwayat_laporan.php" class="back-btn">Kembali</a>
    </div>

    <div class="container">
        <div class="card">
            <h3>Informasi Laporan</h3>

            <div class="detail-row">
                <div class="detail-label">ID Laporan</div>
                <div class="detail-value">#<?php echo $laporan['report_id']; ?></div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Judul</div>
                <div class="detail-value"><?php echo $laporan['judul']; ?></div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Deskripsi</div>
                <div class="detail-value"><?php echo nl2br($laporan['deskripsi']); ?></div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Lokasi</div>
                <div class="detail-value"><?php echo $laporan['lokasi']; ?></div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Tanggal Lapor</div>
                <div class="detail-value"><?php echo date('d F Y, H:i', strtotime($laporan['tanggal_lapor'])); ?></div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Status</div>
                <div class="detail-value">
                    <span class="status-badge status-<?php echo $laporan['status']; ?>">
                        <?php echo strtoupper($laporan['status']); ?>
                    </span>
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Ditugaskan Kepada</div>
                <div class="detail-value"><?php echo $laporan['teknisi_nama'] ?: 'Belum ditugaskan'; ?></div>
            </div>

            <?php if ($laporan['foto']): ?>
            <div class="detail-row">
                <div class="detail-label">Foto</div>
                <div class="foto-container">
                    <img src="../<?php echo UPLOAD_DIR . $laporan['foto']; ?>" alt="Foto Kerusakan">
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <h3>Riwayat Progress</h3>

            <?php if (mysqli_num_rows($tracking_result) > 0): ?>
            <?php while ($tracking = mysqli_fetch_assoc($tracking_result)): ?>
            <div class="tracking-item">
                <div class="tracking-time">
                    <?php echo date('d F Y, H:i', strtotime($tracking['timestamp'])); ?>
                </div>
                <div class="tracking-change">
                    Status: <?php echo strtoupper($tracking['status_awal']); ?> →
                    <?php echo strtoupper($tracking['status_akhir']); ?>
                </div>
                <?php if ($tracking['teknisi_nama']): ?>
                <div>Oleh: <?php echo $tracking['teknisi_nama']; ?></div>
                <?php endif; ?>
                <?php if ($tracking['catatan']): ?>
                <div style="margin-top: 5px;">Catatan: <?php echo $tracking['catatan']; ?></div>
                <?php endif; ?>
            </div>
            <?php endwhile; ?>
            <?php else: ?>
            <div class="no-tracking">Belum ada riwayat progress</div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>
<?php 
mysqli_stmt_close($stmt); 
mysqli_stmt_close($stmt_tracking);
?>