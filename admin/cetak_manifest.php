<?php
include '../koneksi.php';
session_start();

if (!isset($_SESSION['admin_logged'])) {
    header("location: login.php");
    exit;
}

$jadwal_id = isset($_GET['jadwal_id']) ? intval($_GET['jadwal_id']) : 0;

// Ambil info jadwal & armada
$q_info = mysqli_query($conn, "SELECT jadwal.*, armada.nama_unit, armada.plat_nomor, armada.kapasitas_kursi 
                               FROM jadwal 
                               JOIN armada ON jadwal.armada_id = armada.id 
                               WHERE jadwal.id = $jadwal_id");
$info = mysqli_fetch_assoc($q_info);

if (!$info) {
    echo "<script>alert('Jadwal tidak ditemukan!'); window.location='kelola_jadwal.php';</script>";
    exit;
}

// Ambil daftar penumpang yang memesan di jadwal ini (status lunas atau pending)
$q_manifest = mysqli_query($conn, "SELECT pemesanan.kode_booking, pemesanan.titik_jemput, pemesanan.total_bayar, pemesanan.status_bayar,
                                   users.nama, users.no_hp,
                                   GROUP_CONCAT(detail_kursi.nomor_kursi ORDER BY detail_kursi.nomor_kursi ASC) AS kursi
                                   FROM pemesanan
                                   JOIN users ON pemesanan.user_id = users.id
                                   JOIN detail_kursi ON pemesanan.id = detail_kursi.pemesanan_id
                                   WHERE pemesanan.jadwal_id = $jadwal_id AND pemesanan.status_bayar != 'batal'
                                   GROUP BY pemesanan.id");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manifest Penumpang - <?= $info['nama_unit']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: white; color: black; font-family: Arial, sans-serif; }
        @media print {
            .no-print { display: none; }
        }
    </style>
</head>
<body class="p-4">

    <div class="container">
        <!-- Tombol Kembali & Cetak -->
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <a href="kelola_jadwal.php" class="btn btn-secondary btn-sm">← Kembali</a>
            <button onclick="window.print()" class="btn btn-primary fw-bold">🖨️ Cetak Manifest Supir</button>
        </div>

        <!-- Kop Surat / Judul Manifest -->
        <div class="text-center border-bottom pb-3 mb-4">
            <h3 class="fw-bold text-uppercase mb-1">MANIFEST PENUMPANG SHUTTLE</h3>
            <p class="text-muted mb-0">Rute: <strong><?= $info['kota_asal']; ?> ➔ <?= $info['kota_tujuan']; ?></strong></p>
        </div>

        <!-- Informasi Armada & Waktu -->
        <div class="row mb-4">
            <div class="col-6">
                <table class="table table-sm table-borderless">
                    <tr>
                        <td width="130">Nama Armada</td>
                        <td>: <strong><?= $info['nama_unit']; ?></strong></td>
                    </tr>
                    <tr>
                        <td>Plat Nomor</td>
                        <td>: <strong><?= $info['plat_nomor']; ?></strong></td>
                    </tr>
                    <tr>
                        <td>Kapasitas</td>
                        <td>: <strong><?= $info['kapasitas_kursi']; ?> Kursi</strong></td>
                    </tr>
                </table>
            </div>
            <div class="col-6">
                <table class="table table-sm table-borderless">
                    <tr>
                        <td width="130">Jenis Layanan</td>
                        <td>: <strong><?= $info['jenis_layanan']; ?></strong></td>
                    </tr>
                    <tr>
                        <td>Tanggal</td>
                        <td>: <strong><?= date('d M Y', strtotime($info['tanggal'])); ?></strong></td>
                    </tr>
                    <tr>
                        <td>Jam Berangkat</td>
                        <td>: <strong><?= date('H:i', strtotime($info['jam_berangkat'])); ?> WIB</strong></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Tabel Daftar Penumpang di Mobil Ini -->
        <table class="table table-bordered align-middle">
            <thead class="table-dark text-center">
                <tr>
                    <th width="5%">No</th>
                    <th width="15%">Kode Booking</th>
                    <th width="25%">Nama Penumpang</th>
                    <th width="15%">No HP / WA</th>
                    <th width="10%">No Kursi</th>
                    <th width="20%">Titik Jemput</th>
                    <th width="10%">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($q_manifest) > 0) { ?>
                    <?php $no = 1; while ($m = mysqli_fetch_assoc($q_manifest)) { ?>
                        <tr>
                            <td class="text-center"><?= $no++; ?></td>
                            <td class="text-center fw-bold"><?= $m['kode_booking']; ?></td>
                            <td><?= $m['nama']; ?></td>
                            <td><?= $m['no_hp']; ?></td>
                            <td class="text-center"><span class="badge bg-dark fs-6"><?= $m['kursi']; ?></span></td>
                            <td><?= $m['titik_jemput']; ?></td>
                            <td class="text-center text-uppercase fw-bold small"><?= $m['status_bayar']; ?></td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Belum ada penumpang yang memesan di jadwal armada ini.</td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>

        <!-- Tanda Tangan Supir / Petugas Pool -->
        <div class="row mt-5">
            <div class="col-8"></div>
            <div class="col-4 text-center">
                <p class="mb-5">Petugas Pool / Dispatcher,</p>
                <p class="fw-bold text-decoration-underline mb-0">( ___________________ )</p>
            </div>
        </div>
    </div>

</body>
</html>