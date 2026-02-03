<?php
require_once '../config.php';
checkRole('siswa');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $judul = clean_input($_POST['judul']);
    $deskripsi = clean_input($_POST['deskripsi']);
    $lokasi = clean_input($_POST['lokasi']);
    $user_id = $_SESSION['user_id'];
    $foto = NULL;
    
    // Upload foto jika ada
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['foto']['name'];
        $filetype = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $filesize = $_FILES['foto']['size'];
        
        // Validasi tipe file
        if (!in_array($filetype, $allowed)) {
            $error = 'Format file tidak diizinkan. Gunakan JPG, JPEG, PNG, atau GIF.';
        }
        // Validasi ukuran file (max 2MB)
        elseif ($filesize > 2097152) {
            $error = 'Ukuran file terlalu besar. Maksimal 2MB.';
        }
        else {
            $new_filename = uniqid() . '.' . $filetype;
            $destination = '../' . UPLOAD_DIR . $new_filename;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $destination)) {
                $foto = $new_filename;
            } else {
                $error = 'Gagal upload file.';
            }
        }
    }
    
    if (empty($error)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO laporan (user_id, judul, deskripsi, lokasi, foto, status) VALUES (?, ?, ?, ?, ?, 'open')");
        mysqli_stmt_bind_param($stmt, "issss", $user_id, $judul, $deskripsi, $lokasi, $foto);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Laporan berhasil dibuat!';
            $_POST = array(); // Clear form
        } else {
            $error = 'Gagal membuat laporan.';
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Laporan</title>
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
        max-width: 800px;
        margin: 30px auto;
        padding: 0 20px;
    }

    .card {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .form-group {
        margin-bottom: 20px;
    }

    label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
        color: #333;
    }

    input[type="text"],
    textarea,
    select {
        width: 100%;
        padding: 10px;
        border: 2px solid #ddd;
        border-radius: 5px;
        font-size: 14px;
    }

    textarea {
        min-height: 120px;
        resize: vertical;
    }

    input[type="file"] {
        padding: 10px 0;
    }

    button {
        background-color: #FFFDD0;
        color: #333;
        padding: 12px 30px;
        border: none;
        border-radius: 5px;
        font-size: 16px;
        font-weight: bold;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    button:hover {
        background-color: #f5e6a0;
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

    .info {
        background-color: #e8f4f8;
        padding: 10px;
        border-radius: 5px;
        font-size: 13px;
        color: #666;
    }
    </style>
</head>

<body>
    <div class="navbar">
        <h1>Buat Laporan Kerusakan</h1>
        <a href="../dashboard.php" class="back-btn">Kembali</a>
    </div>

    <div class="container">
        <div class="card">
            <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="judul">Judul Laporan *</label>
                    <input type="text" id="judul" name="judul" required>
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi Kerusakan *</label>
                    <textarea id="deskripsi" name="deskripsi" required></textarea>
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi *</label>
                    <input type="text" id="lokasi" name="lokasi"
                        placeholder="Contoh: Ruang Kelas 10A, Laboratorium Komputer" required>
                </div>

                <div class="form-group">
                    <label for="foto">Foto (Opsional)</label>
                    <input type="file" id="foto" name="foto" accept="image/*">
                    <div class="info">Format: JPG, JPEG, PNG, GIF. Maksimal 2MB.</div>
                </div>

                <button type="submit">Kirim Laporan</button>
            </form>
        </div>
    </div>
</body>

</html>