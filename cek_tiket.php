<?php
include 'koneksi.php';

$kode = isset($_GET['kode']) ? mysqli_real_escape_string($conn, $_GET['kode']) : '';
$data = null;
$arr_kursi = [];

if ($kode != '') {
    $query = "SELECT pemesanan.*, jadwal.kota_asal, jadwal.kota_tujuan, jadwal.tanggal, jadwal.jam_berangkat, jadwal.jenis_layanan,
              armada.nama_unit, armada.plat_nomor, users.nama, users.no_hp
              FROM pemesanan
              JOIN jadwal ON pemesanan.jadwal_id = jadwal.id
              JOIN armada ON jadwal.armada_id = armada.id
              JOIN users ON pemesanan.user_id = users.id
              WHERE pemesanan.kode_booking = '$kode'";
    $result = mysqli_query($conn, $query);
    if (mysqli_num_rows($result) > 0) {
        $data = mysqli_fetch_assoc($result);
        $pemesanan_id = $data['id'];
        $q_k = mysqli_query($conn, "SELECT nomor_kursi FROM detail_kursi WHERE pemesanan_id = $pemesanan_id");
        while($dk = mysqli_fetch_assoc($q_k)) {
            $arr_kursi[] = $dk['nomor_kursi'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Tiket - Shuttle Hiace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">🚐 Shuttle Kotabumi - Tanjung Karang</a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Cari Jadwal</a>
                <a class="nav-link active" href="cek_tiket.php">Cek Tiket</a>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-body p-4">
                        <h3 class="fw-bold mb-3 text-center">Cek Status Tiket Anda</h3>
                        <p class="text-muted text-center small mb-4">Masukkan kode booking untuk melihat detail perjalanan dan status pembayaran.</p>
                        
                        <form method="GET" action="cek_tiket.php" class="input-group mb-3">
                            <input type="text" name="kode" class="form-control" placeholder="Contoh: SH-ABC123" value="<?= htmlspecialchars($kode); ?>" required>
                            <button class="btn btn-primary fw-bold" type="submit">Cari Tiket</button>
                        </form>
                    </div>
                </div>

                <?php if ($kode != '' && !$data) { ?>
                    <div class="alert alert-danger text-center">Kode booking <strong><?= htmlspecialchars($kode); ?></strong> tidak ditemukan!</div>
                <?php } ?>

                <?php if ($data) { ?>
                    <div class="card shadow border-0">
                        <div class="card-header bg-primary text-white text-center py-3">
                            <h5 class="fw-bold mb-0">Detail Tiket Anda</h5>
                        </div>
                        <div class="card-body p-4">
                            <div class="text-center mb-3">
                                <span class="text-muted small">KODE BOOKING</span>
                                <h3 class="fw-bold text-primary"><?= $data['kode_booking']; ?></h3>
                                <span class="badge bg-warning text-dark"><?= $data['status_bayar']; ?></span>
                            </div>
                            <hr>
                            <p class="mb-1">Nama Pemesan: <strong><?= $data['nama']; ?></strong></p>
                            <p class="mb-1">No HP: <strong><?= $data['no_hp']; ?></strong></p>
                            <p class="mb-1">Titik Jemput: <strong><?= $data['titik_jemput']; ?></strong></p>
                            <p class="mb-1">Rute: <strong><?= $data['kota_asal']; ?> ➔ <?= $data['kota_tujuan']; ?></strong></p>
                            <p class="mb-1">Armada: <strong><?= $data['nama_unit']; ?> (<?= $data['plat_nomor']; ?>)</strong></p>
                            <p class="mb-1">Jadwal: <strong><?= date('d M Y', strtotime($data['tanggal'])); ?> - <?= date('H:i', strtotime($data['jam_berangkat'])); ?> WIB</strong></p>
                            <p class="mb-3">Nomor Kursi: <span class="badge bg-dark fs-6"><?= implode(', ', $arr_kursi); ?></span></p>
                            
                            <div class="alert alert-success text-center mb-0">
                                Total Bayar: <strong>Rp <?= number_format($data['total_bayar'], 0, ',', '.'); ?></strong>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>