<?php
require_once 'config.php';

if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Pelaporan</title>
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

    .navbar .user-info {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .navbar .user-name {
        color: #333;
        font-weight: bold;
    }

    .navbar .logout-btn {
        background-color: #ff6b6b;
        color: white;
        padding: 8px 20px;
        text-decoration: none;
        border-radius: 5px;
        transition: background-color 0.3s;
    }

    .navbar .logout-btn:hover {
        background-color: #ff5252;
    }

    .container {
        max-width: 1200px;
        margin: 30px auto;
        padding: 0 20px;
    }

    .menu-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-top: 30px;
    }

    .menu-card {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        text-align: center;
        text-decoration: none;
        color: #333;
        transition: transform 0.3s, box-shadow 0.3s;
    }

    .menu-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
    }

    .menu-card .icon {
        font-size: 48px;
        margin-bottom: 15px;
    }

    .menu-card h3 {
        margin-bottom: 10px;
        color: #333;
    }

    .menu-card p {
        font-size: 14px;
        color: #666;
    }

    .welcome-card {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }

    .welcome-card h2 {
        color: #333;
        margin-bottom: 10px;
    }

    .role-badge {
        display: inline-block;
        padding: 5px 15px;
        background-color: #FFFDD0;
        border-radius: 20px;
        font-size: 14px;
        font-weight: bold;
    }
    </style>
</head>

<body>
    <div class="navbar">
        <h1>Sistem Pelaporan Kerusakan</h1>
        <div class="user-info">
            <span class="user-name"><?php echo $_SESSION['nama_lengkap']; ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <div class="container">
        <div class="welcome-card">
            <h2>Selamat Datang, <?php echo $_SESSION['nama_lengkap']; ?>!</h2>
            <span class="role-badge"><?php echo strtoupper($role); ?></span>
        </div>

        <div class="menu-grid">
            <?php if ($role == 'siswa'): ?>
            <a href="siswa/buat-laporan.php" class="menu-card">
                <div class="icon">📝</div>
                <h3>Buat Laporan</h3>
                <p>Laporkan kerusakan fasilitas sekolah</p>
            </a>
            <a href="siswa/riwayat_laporan.php" class="menu-card">
                <div class="icon">📋</div>
                <h3>Riwayat Laporan</h3>
                <p>Lihat laporan yang telah dibuat</p>
            </a>

            <?php elseif ($role == 'admin'): ?>
            <a href="admin/validasi_laporan.php" class="menu-card">
                <div class="icon">✅</div>
                <h3>Validasi Laporan</h3>
                <p>Approve atau reject laporan</p>
            </a>
            <a href="admin/report.php" class="menu-card">
                <div class="icon">📊</div>
                <h3>Report & Filter</h3>
                <p>Lihat laporan dengan filter</p>
            </a>
            <a href="admin/buat_laporan.php" class="menu-card">
                <div class="icon">📝</div>
                <h3>Buat Laporan</h3>
                <p>Laporkan kerusakan fasilitas</p>
            </a>
            <a href="admin/dashboard_stats.php" class="menu-card">
                <div class="icon">📈</div>
                <h3>Dashboard Stats</h3>
                <p>Statistik dan grafik laporan</p>
            </a>

            <?php elseif ($role == 'teknisi'): ?>
            <a href="teknisi/tugas_saya.php" class="menu-card">
                <div class="icon">🔧</div>
                <h3>Tugas Saya</h3>
                <p>Lihat dan update tugas perbaikan</p>
            </a>
            <a href="teknisi/riwayat_tugas.php" class="menu-card">
                <div class="icon">📋</div>
                <h3>Riwayat Tugas</h3>
                <p>Lihat riwayat tugas yang selesai</p>
            </a>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>