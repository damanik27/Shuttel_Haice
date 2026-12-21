<?php
include '../koneksi.php';
session_start();

if (!isset($_SESSION['admin_logged'])) {
    header("location: login.php");
    exit;
}

// Proses Ubah Status Pembayaran (Lunas / Batal)
if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $id_pesanan = intval($_GET['id']);
    $aksi = $_GET['aksi'];

    if ($aksi == 'lunas') {
        mysqli_query($conn, "UPDATE pemesanan SET status_bayar = 'lunas' WHERE id = $id_pesanan");
    } elseif ($aksi == 'batal') {
        mysqli_query($conn, "UPDATE pemesanan SET status_bayar = 'batal' WHERE id = $id_pesanan");
        mysqli_query($conn, "DELETE FROM detail_kursi WHERE pemesanan_id = $id_pesanan");
    }
    header("location: index.php");
    exit;
}

// Hitung Statistik Dashboard
$q_omset = mysqli_query($conn, "SELECT SUM(total_bayar) AS total FROM pemesanan WHERE status_bayar = 'lunas'");
$omset   = mysqli_fetch_assoc($q_omset)['total'] ?? 0;

$q_pending = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM pemesanan WHERE status_bayar = 'pending'");
$pending   = mysqli_fetch_assoc($q_pending)['jml'];

$q_pnp = mysqli_query($conn, "SELECT COUNT(*) AS jml FROM detail_kursi");
$total_pnp = mysqli_fetch_assoc($q_pnp)['jml'];

// Ambil Data Pemesanan
$query = "SELECT pemesanan.*, jadwal.kota_asal, jadwal.kota_tujuan, jadwal.tanggal, jadwal.jam_berangkat, jadwal.jenis_layanan,
          armada.nama_unit, users.nama, users.no_hp
          FROM pemesanan
          JOIN jadwal ON pemesanan.jadwal_id = jadwal.id
          JOIN armada ON jadwal.armada_id = armada.id
          JOIN users ON pemesanan.user_id = users.id
          ORDER BY pemesanan.id DESC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Shuttle Hiace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card-stat { border: none; border-radius: 12px; transition: transform 0.2s; }
        .card-stat:hover { transform: translateY(-3px); }
        .table-card { border: none; border-radius: 12px; box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075); }
        .badge-status { font-size: 0.8rem; padding: 0.5em 0.8em; border-radius: 20px; }
    </style>
</head>
<body>

    <!-- Navbar Modern -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm py-3">
        <div class="container">
            <a class="navbar-brand fw-bold fs-5" href="index.php">
                <i class="fa-solid fa-gauge-high text-warning me-2"></i> Admin NZR
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto ms-3">
                    <li class="nav-link px-2 text-white-50">|</li>
                    <li class="nav-item"><a class="nav-link active fw-semibold" href="index.php"><i class="fa-solid fa-ticket me-1"></i> Pemesanan</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="kelola_jadwal.php"><i class="fa-solid fa-calendar-days me-1"></i> Jadwal</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="kelola_armada.php"><i class="fa-solid fa-van-shuttle me-1"></i> Armada</a></li>
                    <li class="nav-item"><a class="nav-link text-white-50" href="keuangan.php"><i class="fa-solid fa-wallet me-1"></i> Keuangan & Carter</a></li>
<li class="nav-item"><a class="nav-link text-white-50" href="pengguna.php"><i class="fa-solid fa-users-gear me-1"></i> Pengguna</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2">
                    <a href="../index.php" target="_blank" class="btn btn-outline-light btn-sm px-3"><i class="fa-solid fa-globe me-1"></i> Web Utama</a>
                    <a href="logout.php" class="btn btn-danger btn-sm px-3"><i class="fa-solid fa-right-from-bracket me-1"></i> Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <!-- Header Sambutan -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">Dashboard Overview</h3>
                <p class="text-muted small mb-0">Kelola reservasi, verifikasi pembayaran, dan pantau manifest penumpang secara real-time.</p>
            </div>
            <a href="export_excel.php" class="btn btn-success shadow-sm fw-bold px-3">
                <i class="fa-solid fa-file-excel me-2"></i> Export Excel
            </a>
        </div>

        <!-- Kartu Statistik Modern -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card card-stat bg-white shadow-sm border-start border-success border-4 p-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0 bg-success bg-opacity-10 text-success p-3 rounded-circle fs-3 me-3">
                            <i class="fa-solid fa-rupiah-sign"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase">Total Pendapatan (Lunas)</span>
                            <h4 class="fw-bold text-dark mb-0">Rp <?= number_format($omset, 0, ',', '.'); ?></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-stat bg-white shadow-sm border-start border-warning border-4 p-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0 bg-warning bg-opacity-10 text-warning p-3 rounded-circle fs-3 me-3">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase">Menunggu Konfirmasi</span>
                            <h4 class="fw-bold text-dark mb-0"><?= $pending; ?> <small class="fs-6 text-muted">Transaksi</small></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card card-stat bg-white shadow-sm border-start border-primary border-4 p-3">
                    <div class="d-flex align-items-center">
                        <div class="flex-shrink-0 bg-primary bg-opacity-10 text-primary p-3 rounded-circle fs-3 me-3">
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase">Total Kursi Terjual</span>
                            <h4 class="fw-bold text-dark mb-0"><?= $total_pnp; ?> <small class="fs-6 text-muted">Penumpang</small></h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Manifest Penumpang -->
        <div class="card table-card bg-white mb-5">
            <div class="card-header bg-white py-3 border-0">
                <h5 class="fw-bold text-secondary mb-0"><i class="fa-solid fa-list-check me-2"></i> Manifest Penumpang & Transaksi</h5>
            </div>
            <div class="card-body px-0 pt-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase fs-7">
                            <tr>
                                <th class="ps-4">Kode Booking</th>
                                <th>Penumpang</th>
                                <th>Rute & Jadwal</th>
                                <th>Armada</th>
                                <th>Total Bayar</th>
                                <th>Bukti Transfer</th>
                                <th>Status</th>
                                <th class="text-center pe-4">Aksi Validasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) > 0) { ?>
                                <?php while ($row = mysqli_fetch_assoc($result)) { ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="fw-bold text-primary"><?= $row['kode_booking']; ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= $row['nama']; ?></div>
                                            <div class="text-muted small"><i class="fa-solid fa-phone me-1 text-secondary"></i><?= $row['no_hp']; ?></div>
                                            <div class="text-info small"><i class="fa-solid fa-location-dot me-1"></i><?= $row['titik_jemput']; ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-secondary mb-1"><?= $row['jenis_layanan']; ?></span>
                                            <div class="fw-semibold text-dark"><?= $row['kota_asal']; ?> <i class="fa-solid fa-arrow-right text-muted small mx-1"></i> <?= $row['kota_tujuan']; ?></div>
                                            <small class="text-muted"><i class="fa-regular fa-calendar me-1"></i><?= date('d M Y', strtotime($row['tanggal'])); ?> (<?= date('H:i', strtotime($row['jam_berangkat'])); ?>)</small>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><i class="fa-solid fa-van-shuttle me-1 text-primary"></i><?= $row['nama_unit']; ?></span>
                                        </td>
                                        <td class="fw-bold text-success">
                                            Rp <?= number_format($row['total_bayar'], 0, ',', '.'); ?>
                                        </td>
                                        <td>
                                            <?php if ($row['bukti_bayar']) { ?>
                                                <a href="../uploads/<?= $row['bukti_bayar']; ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                                    <i class="fa-solid fa-image me-1"></i> Lihat Foto
                                                </a>
                                            <?php } else { ?>
                                                <span class="text-muted small italic">Belum upload</span>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ($row['status_bayar'] == 'lunas') { ?>
                                                <span class="badge bg-success badge-status"><i class="fa-solid fa-check me-1"></i> LUNAS</span>
                                            <?php } elseif ($row['status_bayar'] == 'batal') { ?>
                                                <span class="badge bg-danger badge-status"><i class="fa-solid fa-xmark me-1"></i> BATAL</span>
                                            <?php } else { ?>
                                                <span class="badge bg-warning text-dark badge-status"><i class="fa-solid fa-hourglass-half me-1"></i> PENDING</span>
                                            <?php } ?>
                                        </td>
                                        <td class="text-center pe-4">
                                            <?php if ($row['status_bayar'] == 'pending') { ?>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="index.php?aksi=lunas&id=<?= $row['id']; ?>" onclick="return confirm('Konfirmasi pembayaran pesanan ini menjadi LUNAS?')" class="btn btn-success" title="Terima Pembayaran">
                                                        <i class="fa-solid fa-check"></i>
                                                    </a>
                                                    <a href="index.php?aksi=batal&id=<?= $row['id']; ?>" onclick="return confirm('Batalkan pesanan dan kosongkan kursi?')" class="btn btn-danger" title="Tolak / Batalkan">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </a>
                                                </div>
                                            <?php } else { ?>
                                                <span class="text-muted small">Selesai</span>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-folder-open fs-2 mb-2 d-block text-secondary"></i>
                                        Belum ada data pemesanan tiket masuk saat ini.
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>