<?php
require_once '../config.php';
checkRole('teknisi');

$success = '';
$error = '';
$technician_id = $_SESSION['user_id'];

// Handle update status
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $report_id = intval($_POST['report_id']);
    $new_status = $_POST['new_status'];
    $catatan = clean_input($_POST['catatan']);
    
    // Get current status
    $stmt_current = mysqli_prepare($conn, "SELECT status FROM laporan WHERE report_id = ?");
    mysqli_stmt_bind_param($stmt_current, "i", $report_id);
    mysqli_stmt_execute($stmt_current);
    $result_current = mysqli_stmt_get_result($stmt_current);
    $current = mysqli_fetch_assoc($result_current);
    $current_status = $current['status'];
    mysqli_stmt_close($stmt_current);
    
    // Validasi state machine
    $valid_transitions = array(
        'open' => array('process'),
        'process' => array('done', 'process'),
        'done' => array(),
        'reject' => array()
    );
    
    if (in_array($new_status, $valid_transitions[$current_status])) {
        // Update status
        $stmt = mysqli_prepare($conn, "UPDATE laporan SET status = ? WHERE report_id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_status, $report_id);
        
        if (mysqli_stmt_execute($stmt)) {
            // Add tracking (trigger manual via PHP)
            addTracking($conn, $report_id, $technician_id, $current_status, $new_status, $catatan);
            $success = 'Status berhasil diupdate!';
        } else {
            $error = 'Gagal update status.';
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = 'Perubahan status tidak valid!';
    }
}

// Get tugas yang sudah di-assign dan belum done
$query = "SELECT l.*, u.nama_lengkap as pelapor_nama 
          FROM laporan l 
          JOIN users u ON l.user_id = u.user_id 
          WHERE l.assigned_to = ? AND l.status IN ('open', 'process')
          ORDER BY l.tanggal_lapor DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $technician_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tugas Saya</title>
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

    .task-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        margin-bottom: 20px;
    }

    .task-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f0f0f0;
    }

    .task-title {
        font-size: 18px;
        font-weight: bold;
        color: #333;
    }

    .task-id {
        color: #666;
        font-size: 14px;
    }

    .status-badge {
        padding: 5px 15px;
        border-radius: 5px;
        font-size: 13px;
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

    .task-info {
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

    .task-desc {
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

    .update-form {
        background-color: #f9f9f9;
        padding: 20px;
        border-radius: 5px;
        margin-top: 20px;
    }

    .form-group {
        margin-bottom: 15px;
    }

    label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
        color: #333;
    }

    select,
    textarea {
        width: 100%;
        padding: 10px;
        border: 2px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
    }

    textarea {
        min-height: 80px;
        resize: vertical;
    }

    .btn-update {
        background-color: #FFFDD0;
        color: #333;
        padding: 10px 25px;
        border: none;
        border-radius: 5px;
        font-weight: bold;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    .btn-update:hover {
        background-color: #f5e6a0;
    }

    .no-data {
        text-align: center;
        padding: 40px;
        color: #666;
        background: white;
        border-radius: 10px;
    }

    @media (max-width: 768px) {
        .task-info {
            grid-template-columns: 1fr;
        }
    }
    </style>
</head>

<body>
    <div class="navbar">
        <h1>Tugas Perbaikan Saya</h1>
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
        <?php while ($task = mysqli_fetch_assoc($result)): ?>
        <div class="task-card">
            <div class="task-header">
                <div>
                    <div class="task-title"><?php echo $task['judul']; ?></div>
                    <div class="task-id">ID: #<?php echo $task['report_id']; ?></div>
                </div>
                <span class="status-badge status-<?php echo $task['status']; ?>">
                    <?php echo strtoupper($task['status']); ?>
                </span>
            </div>

            <div class="task-info">
                <div class="info-item">
                    <span class="info-label">Pelapor</span>
                    <span class="info-value"><?php echo $task['pelapor_nama']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Lokasi</span>
                    <span class="info-value"><?php echo $task['lokasi']; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Tanggal Lapor</span>
                    <span class="info-value"><?php echo date('d/m/Y H:i', strtotime($task['tanggal_lapor'])); ?></span>
                </div>
            </div>

            <div class="task-desc">
                <strong>Deskripsi:</strong><br>
                <?php echo nl2br($task['deskripsi']); ?>
            </div>

            <?php if ($task['foto']): ?>
            <div>
                <img src="../<?php echo UPLOAD_DIR . $task['foto']; ?>" class="foto-preview" alt="Foto">
            </div>
            <?php endif; ?>

            <div class="update-form">
                <h4 style="margin-bottom: 15px;">Update Status Perbaikan</h4>
                <form method="POST">
                    <input type="hidden" name="report_id" value="<?php echo $task['report_id']; ?>">

                    <div class="form-group">
                        <label>Status Baru</label>
                        <select name="new_status" required>
                            <option value="">-- Pilih Status --</option>
                            <?php if ($task['status'] == 'open'): ?>
                            <option value="process">Process (Mulai Perbaikan)</option>
                            <?php elseif ($task['status'] == 'process'): ?>
                            <option value="process">Process (Update Progress)</option>
                            <option value="done">Done (Perbaikan Selesai)</option>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Catatan Perbaikan</label>
                        <textarea name="catatan" placeholder="Tuliskan detail pekerjaan atau progress..."
                            required></textarea>
                    </div>

                    <button type="submit" class="btn-update">Update Status</button>
                </form>
            </div>
        </div>
        <?php endwhile; ?>
        <?php else: ?>
        <div class="no-data">
            <p>Tidak ada tugas perbaikan saat ini.</p>
        </div>
        <?php endif; ?>
    </div>
</body>

</html>
<?php mysqli_stmt_close($stmt); ?>