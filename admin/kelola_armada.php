<?php
include '../koneksi.php';
session_start();

if (!isset($_SESSION['admin_logged'])) {
    header("location: login.php");
    exit;
}

$q_armada = mysqli_query($conn, "SELECT * FROM armada ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Armada - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">🛠️ Admin Shuttle Hiace</a>
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="index.php">Data Pemesanan</a>
                <a class="nav-link" href="kelola_jadwal.php">Kelola Jadwal</a>
                <a class="nav-link active" href="kelola_armada.php">Data Armada (10 Unit)</a>
            </div>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container my-4">
        <h4 class="fw-bold text-secondary mb-3">Daftar Armada Toyota Hiace (10 Unit)</h4>
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <table class="table table-bordered align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>Nama Unit</th>
                            <th>Plat Nomor</th>
                            <th>Kapasitas Penumpang</th>
                            <th>Tipe</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while($a = mysqli_fetch_assoc($q_armada)) { ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td class="fw-bold"><?= $a['nama_unit']; ?></td>
                                <td><span class="badge bg-secondary fs-6"><?= $a['plat_nomor']; ?></span></td>
                                <td><strong><?= $a['kapasitas_kursi']; ?> Kursi</strong></td>
                                <td>
                                    <?= ($a['kapasitas_kursi'] == 14) ? '<span class="badge bg-warning text-dark">Premio Luxury</span>' : '<span class="badge bg-info text-dark">Commuter Standard</span>'; ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>
</html>