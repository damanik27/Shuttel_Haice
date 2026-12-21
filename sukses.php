<?php
include 'koneksi.php';

$kode = isset($_GET['kode']) ? mysqli_real_escape_string($conn,$_GET['kode']) : '';

// Proses Upload Bukti Bayar
if (isset($_POST['upload_bukti'])) {
    $pemesanan_id = intval($_POST['pemesanan_id']);
    $nama_file    = time() . '_' .$_FILES['bukti']['name'];
    $tmp_file     =$_FILES['bukti']['tmp_name'];
    
    if (move_uploaded_file($tmp_file, 'uploads/' .$nama_file)) {
        mysqli_query($conn, "UPDATE pemesanan SET bukti_bayar = '$nama_file' WHERE id =$pemesanan_id");
        echo "<script>alert('Bukti pembayaran berhasil diunggah! Menunggu konfirmasi admin.'); window.location='sukses.php?kode=$kode';</script>";
        exit;
    } else {
        echo "<script>alert('Gagal mengunggah file!');</script>";
    }
}

$query = "SELECT pemesanan.*, jadwal.kota_asal, jadwal.kota_tujuan, jadwal.tanggal, jadwal.jam_berangkat, jadwal.jenis_layanan,
          armada.nama_unit, armada.plat_nomor, users.nama, users.no_hp
          FROM pemesanan
          JOIN jadwal ON pemesanan.jadwal_id = jadwal.id
          JOIN armada ON jadwal.armada_id = armada.id
          JOIN users ON pemesanan.user_id = users.id
          WHERE pemesanan.kode_booking = '$kode'";
$result = mysqli_query($conn,$query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    echo "<script>alert('Data tiket tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

$pemesanan_id =$data['id'];
$q_k = mysqli_query($conn, "SELECT nomor_kursi FROM detail_kursi WHERE pemesanan_id = $pemesanan_id");
$arr_kursi = [];
while($dk = mysqli_fetch_assoc($q_k)) {
    $arr_kursi[] =$dk['nomor_kursi'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket Shuttle Hiace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow border-0">
                    <div class="card-header bg-success text-white text-center py-3">
                        <h4 class="fw-bold mb-0">🎫 E-Ticket Shuttle Hiace</h4>
                        <p class="mb-0 small">Simpan Kode Booking Anda untuk Keperluan Verifikasi</p>
                    </div>
                    <div class="card-body p-4">
                        <div class="text-center mb-3">
                            <span class="text-muted small">KODE BOOKING</span>
                            <h2 class="fw-bold text-primary"><?= $data['kode_booking']; ?></h2>
                            <?php 
                                $badge_status = 'bg-warning text-dark';
                                if($data['status_bayar'] == 'lunas')$badge_status = 'bg-success';
                                if($data['status_bayar'] == 'batal')$badge_status = 'bg-danger';
                            ?>
                            <span class="badge <?= $badge_status; ?> text-uppercase fs-6"><?= $data['status_bayar']; ?></span>
                        </div>

                        <hr>

                        <h6 class="fw-bold text-secondary">Informasi Penumpang</h6>
                        <p class="mb-1">Nama: <strong><?= $data['nama']; ?></strong></p>
                        <p class="mb-1">No HP / WhatsApp: <strong><?= $data['no_hp']; ?></strong></p>
                        <p class="mb-3">Titik Jemput: <strong><?= $data['titik_jemput']; ?></strong></p>

                        <h6 class="fw-bold text-secondary">Detail Perjalanan</h6>
                        <p class="mb-1">Layanan: <strong><?= $data['jenis_layanan']; ?></strong></p>
                        <p class="mb-1">Rute: <strong><?= $data['kota_asal']; ?> ➔ <?=$data['kota_tujuan']; ?></strong></p>
                        <p class="mb-1">Armada: <strong><?= $data['nama_unit']; ?> (<?=$data['plat_nomor']; ?>)</strong></p>
                        <p class="mb-1">Jadwal: <strong><?= date('d M Y', strtotime($data['tanggal'])); ?> - <?= date('H:i', strtotime($data['jam_berangkat'])); ?> WIB</strong></p>
                        <p class="mb-3">Nomor Kursi: <span class="badge bg-dark fs-6"><?= implode(', ', $arr_kursi); ?></span></p>

                        <div class="alert alert-info py-2 text-center">
                            Total Pembayaran: <strong class="fs-5">Rp <?= number_format($data['total_bayar'], 0, ',', '.'); ?></strong><br>
                            <small>Transfer ke BCA: <strong>1234567890</strong> a.n. PT Shuttle Lampung</small>
                        </div>

                        <!-- Form Upload Bukti Bayar -->
                        <?php if ($data['status_bayar'] == 'pending') { ?>
                            <div class="border rounded p-3 mb-3 bg-white">
                                <h6 class="fw-bold mb-2">Konfirmasi Pembayaran</h6>
                                <?php if ($data['bukti_bayar']) { ?>
                                    <div class="alert alert-success py-2 small mb-2">✅ Bukti transfer sudah diunggah. Menunggu verifikasi admin.</div>
                                    <img src="uploads/<?= $data['bukti_bayar']; ?>" class="img-thumbnail mb-2" style="max-height: 150px;">
                                <?php } ?>
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="pemesanan_id" value="<?= $data['id']; ?>">
                                    <div class="input-group input-group-sm">
                                        <input type="file" name="bukti" class="form-control" accept="image/*" required>
                                        <button type="submit" name="upload_bukti" class="btn btn-primary fw-bold">Upload Bukti</button>
                                    </div>
                                </form>
                            </div>
                        <?php } ?>

                        <div class="d-grid gap-2 mt-3">
                            <button onclick="window.print()" class="btn btn-secondary fw-bold">🖨️ Cetak / Simpan PDF</button>
                            <a href="index.php" class="btn btn-outline-primary fw-bold">Kembali ke Beranda</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>