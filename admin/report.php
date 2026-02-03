<?php
require_once '../config.php';
checkRole('admin');

// Get filter parameters
$filter_tanggal_dari = isset($_GET['tanggal_dari']) ? $_GET['tanggal_dari'] : '';
$filter_tanggal_sampai = isset($_GET['tanggal_sampai']) ? $_GET['tanggal_sampai'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';
$filter_teknisi = isset($_GET['teknisi']) ? $_GET['teknisi'] : '';
$filter_lokasi = isset($_GET['lokasi']) ? $_GET['lokasi'] : '';

// Build query with filters
$query = "SELECT l.*, u.nama_lengkap as teknisi_nama, p.nama_lengkap as pelapor_nama 
          FROM laporan l 
          LEFT JOIN users u ON l.assigned_to = u.user_id 
          LEFT JOIN users p ON l.user_id = p.user_id 
          WHERE 1=1";

$params = array();
$types = "";

if ($filter_tanggal_dari) {
    $query .= " AND DATE(l.tanggal_lapor) >= ?";
    $params[] = $filter_tanggal_dari;
    $types .= "s";
}

if ($filter_tanggal_sampai) {
    $query .= " AND DATE(l.tanggal_lapor) <= ?";
    $params[] = $filter_tanggal_sampai;
    $types .= "s";
}

if ($filter_status) {
    $query .= " AND l.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if ($filter_teknisi) {
    $query .= " AND l.assigned_to = ?";
    $params[] = $filter_teknisi;
    $types .= "i";
}

if ($filter_lokasi) {
    $query .= " AND l.lokasi LIKE ?";
    $params[] = "%$filter_lokasi%";
    $types .= "s";
}

$query .= " ORDER BY l.tanggal_lapor DESC";

$stmt = mysqli_prepare($conn, $query);

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Get list teknisi untuk filter
$teknisi_query = mysqli_query($conn, "SELECT user_id, nama_lengkap FROM users WHERE role = 'teknisi'");

// Agregasi data
$total_laporan = mysqli_num_rows($result);
$stats_query = "SELECT status, COUNT(*) as jumlah FROM laporan GROUP BY status";
$stats_result = mysqli_query($conn, $stats_query);
$stats = array();
while ($row = mysqli_fetch_assoc($stats_result)) {
    $stats[$row['status']] = $row['jumlah'];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report & Filter</title>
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
        max-width: 1400px;
        margin: 30px auto;
        padding: 0 20px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        text-align: center;
    }

    .stat-value {
        font-size: 32px;
        font-weight: bold;
        color: #333;
        margin-bottom: 5px;
    }

    .stat-label {
        color: #666;
        font-size: 14px;
    }

    .filter-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        margin-bottom: 20px;
    }

    .filter-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 15px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
    }

    label {
        margin-bottom: 5px;
        font-weight: bold;
        color: #333;
        font-size: 14px;
    }

    input,
    select {
        padding: 8px 12px;
        border: 2px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
    }

    .filter-actions {
        display: flex;
        gap: 10px;
    }

    .btn-filter {
        background-color: #FFFDD0;
        color: #333;
        padding: 10px 25px;
        border: none;
        border-radius: 5px;
        font-weight: bold;
        cursor: pointer;
    }

    .btn-reset {
        background-color: #6c757d;
        color: white;
        padding: 10px 25px;
        border: none;
        border-radius: 5px;
        font-weight: bold;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
    }

    .table-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        background-color: #FFFDD0;
        padding: 12px;
        text-align: left;
        font-weight: bold;
        border-bottom: 2px solid #ddd;
        white-space: nowrap;
    }

    td {
        padding: 12px;
        border-bottom: 1px solid #ddd;
    }

    tr:hover {
        background-color: #f9f9f9;
    }

    .status-badge {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 12px;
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

    .no-data {
        text-align: center;
        padding: 40px;
        color: #666;
    }

    @media (max-width: 768px) {
        .filter-grid {
            grid-template-columns: 1fr;
        }

        table {
            font-size: 12px;
        }

        th,
        td {
            padding: 8px;
        }
    }

    .btn-print {
        background-color: #198754;
        color: white;
        padding: 10px 25px;
        border: none;
        border-radius: 5px;
        font-weight: bold;
        cursor: pointer;
    }

    /* MODE PRINT */
    @media print {
        body {
            background: white;
        }

        .navbar,
        .filter-card,
        .filter-actions,
        .btn-print {
            display: none !important;
        }

        .container {
            margin: 0;
            padding: 0;
            max-width: 100%;
        }

        table {
            font-size: 12px;
        }

        th {
            background-color: #eee !important;
            color: black !important;
        }
    }
    </style>
</head>

<body>
    <div class="navbar">
        <h1>Report & Filter Laporan</h1>
        <a href="../dashboard.php" class="back-btn">Kembali</a>
    </div>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $total_laporan; ?></div>
                <div class="stat-label">Total Laporan</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo isset($stats['open']) ? $stats['open'] : 0; ?></div>
                <div class="stat-label">Open</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo isset($stats['process']) ? $stats['process'] : 0; ?></div>
                <div class="stat-label">Process</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo isset($stats['done']) ? $stats['done'] : 0; ?></div>
                <div class="stat-label">Done</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo isset($stats['reject']) ? $stats['reject'] : 0; ?></div>
                <div class="stat-label">Reject</div>
            </div>
        </div>

        <div class="filter-card">
            <h3 style="margin-bottom: 20px;">Filter Laporan</h3>
            <form method="GET">
                <div class="filter-grid">
                    <div class="form-group">
                        <label>Tanggal Dari</label>
                        <input type="date" name="tanggal_dari" value="<?php echo $filter_tanggal_dari; ?>">
                    </div>
                    <div class="form-group">
                        <label>Tanggal Sampai</label>
                        <input type="date" name="tanggal_sampai" value="<?php echo $filter_tanggal_sampai; ?>">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="">Semua Status</option>
                            <option value="open" <?php echo $filter_status == 'open' ? 'selected' : ''; ?>>Open</option>
                            <option value="process" <?php echo $filter_status == 'process' ? 'selected' : ''; ?>>Process
                            </option>
                            <option value="done" <?php echo $filter_status == 'done' ? 'selected' : ''; ?>>Done</option>
                            <option value="reject" <?php echo $filter_status == 'reject' ? 'selected' : ''; ?>>Reject
                            </option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Teknisi</label>
                        <select name="teknisi">
                            <option value="">Semua Teknisi</option>
                            <?php 
                            mysqli_data_seek($teknisi_query, 0);
                            while ($teknisi = mysqli_fetch_assoc($teknisi_query)): 
                            ?>
                            <option value="<?php echo $teknisi['user_id']; ?>"
                                <?php echo $filter_teknisi == $teknisi['user_id'] ? 'selected' : ''; ?>>
                                <?php echo $teknisi['nama_lengkap']; ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Lokasi</label>
                        <input type="text" name="lokasi" value="<?php echo $filter_lokasi; ?>"
                            placeholder="Cari lokasi...">
                    </div>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn-filter">Terapkan Filter</button>
                    <a href="report.php" class="btn-reset">Reset Filter</a>
                    <button type="button" onclick="window.print()" class="btn-print">
                        🖨️ Print
                    </button>
                </div>
                <button type="submit" class="btn-filter">Terapkan Filter</button>
                <a href="report.php" class="btn-reset">Reset Filter</a>
        </div>
        </form>
    </div>

    <div class="table-card">
        <?php if ($total_laporan > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Judul</th>
                    <th>Pelapor</th>
                    <th>Lokasi</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Teknisi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                        mysqli_data_seek($result, 0);
                        while ($row = mysqli_fetch_assoc($result)): 
                        ?>
                <tr>
                    <td>#<?php echo $row['report_id']; ?></td>
                    <td><?php echo $row['judul']; ?></td>
                    <td><?php echo $row['pelapor_nama']; ?></td>
                    <td><?php echo $row['lokasi']; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($row['tanggal_lapor'])); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $row['status']; ?>">
                            <?php echo strtoupper($row['status']); ?>
                        </span>
                    </td>
                    <td><?php echo $row['teknisi_nama'] ?: '-'; ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="no-data">Tidak ada data laporan.</div>
        <?php endif; ?>
    </div>
    </div>
</body>

</html>
<?php mysqli_stmt_close($stmt); ?>