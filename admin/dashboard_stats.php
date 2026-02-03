<?php
require_once '../config.php';
checkRole('admin');

// Total laporan per bulan
$query_bulan = "SELECT DATE_FORMAT(tanggal_lapor, '%Y-%m') as bulan, COUNT(*) as jumlah 
                FROM laporan 
                GROUP BY bulan 
                ORDER BY bulan DESC 
                LIMIT 6";
$result_bulan = mysqli_query($conn, $query_bulan);

// Teknisi paling produktif (berdasarkan laporan done)
$query_teknisi = "SELECT u.nama_lengkap, COUNT(*) as jumlah 
                  FROM laporan l 
                  JOIN users u ON l.assigned_to = u.user_id 
                  WHERE l.status = 'done' 
                  GROUP BY u.user_id 
                  ORDER BY jumlah DESC";
$result_teknisi = mysqli_query($conn, $query_teknisi);

// Jumlah kerusakan berdasarkan lokasi
$query_lokasi = "SELECT lokasi, COUNT(*) as jumlah 
                 FROM laporan 
                 GROUP BY lokasi 
                 ORDER BY jumlah DESC 
                 LIMIT 10";
$result_lokasi = mysqli_query($conn, $query_lokasi);

// Status done per minggu (4 minggu terakhir)
$query_minggu = "SELECT YEARWEEK(tanggal_lapor, 1) as minggu, COUNT(*) as jumlah 
                 FROM laporan 
                 WHERE status = 'done' 
                 AND tanggal_lapor >= DATE_SUB(NOW(), INTERVAL 4 WEEK)
                 GROUP BY minggu 
                 ORDER BY minggu DESC";
$result_minggu = mysqli_query($conn, $query_minggu);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Statistik</title>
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

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 20px;
    }

    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .stat-card h3 {
        margin-bottom: 20px;
        color: #333;
        padding-bottom: 10px;
        border-bottom: 3px solid #FFFDD0;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th {
        background-color: #FFFDD0;
        padding: 10px;
        text-align: left;
        font-weight: bold;
        border-bottom: 2px solid #ddd;
    }

    td {
        padding: 10px;
        border-bottom: 1px solid #eee;
    }

    tr:hover {
        background-color: #f9f9f9;
    }

    .no-data {
        text-align: center;
        padding: 20px;
        color: #666;
    }

    .bar-chart {
        margin-top: 10px;
    }

    .bar-item {
        margin-bottom: 15px;
    }

    .bar-label {
        display: flex;
        justify-content: space-between;
        margin-bottom: 5px;
        font-size: 14px;
    }

    .bar-container {
        background-color: #f0f0f0;
        border-radius: 5px;
        height: 25px;
        overflow: hidden;
    }

    .bar-fill {
        background-color: #FFFDD0;
        height: 100%;
        display: flex;
        align-items: center;
        padding-left: 10px;
        font-weight: bold;
        font-size: 12px;
        transition: width 0.3s ease;
    }

    @media (max-width: 768px) {
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>
</head>

<body>
    <div class="navbar">
        <h1>Dashboard Statistik</h1>
        <a href="../dashboard.php" class="back-btn">Kembali</a>
    </div>

    <div class="container">
        <div class="stats-grid">
            <!-- Total Laporan Per Bulan -->
            <div class="stat-card">
                <h3>📊 Total Laporan Per Bulan</h3>
                <?php if (mysqli_num_rows($result_bulan) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result_bulan)): ?>
                        <tr>
                            <td><?php echo date('F Y', strtotime($row['bulan'] . '-01')); ?></td>
                            <td><strong><?php echo $row['jumlah']; ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">Belum ada data</div>
                <?php endif; ?>
            </div>

            <!-- Teknisi Paling Produktif -->
            <div class="stat-card">
                <h3>🏆 Teknisi Paling Produktif</h3>
                <?php if (mysqli_num_rows($result_teknisi) > 0): ?>
                <?php 
                    $max = 0;
                    $data_teknisi = array();
                    while ($row = mysqli_fetch_assoc($result_teknisi)) {
                        $data_teknisi[] = $row;
                        if ($row['jumlah'] > $max) $max = $row['jumlah'];
                    }
                    ?>
                <div class="bar-chart">
                    <?php foreach ($data_teknisi as $row): ?>
                    <div class="bar-item">
                        <div class="bar-label">
                            <span><?php echo $row['nama_lengkap']; ?></span>
                            <span><strong><?php echo $row['jumlah']; ?> done</strong></span>
                        </div>
                        <div class="bar-container">
                            <div class="bar-fill" style="width: <?php echo ($row['jumlah'] / $max * 100); ?>%;">
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="no-data">Belum ada data</div>
                <?php endif; ?>
            </div>

            <!-- Kerusakan Berdasarkan Lokasi -->
            <div class="stat-card">
                <h3>📍 Kerusakan Berdasarkan Lokasi</h3>
                <?php if (mysqli_num_rows($result_lokasi) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Lokasi</th>
                            <th>Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result_lokasi)): ?>
                        <tr>
                            <td><?php echo $row['lokasi']; ?></td>
                            <td><strong><?php echo $row['jumlah']; ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">Belum ada data</div>
                <?php endif; ?>
            </div>

            <!-- Status Done Per Minggu -->
            <div class="stat-card">
                <h3>✅ Status Done (4 Minggu Terakhir)</h3>
                <?php if (mysqli_num_rows($result_minggu) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Minggu</th>
                            <th>Jumlah Done</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result_minggu)): ?>
                        <tr>
                            <td>Minggu <?php echo $row['minggu']; ?></td>
                            <td><strong><?php echo $row['jumlah']; ?></strong></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">Belum ada data</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>