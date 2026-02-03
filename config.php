<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'report');

// Connect to database
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8");

// Base URL
define('BASE_URL', 'http://localhost/sekolah-report/');

// Upload directory
define('UPLOAD_DIR', 'uploads/');
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

// Fungsi untuk cek login
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Fungsi untuk cek role
function checkRole($role) {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
    
    if ($_SESSION['role'] != $role) {
        header('Location: dashboard.php');
        exit();
    }
}

// Fungsi untuk tracking progress (trigger manual via PHP)
function addTracking($conn, $report_id, $technician_id, $status_awal, $status_akhir, $catatan = '') {
    $stmt = mysqli_prepare($conn, "INSERT INTO tracking_progress (report_id, technician_id, status_awal, status_akhir, catatan) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iisss", $report_id, $technician_id, $status_awal, $status_akhir, $catatan);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// Fungsi untuk sanitasi input
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?>