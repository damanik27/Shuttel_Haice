<?php
include 'koneksi.php';

// Filter Rute & Tanggal
$asal    = isset($_GET['asal']) ? $_GET['asal'] : '';
$tujuan  = isset($_GET['tujuan']) ? $_GET['tujuan'] : '';
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : '';

$where = "WHERE 1=1";
if ($asal != '') {
    $where .= " AND jadwal.kota_asal = '$asal'";
}
if ($tujuan != '') {
    $where .= " AND jadwal.kota_tujuan = '$tujuan'";
}
if ($tanggal != '') {
    $where .= " AND jadwal.tanggal = '$tanggal'";
}

$query = "SELECT jadwal.*, armada.nama_unit, armada.plat_nomor, armada.kapasitas_kursi,
          (SELECT COUNT(*) FROM detail_kursi WHERE detail_kursi.jadwal_id = jadwal.id) AS kursi_terisi
          FROM jadwal 
          JOIN armada ON jadwal.armada_id = armada.id 
          $where
          ORDER BY jadwal.tanggal ASC, jadwal.jam_berangkat ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shuttle Hiace - Kotabumi & Tanjung Karang</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .hero-section {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: white;
            padding: 60px 0 90px 0;
            border-bottom-left-radius: 30px;
            border-bottom-right-radius: 30px;
        }
        .search-box {
            background: white;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            margin-top: -50px;
            position: relative;
            z-index: 10;
        }
        .card-jadwal {
            border: none;
            border-radius: 14px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .card-jadwal:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .badge-layanan {
            font-size: 0.75rem;
            padding: 0.5em 0.8em;
            border-radius: 20px;
        }
    </style>
</head>
<body>

    <!-- Navbar Modern -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3 shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fa-solid fa-van-shuttle text-warning me-2"></i> HZR 
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto gap-2 align-items-center">
                    <a class="nav-link active fw-semibold" href="index.php"><i class="fa-solid fa-calendar-days me-1"></i> Jadwal</a>
                    <a class="nav-link text-white-50" href="cek_tiket.php"><i class="fa-solid fa-ticket me-1"></i> Cek Tiket</a>
                    <a class="nav-link text-white-50" href="carter.php"><i class="fa-solid fa-bus me-1"></i> Sewa Carter</a>
                    <a class="nav-link btn btn-outline-warning btn-sm px-3 ms-2 text-white" href="admin/login.php"><i class="fa-solid fa-lock me-1"></i> Login Admin</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section text-center">
        <div class="container">
            <h1 class="display-5 fw-bold mb-2">Perjalanan Nyaman Kotabumi ⇄ Tanjung Karang</h1>
            <p class="lead opacity-8 mb-0">Keberangkatan Setiap 1 Jam • 9 Unit Hiace Commuter & 1 Unit Hiace Premio</p>
        </div>
    </div>

    <!-- Kotak Pencarian Melayang (Floating Filter) -->
    <div class="container">
        <div class="search-box p-4 bg-white mb-5">
            <form method="GET" action="index.php" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label fw-bold small text-secondary"><i class="fa-solid fa-location-dot text-primary me-1"></i> Kota Asal</label>
                    <select name="asal" class="form-select bg-light border-0">
                        <option value="">Semua Kota Asal</option>
                        <option value="Kotabumi" <?= ($asal == 'Kotabumi') ? 'selected' : ''; ?>>Kotabumi</option>
                        <option value="Tanjung Karang" <?= ($asal == 'Tanjung Karang') ? 'selected' : ''; ?>>Tanjung Karang</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small text-secondary"><i class="fa-solid fa-map-pin text-danger me-1"></i> Kota Tujuan</label>
                    <select name="tujuan" class="form-select bg-light border-0">
                        <option value="">Semua Kota Tujuan</option>
                        <option value="Tanjung Karang" <?= ($tujuan == 'Tanjung Karang') ? 'selected' : ''; ?>>Tanjung Karang</option>
                        <option value="Kotabumi" <?= ($tujuan == 'Kotabumi') ? 'selected' : ''; ?>>Kotabumi</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold small text-secondary"><i class="fa-solid fa-calendar-days text-success me-1"></i> Tanggal Berangkat</label>
                    <input type="date" name="tanggal" class="form-control bg-light border-0" value="<?= $tanggal; ?>">
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 fw-bold py-2 shadow-sm">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
                    </button>
                    <a href="index.php" class="btn btn-light border py-2" title="Reset Filter"><i class="fa-solid fa-rotate-right"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Daftar Jadwal Keberangkatan -->
    <div class="container mb-5">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-list-check me-2 text-primary"></i> Jadwal Keberangkatan Tersedia</h4>
            <span class="text-muted small">Menampilkan jadwal real-time</span>
        </div>

        <div class="row">
            <?php if (mysqli_num_rows($result) > 0) { ?>
                <?php while ($row = mysqli_fetch_assoc($result)) { 
                    $sisa_kursi = $row['kapasitas_kursi'] - $row['kursi_terisi'];
                    $badge_layanan = ($row['jenis_layanan'] == 'Shuttle') ? 'bg-warning text-dark fw-bold' : 'bg-info text-dark fw-bold';
                ?>
                    <div class="col-md-4 mb-4">
                        <div class="card card-jadwal bg-white h-100 p-3">
                            <div class="card-body p-0">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="badge badge-layanan <?= $badge_layanan; ?>"><?= $row['jenis_layanan']; ?></span>
                                    <span class="badge bg-light text-dark border"><i class="fa-solid fa-van-shuttle text-primary me-1"></i><?= $row['nama_unit']; ?></span>
                                </div>
                                
                                <h5 class="fw-bold text-dark mb-3">
                                    <?= $row['kota_asal']; ?> <i class="fa-solid fa-arrow-right text-muted small mx-1"></i> <?= $row['kota_tujuan']; ?>
                                </h5>
                                
                                <div class="text-secondary small mb-2">
                                    <div class="mb-1"><i class="fa-regular fa-calendar me-2 text-primary"></i><?= date('d M Y', strtotime($row['tanggal'])); ?></div>
                                    <div class="mb-1"><i class="fa-regular fa-clock me-2 text-warning"></i><strong><?= date('H:i', strtotime($row['jam_berangkat'])); ?> WIB</strong></div>
                                    <div><i class="fa-solid fa-chair me-2 text-success"></i>Sisa Kursi: <strong class="<?= ($sisa_kursi > 0) ? 'text-success' : 'text-danger'; ?>"><?= $sisa_kursi; ?> / <?= $row['kapasitas_kursi']; ?> Kursi</strong></div>
                                </div>

                                <hr class="text-muted opacity-25">

                                <div class="d-flex align-items-center justify-content-between mt-3">
                                    <div>
                                        <small class="text-muted d-block" style="font-size: 0.75rem;">TARIF / KURSI</small>
                                        <h5 class="text-primary fw-bold mb-0">Rp <?= number_format($row['harga'], 0, ',', '.'); ?></h5>
                                    </div>
                                    <div>
                                        <?php if ($sisa_kursi > 0) { ?>
                                            <a href="pilih_kursi.php?id=<?= $row['id']; ?>" class="btn btn-primary btn-sm fw-bold px-4 py-2 rounded-pill shadow-sm">Pilih Kursi</a>
                                        <?php } else { ?>
                                            <button class="btn btn-secondary btn-sm px-4 py-2 rounded-pill" disabled>Penuh</button>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            <?php } else { ?>
                <div class="col-12">
                    <div class="card border-0 shadow-sm text-center py-5">
                        <div class="card-body">
                            <i class="fa-solid fa-triangle-exclamation text-warning fs-1 mb-3"></i>
                            <h5 class="fw-bold text-dark">Jadwal Tidak Ditemukan</h5>
                            <p class="text-muted small mb-0">Tidak ada jadwal keberangkatan yang sesuai dengan filter pencarian Anda.</p>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-4 mt-auto">
        <div class="container">
            <small class="opacity-75">&copy; 2026 Tugas Akhir - Sistem Informasi Manajemen Shuttle Hiace</small>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>