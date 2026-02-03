<?php
require_once '../config.php';
checkRole('siswa');

$user_id = $_SESSION['user_id'];
$query = "SELECT l.*, u.nama_lengkap as teknisi_nama 
          FROM laporan l 
          LEFT JOIN users u ON l.assigned_to = u.user_id 
          WHERE l.user_id = ? 
          ORDER BY l.tanggal_lapor DESC";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Laporan</title>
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

    .card {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }

    th {
        background-color: #FFFDD0;
        padding: 12px;
        text-align: left;
        font-weight: bold;
        border-bottom: 2px solid #ddd;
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

    .detail-btn {
        background-color: #FFFDD0;
        color: #333;
        padding: 5px 15px;
        text-decoration: none;
        border-radius: 5px;
        font-size: 13px;
    }

    @media (max-width: 768px) {
        table {
            font-size: 12px;
        }

        th,
        td {
            padding: 8px;
        }
    }
    </style>
</head>

<body>
    <div class="navbar">
        <h1>Riwayat Laporan Saya</h1>
        <a href="../dashboard.php" class="back-btn">Kembali</a>
    </div>

    <div class="container">
        <div class="card">
            <?php if (mysqli_num_rows($result) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Lokasi</th>
                        <th>Tanggal Lapor</th>
                        <th>Status</th>
                        <th>Teknisi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                        $no = 1;
                        while ($row = mysqli_fetch_assoc($result)): 
                        ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['judul']; ?></td>
                        <td><?php echo $row['lokasi']; ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($row['tanggal_lapor'])); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $row['status']; ?>">
                                <?php echo strtoupper($row['status']); ?>
                            </span>
                        </td>
                        <td><?php echo $row['teknisi_nama'] ?: '-'; ?></td>
                        <td>
                            <a href="detail_laporan.php?id=<?php echo $row['report_id']; ?>"
                                class="detail-btn">Detail</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data">
                <p>Belum ada laporan.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>
<?php mysqli_stmt_close($stmt); ?>