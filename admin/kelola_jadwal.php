<?php
include '../koneksi.php';
session_start();

if (!isset($_SESSION['admin_logged'])) {
    header("location: login.php");
    exit;
}

// Tambah Jadwal Manual
if (isset($_POST['tambah_jadwal'])) {
    $armada_id     = intval($_POST['armada_id']);
    $jenis_layanan = $_POST['jenis_layanan'];
    $kota_asal     = $_POST['kota_asal'];
    $kota_tujuan   = $_POST['kota_tujuan'];
    $tanggal       = $_POST['tanggal'];
    $jam_berangkat = $_POST['jam_berangkat'];
    $harga         = intval($_POST['harga']);

    mysqli_query($conn, "INSERT INTO jadwal (armada_id, jenis_layanan, kota_asal, kota_tujuan, tanggal, jam_berangkat, harga) 
                         VALUES ($armada_id, '$jenis_layanan', '$kota_asal', '$kota_tujuan', '$tanggal', '$jam_berangkat', $harga)");
    header("location: kelola_jadwal.php");
    exit;
}

// Hapus Jadwal
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    mysqli_query($conn, "DELETE FROM jadwal WHERE id = $id_hapus");
    header("location: kelola_jadwal.php");
    exit;
}

// Ambil Data Armada & Jadwal
$q_armada = mysqli_query($conn, "SELECT * FROM armada");
$q_jadwal = mysqli_query($conn, "SELECT jadwal.*, armada.nama_unit, armada.kapasitas_kursi 
                                 FROM jadwal JOIN armada ON jadwal.armada_id = armada.id 
                                 ORDER BY jadwal.tanggal DESC, jadwal.jam_berangkat ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Jadwal - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">🛠️ Admin Shuttle Hiace</a>
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="index.php">Data Pemesanan</a>
                <a class="nav-link active" href="kelola_jadwal.php">Kelola Jadwal</a>
                <a class="nav-link" href="kelola_armada.php">Data Armada (10 Unit)</a>
            </div>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container my-4">
        <div class="row">
            <!-- Form Tambah Jadwal -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white fw-bold">Tambah Jadwal Baru</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Pilih Armada Hiace</label>
                                <select name="armada_id" class="form-select" required>
                                    <?php while($a = mysqli_fetch_assoc($q_armada)) { ?>
                                        <option value="<?= $a['id']; ?>"><?= $a['nama_unit']; ?> (<?= $a['kapasitas_kursi']; ?> Kursi)</option>
                                    <?php } ?>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Jenis Layanan</label>
                                <select name="jenis_layanan" class="form-select" required>
                                    <option value="Reguler">Reguler (Rp 45.000)</option>
                                    <option value="Shuttle">Shuttle Door-to-Door (Rp 65.000)</option>
                                </select>
                            </div>
                            <div class="row mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Kota Asal</label>
                                    <select name="kota_asal" class="form-select">
                                        <option value="Kotabumi">Kotabumi</option>
                                        <option value="Tanjung Karang">Tanjung Karang</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Kota Tujuan</label>
                                    <select name="kota_tujuan" class="form-select">
                                        <option value="Tanjung Karang">Tanjung Karang</option>
                                        <option value="Kotabumi">Kotabumi</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Tanggal</label>
                                    <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold">Jam (Tiap 1 Jam)</label>
                                    <input type="time" name="jam_berangkat" class="form-control" value="10:00" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Tarif / Harga (Rp)</label>
                                <input type="number" name="harga" class="form-control" value="45000" required>
                            </div>
                            <button type="submit" name="tambah_jadwal" class="btn btn-primary w-100 fw-bold">+ Simpan Jadwal</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar Jadwal -->
            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-dark text-white fw-bold">Daftar Jadwal Aktif</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Tanggal & Jam</th>
                                        <th>Rute</th>
                                        <th>Layanan</th>
                                        <th>Armada</th>
                                        <th>Harga</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($j = mysqli_fetch_assoc($q_jadwal)) { ?>
                                        <tr>
                                            <td>
                                                <strong><?= date('d M Y', strtotime($j['tanggal'])); ?></strong><br>
                                                <span class="badge bg-info text-dark"><?= date('H:i', strtotime($j['jam_berangkat'])); ?> WIB</span>
                                            </td>
                                            <td><?= $j['kota_asal']; ?> ➔ <?= $j['kota_tujuan']; ?></td>
                                            <td><?= $j['jenis_layanan']; ?></td>
                                            <td><?= $j['nama_unit']; ?> (<?= $j['kapasitas_kursi']; ?> seat)</td>
                                            <td>Rp <?= number_format($j['harga'], 0, ',', '.'); ?></td>
                                            <td>
                                                <a href="kelola_jadwal.php?hapus=<?= $j['id']; ?>" onclick="return confirm('Hapus jadwal ini?')" class="btn btn-danger btn-sm">Hapus</a>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<!-- Di dalam tabel kelola_jadwal.php bagian tombol aksi -->
<td>
    <a href="cetak_manifest.php?jadwal_id=<?= $j['id']; ?>" target="_blank" class="btn btn-success btn-sm">🖨️ Manifest</a>
    <a href="kelola_jadwal.php?hapus=<?= $j['id']; ?>" onclick="return confirm('Hapus jadwal ini?')" class="btn btn-danger btn-sm">Hapus</a>
</td>
</body>
</html>