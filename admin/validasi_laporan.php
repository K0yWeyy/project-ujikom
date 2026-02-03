<?php
require_once '../config.php';
checkRole('admin');

$success = '';
$error = '';

// Handle approve/reject
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $report_id = intval($_POST['report_id']);
    $action = $_POST['action'];
    
    if ($action == 'approve') {
        $technician_id = intval($_POST['technician_id']);
        
        // Update laporan
        $stmt = mysqli_prepare($conn, "UPDATE laporan SET status = 'open', assigned_to = ? WHERE report_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $technician_id, $report_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Add tracking (trigger manual via PHP)
            addTracking($conn, $report_id, $technician_id, 'open', 'open', 'Laporan di-approve dan ditugaskan ke teknisi');
            $success = 'Laporan berhasil di-approve dan ditugaskan!';
        } else {
            $error = 'Gagal approve laporan.';
        }
        mysqli_stmt_close($stmt);
        
    } elseif ($action == 'reject') {
        $stmt = mysqli_prepare($conn, "UPDATE laporan SET status = 'reject' WHERE report_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $report_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Add tracking
            addTracking($conn, $report_id, NULL, 'open', 'reject', 'Laporan ditolak oleh admin');
            $success = 'Laporan berhasil ditolak.';
        } else {
            $error = 'Gagal reject laporan.';
        }
        mysqli_stmt_close($stmt);
    }
}

// Get list teknisi
$teknisi_query = mysqli_query($conn, "SELECT user_id, nama_lengkap FROM users WHERE role = 'teknisi'");

// Get laporan yang perlu validasi (status open dan belum assigned)
$query = "SELECT l.*, u.nama_lengkap as pelapor_nama 
          FROM laporan l 
          JOIN users u ON l.user_id = u.user_id 
          WHERE l.status = 'open' AND l.assigned_to IS NULL
          ORDER BY l.tanggal_lapor DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Validasi Laporan</title>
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
        max-width: 1200px;
        margin: 30px auto;
        padding: 0 20px;
    }

    .success {
        background-color: #d4edda;
        color: #155724;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    .error {
        background-color: #f8d7da;
        color: #721c24;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 20px;
    }

    .laporan-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        margin-bottom: 20px;
    }

    .laporan-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 15px;
    }

    .laporan-title {
        font-size: 18px;
        font-weight: bold;
        color: #333;
    }

    .laporan-id {
        color: #666;
        font-size: 14px;
    }

    .laporan-info {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
        margin-bottom: 15px;
    }

    .info-item {
        display: flex;
        flex-direction: column;
    }

    .info-label {
        font-size: 13px;
        color: #666;
        margin-bottom: 3px;
    }

    .info-value {
        color: #333;
        font-weight: 500;
    }

    .laporan-desc {
        background-color: #f9f9f9;
        padding: 15px;
        border-radius: 5px;
        margin-bottom: 15px;
    }

    .foto-preview {
        max-width: 200px;
        border-radius: 5px;
        margin: 10px 0;
    }

    .action-form {
        display: flex;
        gap: 10px;
        align-items: center;
        flex-wrap: wrap;
    }

    select {
        padding: 8px 15px;
        border: 2px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
    }

    .btn-approve {
        background-color: #FFFDD0;
        color: #333;
        padding: 8px 20px;
        border: none;
        border-radius: 5px;
        font-weight: bold;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    .btn-approve:hover {
        background-color: #f5e6a0;
    }

    .btn-reject {
        background-color: #ff6b6b;
        color: white;
        padding: 8px 20px;
        border: none;
        border-radius: 5px;
        font-weight: bold;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    .btn-reject:hover {
        background-color: #ff5252;
    }

    .no-data {
        text-align: center;
        padding: 40px;
        color: #666;
        background: white;
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        .laporan-info {
            grid-template-columns: 1fr;
        }

        .action-form {
            flex-direction: column;
            align-items: stretch;
        }

        select,
        .btn-approve,
        .btn-reject {
            width: 100%;
        }
    }
    </style>
</head>

<body>
    <div class="navbar">
        <h1>Validasi Laporan</h1>
        <a href="../dashboard.php" class="back-btn">Kembali</a>
    </div>

    <div class="container">
        <?php if ($success): ?>
        <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while ($laporan = mysqli_fetch_assoc($result)): ?>
        <div class="laporan-card">
            <div class="laporan-header">
                <div>
                    <div class="laporan-title"><?php echo $laporan['judul']; ?></div>
                    <div class="laporan-id">ID: #<?php echo $laporan['report_id']; ?></div>
                </div>
            </div>

            <div class="laporan-info">
                <div class="info-item">
                    <span class="info-label">Pelapor</span>
                    <span class="info-value"><?php echo $laporan['pelapor_nama']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Lokasi</span>
                    <span class="info-value"><?php echo $laporan['lokasi']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Tanggal Lapor</span>
                    <span
                        class="info-value"><?php echo date('d/m/Y H:i', strtotime($laporan['tanggal_lapor'])); ?></span>
                </div>
            </div>

            <div class="laporan-desc">
                <strong>Deskripsi:</strong><br>
                <?php echo nl2br($laporan['deskripsi']); ?>
            </div>

            <?php if ($laporan['foto']): ?>
            <div>
                <img src="../<?php echo UPLOAD_DIR . $laporan['foto']; ?>" class="foto-preview" alt="Foto">
            </div>
            <?php endif; ?>

            <form method="POST" class="action-form">
                <input type="hidden" name="report_id" value="<?php echo $laporan['report_id']; ?>">

                <select name="technician_id" required>
                    <option value="">-- Pilih Teknisi --</option>
                    <?php 
                        mysqli_data_seek($teknisi_query, 0);
                        while ($teknisi = mysqli_fetch_assoc($teknisi_query)): 
                        ?>
                    <option value="<?php echo $teknisi['user_id']; ?>">
                        <?php echo $teknisi['nama_lengkap']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>

                <button type="submit" name="action" value="approve" class="btn-approve">
                    ✓ Approve & Tugaskan
                </button>

                <button type="submit" name="action" value="reject" class="btn-reject"
                    onclick="return confirm('Yakin ingin reject laporan ini?')">
                    ✗ Reject
                </button>
            </form>
        </div>
        <?php endwhile; ?>
        <?php else: ?>
        <div class="no-data">
            <p>Tidak ada laporan yang perlu divalidasi.</p>
        </div>
        <?php endif; ?>
    </div>
</body>

</html>