<?php
include 'koneksi.php';

if (isset($_POST['pesan_carter'])) {
    $nama   = mysqli_real_escape_string($conn, $_POST['nama']);
    $no_hp  = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $armada = intval($_POST['armada_id']);
    $tgl    = $_POST['tanggal_sewa'];
    $tujuan = mysqli_real_escape_string($conn, $_POST['tujuan']);
    $biaya  = intval($_POST['total_biaya']);

    // Simpan ke database carter
    mysqli_query($conn, "INSERT INTO carter (nama_pemesan, no_hp, armada_id, tanggal_sewa, tujuan, total_biaya, status_bayar) 
                         VALUES ('$nama', '$no_hp', $armada, '$tgl', '$tujuan', $biaya, 'pending')");
    
    echo "<script>alert('Pemesanan carter berhasil diajukan! Admin akan segera menghubungi Anda.'); window.location='index.php';</script>";
}

$q_armada = mysqli_query($conn, "SELECT * FROM armada");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Carter Armada - NZR Shuttle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark py-3">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php"><i class="fa-solid fa-van-shuttle text-warning me-2"></i> NZR Shuttle</a>
            <a href="index.php" class="btn btn-outline-light btn-sm">Kembali ke Beranda</a>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow border-0 p-4">
                    <h3 class="fw-bold text-dark mb-1"><i class="fa-solid fa-bus text-primary me-2"></i> Carter / Sewa Unit Hiace</h3>
                    <p class="text-muted small mb-4">Layanan penyewaan satu unit mobil penuh untuk keperluan rombongan, keluarga, atau perjalanan dinas.</p>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Nama Pemesan / Perusahaan</label>
                            <input type="text" name="nama" class="form-control" required placeholder="Contoh: Budi Santoso">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">No HP / WhatsApp</label>
                            <input type="text" name="no_hp" class="form-control" required placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Pilih Unit Armada</label>
                            <select name="armada_id" class="form-select" required>
                                <?php while($a = mysqli_fetch_assoc($q_armada)) { ?>
                                    <option value="<?= $a['id']; ?>"><?= $a['nama_unit']; ?> (Plat: <?= $a['plat_nomor']; ?> - Kapasitas: <?= $a['kapasitas_kursi']; ?> Kursi)</option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Tanggal Sewa</label>
                            <input type="date" name="tanggal_sewa" class="form-control" required value="<?= date('Y-m-d'); ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Tujuan Perjalanan / Rencana Rute</label>
                            <input type="text" name="tujuan" class="form-control" required placeholder="Contoh: Kotabumi - Bandar Lampung - PP">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold small">Estimasi Biaya Carter (Rp)</label>
                            <input type="number" name="total_biaya" class="form-control" required value="1200000">
                            <small class="text-muted">Standar harga carter 1 hari (menyesuaikan kesepakatan).</small>
                        </div>
                        <button type="submit" name="pesan_carter" class="btn btn-primary w-100 fw-bold py-2">Ajukan Pemesanan Carter</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</body>
</html>