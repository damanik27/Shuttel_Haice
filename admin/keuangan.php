<?php
include '../koneksi.php';
session_start();

if (!isset($_SESSION['admin_logged'])) {
    header("location: login.php");
    exit;
}

// Tambah Pengeluaran Baru
if (isset($_POST['tambah_pengeluaran'])) {
    $tanggal    = $_POST['tanggal'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    $kategori   = $_POST['kategori'];
    $jumlah     = intval($_POST['jumlah']);

    mysqli_query($conn, "INSERT INTO pengeluaran (tanggal, keterangan, kategori, jumlah) VALUES ('$tanggal', '$keterangan', '$kategori', $jumlah)");
    header("location: keuangan.php");
    exit;
}

// Proses Validasi Status Carter (Lunas / Batal)
if (isset($_GET['aksi_carter']) && isset($_GET['id'])) {
    $id_carter = intval($_GET['id']);
    $aksi = $_GET['aksi_carter'];
    if ($aksi == 'lunas' || $aksi == 'batal') {
        mysqli_query($conn, "UPDATE carter SET status_bayar = '$aksi' WHERE id = $id_carter");
    }
    header("location: keuangan.php");
    exit;
}
// Hapus Pengeluaran
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    mysqli_query($conn, "DELETE FROM pengeluaran WHERE id = $id");
    header("location: keuangan.php");
    exit;
}

// Hitung Total Pemasukan (Tiket Lunas + Carter Lunas)
$p_tiket = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_bayar) AS total FROM pemesanan WHERE status_bayar = 'lunas'"))['total'] ?? 0;
$p_carter = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_biaya) AS total FROM carter WHERE status_bayar = 'lunas'"))['total'] ?? 0;
$total_pemasukan = $p_tiket + $p_carter;

// Hitung Total Pengeluaran
$p_keluar = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(jumlah) AS total FROM pengeluaran"))['total'] ?? 0;
$laba_bersih = $total_pemasukan - $p_keluar;

$result_keluar = mysqli_query($conn, "SELECT * FROM pengeluaran ORDER BY tanggal DESC");
$result_carter = mysqli_query($conn, "SELECT carter.*, armada.nama_unit FROM carter JOIN armada ON carter.armada_id = armada.id ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Keuangan - Admin NZR Shuttle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm py-3">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php"><i class="fa-solid fa-gauge-high text-warning me-2"></i> Admin NZR Shuttle</a>
            <div class="navbar-nav me-auto ms-3">
                <a class="nav-link" href="index.php">Pemesanan</a>
                <a class="nav-link" href="kelola_jadwal.php">Jadwal</a>
                <a class="nav-link active" href="keuangan.php">Keuangan & Carter</a>
                <a class="nav-link" href="kelola_armada.php">Armada</a>
            </div>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container my-4">
        <h3 class="fw-bold text-dark mb-3"><i class="fa-solid fa-wallet text-success me-2"></i> Manajemen Keuangan & Operasional</h3>

        <!-- Statistik Keuangan -->
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card bg-success text-white border-0 shadow-sm p-3">
                    <span class="small text-uppercase">Total Pemasukan</span>
                    <h3 class="fw-bold mb-0">Rp <?= number_format($total_pemasukan, 0, ',', '.'); ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-danger text-white border-0 shadow-sm p-3">
                    <span class="small text-uppercase">Total Pengeluaran Operasional</span>
                    <h3 class="fw-bold mb-0">Rp <?= number_format($p_keluar, 0, ',', '.'); ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-primary text-white border-0 shadow-sm p-3">
                    <span class="small text-uppercase">Laba Bersih (Net Profit)</span>
                    <h3 class="fw-bold mb-0">Rp <?= number_format($laba_bersih, 0, ',', '.'); ?></h3>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Form Input Pengeluaran -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white fw-bold">Tambah Pengeluaran / Uang Jalan</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Tanggal</label>
                                <input type="date" name="tanggal" class="form-control" required value="<?= date('Y-m-d'); ?>">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Kategori</label>
                                <select name="kategori" class="form-select" required>
                                    <option value="Uang Jalan Supir">Uang Jalan Supir</option>
                                    <option value="BBM / Bensin">BBM / Bensin</option>
                                    <option value="Servis & Perawatan">Servis & Perawatan</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Keterangan</label>
                                <input type="text" name="keterangan" class="form-control" required placeholder="Misal: Uang jalan Unit 01 rute Kotabumi">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Jumlah (Rp)</label>
                                <input type="number" name="jumlah" class="form-control" required placeholder="150000">
                            </div>
                            <button type="submit" name="tambah_pengeluaran" class="btn btn-primary w-100 fw-bold">Simpan Pengeluaran</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabel Riwayat Pengeluaran -->
            <div class="col-md-8">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-dark text-white fw-bold">Riwayat Pengeluaran Operasional</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Kategori</th>
                                        <th>Keterangan</th>
                                        <th>Jumlah</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($k = mysqli_fetch_assoc($result_keluar)) { ?>
                                        <tr>
                                            <td><?= date('d M Y', strtotime($k['tanggal'])); ?></td>
                                            <td><span class="badge bg-secondary"><?= $k['kategori']; ?></span></td>
                                            <td><?= $k['keterangan']; ?></td>
                                            <td class="fw-bold text-danger">Rp <?= number_format($k['jumlah'], 0, ',', '.'); ?></td>
                                            <td><a href="keuangan.php?hapus=<?= $k['id']; ?>" onclick="return confirm('Hapus data pengeluaran ini?')" class="btn btn-danger btn-sm">Hapus</a></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                

                <!-- Daftar Pemesanan Carter -->
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-secondary text-white fw-bold">Daftar Pemesanan Carter (Sewa Armada)</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered align-middle">
                                <thead>
                                    <tr>
                                        <th>Pemesan</th>
                                        <th>Armada</th>
                                        <th>Tanggal</th>
                                        <th>Tujuan</th>
                                        <th>Biaya</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($c = mysqli_fetch_assoc($result_carter)) { ?>
                                        <tr>
                                            <td><strong><?= $c['nama_pemesan']; ?></strong><br><small><?= $c['no_hp']; ?></small></td>
                                            <td><?= $c['nama_unit']; ?></td>
                                            <td><?= date('d M Y', strtotime($c['tanggal_sewa'])); ?></td>
                                            <td><?= $c['tujuan']; ?></td>
                                            <td class="fw-bold text-success">Rp <?= number_format($c['total_biaya'], 0, ',', '.'); ?></td>
                                            <td><span class="badge bg-warning text-dark"><?= strtoupper($c['status_bayar']); ?></span></td>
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
    <!-- Tambahkan <th>Aksi</th> di thead, lalu di dalam while($c = ...) tambahkan: -->
<td>
    <?php if ($c['status_bayar'] == 'pending') { ?>
        <a href="keuangan.php?aksi_carter=lunas&id=<?= $c['id']; ?>" class="btn btn-success btn-sm">Lunas</a>
        <a href="keuangan.php?aksi_carter=batal&id=<?= $c['id']; ?>" class="btn btn-danger btn-sm">Batal</a>
    <?php } else { ?>
        <span class="text-muted small">Selesai</span>
    <?php } ?>
</td>

</body>
</html>