<?php
require_once '../config.php';
checkRole('admin');

$query = "SELECT * FROM laporan ORDER BY tanggal_lapor DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html>

<head>
    <title>Cetak Laporan</title>
    <style>
    @media print {
        button {
            display: none;
        }
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th,
    td {
        border: 1px solid #000;
        padding: 6px;
    }

    th {
        background: #FFFDD0;
    }
    </style>
</head>

<body onload="window.print()">

    <h2 style="text-align:center;">Laporan Kerusakan</h2>

    <table>
        <tr>
            <th>No</th>
            <th>Judul</th>
            <th>Status</th>
            <th>Lokasi</th>
            <th>Tanggal</th>
        </tr>

        <?php $no=1; while($row=mysqli_fetch_assoc($result)): ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= $row['judul'] ?></td>
            <td><?= $row['status'] ?></td>
            <td><?= $row['lokasi'] ?></td>
            <td><?= $row['tanggal_lapor'] ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

</body>

</html>