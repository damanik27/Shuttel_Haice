<?php
include 'koneksi.php';

$jadwal_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Ambil detail jadwal & armada
$query_jadwal = "SELECT jadwal.*, armada.nama_unit, armada.plat_nomor, armada.kapasitas_kursi 
                 FROM jadwal 
                 JOIN armada ON jadwal.armada_id = armada.id 
                 WHERE jadwal.id = $jadwal_id";
$result_jadwal = mysqli_query($conn, $query_jadwal);
$jadwal = mysqli_fetch_assoc($result_jadwal);

if (!$jadwal) {
    echo "<script>alert('Jadwal tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

// Ambil daftar kursi yang sudah terpesan pada jadwal ini
$query_kursi = "SELECT nomor_kursi FROM detail_kursi WHERE jadwal_id = $jadwal_id";
$result_kursi = mysqli_query($conn, $query_kursi);
$kursi_terisi = [];
while ($row_k = mysqli_fetch_assoc($result_kursi)) {
    $kursi_terisi[] = $row_k['nomor_kursi'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Kursi - NZR Shuttle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .seat {
            font-weight: bold;
            font-size: 14px;
            transition: all 0.2s;
        }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php"><i class="fa-solid fa-van-shuttle text-warning me-2"></i> NZR Shuttle - Pilih Kursi</a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row">
            <!-- Informasi Perjalanan -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h4 class="fw-bold text-primary mb-3">Detail Perjalanan</h4>
                        <p class="mb-1">Layanan: <span class="badge bg-warning text-dark"><?= $jadwal['jenis_layanan']; ?></span></p>
                        <p class="mb-1">Rute: <strong><?= $jadwal['kota_asal']; ?> ➔ <?= $jadwal['kota_tujuan']; ?></strong></p>
                        <p class="mb-1">Armada: <strong><?= $jadwal['nama_unit']; ?></strong></p>
                        <p class="mb-1">Plat Nomor: <strong><?= $jadwal['plat_nomor']; ?></strong></p>
                        <p class="mb-1">Tanggal: <strong><?= date('d M Y', strtotime($jadwal['tanggal'])); ?></strong></p>
                        <p class="mb-1">Jam: <strong><?= date('H:i', strtotime($jadwal['jam_berangkat'])); ?> WIB</strong></p>
                        <hr>
                        <h5 class="text-success fw-bold">Rp <?= number_format($jadwal['harga'], 0, ',', '.'); ?> <small class="text-muted fs-6">/ kursi</small></h5>
                    </div>
                </div>
            </div>

            <!-- Denah Kursi & Form Pemesanan -->
            <div class="col-md-8">
                <div class="card shadow-sm border-0 p-4">
                    <h4 class="fw-bold mb-2">Pilih Nomor Kursi (Kapasitas: <?= $jadwal['kapasitas_kursi']; ?> Kursi)</h4>
                    <p class="text-muted small">Klik nomor kursi yang ingin dipesan (Hijau = Tersedia, Abu-abu = Terisi).</p>

                    <!-- Keterangan Status Kursi -->
                    <div class="d-flex gap-3 mb-4">
                        <div class="d-flex align-items-center gap-2"><span class="badge bg-success p-2"></span> <small>Tersedia</small></div>
                        <div class="d-flex align-items-center gap-2"><span class="badge bg-secondary p-2"></span> <small>Terisi</small></div>
                    </div>

                    <form action="proses_pemesanan.php" method="POST">
                        <input type="hidden" name="jadwal_id" value="<?= $jadwal_id; ?>">

                        <!-- Visualisasi Denah Kursi (Dimulai dari Kanan) -->
                        <div class="border rounded-4 p-4 bg-white mb-4 mx-auto shadow-sm" style="max-width: 450px;">
                            <div class="text-center text-muted small fw-bold mb-3 border-bottom pb-2">DEPAN (KABIN KEMUDI)</div>
                            
                            <!-- Baris Depan: Kursi 2 (kiri) & Kursi 1 (tengah) & DRIVER (kanan) -->
                            <div class="row mb-3 justify-content-between align-items-center">
                                <div class="col-8">
                                    <div class="d-flex gap-2">
                                        <?php 
                                        for($i=2; $i>=1; $i--) {
                                            if($i > $jadwal['kapasitas_kursi']) continue;
                                            $is_booked = in_array($i, $kursi_terisi);
                                        ?>
                                            <?php if ($is_booked) { ?>
                                                <button type="button" class="btn btn-secondary seat w-100 py-2" disabled style="max-width: 55px;">
                                                    <?= $i; ?><br><small style="font-size:8px;">Full</small>
                                                </button>
                                            <?php } else { ?>
                                                <input type="checkbox" class="btn-check" name="kursi[]" id="seat_<?= $i; ?>" value="<?= $i; ?>">
                                                <label class="btn btn-outline-success seat w-100 d-flex flex-column align-items-center justify-content-center py-2" for="seat_<?= $i; ?>" style="max-width: 55px;">
                                                    <span><?= $i; ?></span>
                                                </label>
                                            <?php } ?>
                                        <?php } ?>
                                    </div>
                                </div>
                                <div class="col-4 text-center">
                                    <div class="p-2 border rounded bg-warning bg-opacity-25 text-dark fw-bold small">
                                        <i class="fa-solid fa-id-card-clip d-block"></i> DRIVER
                                    </div>
                                </div>
                            </div>

                            <hr class="text-muted opacity-25">

                            <!-- Baris 2 (Mulai dari Kanan: 5, 4, 3) -->
                            <div class="d-flex justify-content-between mb-2">
                                <?php for($i=5; $i>=3; $i--) { 
                                    if($i > $jadwal['kapasitas_kursi']) continue;
                                    $is_booked = in_array($i, $kursi_terisi);
                                ?>
                                    <?php if ($is_booked) { ?>
                                        <button type="button" class="btn btn-secondary seat py-2" disabled style="width: 30%;">
                                            <?= $i; ?> (Full)
                                        </button>
                                    <?php } else { ?>
                                        <input type="checkbox" class="btn-check" name="kursi[]" id="seat_<?= $i; ?>" value="<?= $i; ?>">
                                        <label class="btn btn-outline-success seat text-center py-2" for="seat_<?= $i; ?>" style="width: 30%;">
                                            <?= $i; ?>
                                        </label>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <!-- Baris 3 (Mulai dari Kanan: 8, 7, 6) -->
                            <div class="d-flex justify-content-between mb-2">
                                <?php for($i=8; $i>=6; $i--) { 
                                    if($i > $jadwal['kapasitas_kursi']) continue;
                                    $is_booked = in_array($i, $kursi_terisi);
                                ?>
                                    <?php if ($is_booked) { ?>
                                        <button type="button" class="btn btn-secondary seat py-2" disabled style="width: 30%;">
                                            <?= $i; ?> (Full)
                                        </button>
                                    <?php } else { ?>
                                        <input type="checkbox" class="btn-check" name="kursi[]" id="seat_<?= $i; ?>" value="<?= $i; ?>">
                                        <label class="btn btn-outline-success seat text-center py-2" for="seat_<?= $i; ?>" style="width: 30%;">
                                            <?= $i; ?>
                                        </label>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <!-- Baris 4 (Mulai dari Kanan: 11, 10, 9) -->
                            <div class="d-flex justify-content-between mb-3">
                                <?php for($i=11; $i>=9; $i--) { 
                                    if($i > $jadwal['kapasitas_kursi']) continue;
                                    $is_booked = in_array($i, $kursi_terisi);
                                ?>
                                    <?php if ($is_booked) { ?>
                                        <button type="button" class="btn btn-secondary seat py-2" disabled style="width: 30%;">
                                            <?= $i; ?> (Full)
                                        </button>
                                    <?php } else { ?>
                                        <input type="checkbox" class="btn-check" name="kursi[]" id="seat_<?= $i; ?>" value="<?= $i; ?>">
                                        <label class="btn btn-outline-success seat text-center py-2" for="seat_<?= $i; ?>" style="width: 30%;">
                                            <?= $i; ?>
                                        </label>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <hr class="text-muted opacity-25">

                            <!-- Baris Paling Belakang (15, 14, 13, 12 atau menyesuaikan kapasitas) -->
                            <div class="d-flex justify-content-between">
                                <?php 
                                $limit_belakang = ($jadwal['kapasitas_kursi'] < 15) ? 14 : 15;
                                for($i=$limit_belakang; $i>=12; $i--) { 
                                    $is_booked = in_array($i, $kursi_terisi);
                                ?>
                                    <?php if ($is_booked) { ?>
                                        <button type="button" class="btn btn-secondary seat py-2 px-1" disabled style="width: 22%; font-size: 0.8rem;">
                                            <?= $i; ?> (Full)
                                        </button>
                                    <?php } else { ?>
                                        <input type="checkbox" class="btn-check" name="kursi[]" id="seat_<?= $i; ?>" value="<?= $i; ?>">
                                        <label class="btn btn-outline-success seat text-center py-2 px-1" for="seat_<?= $i; ?>" style="width: 22%; font-size: 0.9rem;">
                                            <?= $i; ?>
                                        </label>
                                    <?php } ?>
                                <?php } ?>
                            </div>

                            <div class="text-center text-muted small fw-bold mt-3 border-top pt-2">BELAKANG (PINTU / BAGASI)</div>
                        </div>

                        <!-- Form Data Penumpang -->
                        <h5 class="fw-bold mb-3">Data Pemesan</h5>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" required placeholder="Masukkan nama sesuai KTP">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Nomor WhatsApp / HP</label>
                            <input type="text" name="no_hp" class="form-control" required placeholder="Contoh: 081234567890">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Titik Jemput / Alamat Penjemputan</label>
                            <textarea name="tit_jemput" class="form-control" rows="2" required placeholder="Contoh: Jl. Lintas Sumatra Kotabumi / Alamat rumah penjemputan"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 fw-bold py-2 shadow-sm">Lanjutkan Pemesanan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>