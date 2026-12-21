<?php
include '../koneksi.php';
session_start();

if (!isset($_SESSION['admin_logged'])) {
    header("location: login.php");
    exit;
}

// Tambah Pengguna / Admin Baru
if (isset($_POST['tambah_user'])) {
    $nama     = mysqli_real_escape_string($conn, $_POST['nama']);
    $no_hp    = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = md5($_POST['password']);
    $role     = $_POST['role'];

    $cek = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email'");
    if (mysqli_num_rows($cek) > 0) {
        $error = "Email sudah terdaftar!";
    } else {
        mysqli_query($conn, "INSERT INTO users (nama, no_hp, email, password, role) VALUES ('$nama', '$no_hp', '$email', '$password', '$role')");
        header("location: pengguna.php");
        exit;
    }
}

// Hapus Pengguna
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    mysqli_query($conn, "DELETE FROM users WHERE id = $id");
    header("location: pengguna.php");
    exit;
}

$result = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC, id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Pengguna - Admin NZR Shuttle</title>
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
                <a class="nav-link" href="keuangan.php">Keuangan & Carter</a>
                <a class="nav-link" href="kelola_armada.php">Armada</a>
                <a class="nav-link active" href="pengguna.php">Pengguna</a>
            </div>
            <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
        </div>
    </nav>

    <div class="container my-4">
        <h3 class="fw-bold text-dark mb-3"><i class="fa-solid fa-users-gear text-primary me-2"></i> Manajemen Pengguna & Hak Akses</h3>

        <?php if (isset($error)) { ?>
            <div class="alert alert-danger"><?= $error; ?></div>
        <?php } ?>

        <div class="row">
            <!-- Form Tambah Akun -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary text-white fw-bold">Tambah Akun Baru</div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control" required placeholder="Nama Admin / Petugas">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">No HP / WhatsApp</label>
                                <input type="text" name="no_hp" class="form-control" required placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Email Login</label>
                                <input type="email" name="email" class="form-control" required placeholder="petugas@nzrshuttle.com">
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold">Password</label>
                                <input type="password" name="password" class="form-control" required placeholder="Minimal 6 karakter">
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Hak Akses (Role)</label>
                                <select name="role" class="form-select" required>
                                    <option value="admin">Admin / Petugas Loket</option>
                                    <option value="penumpang">Penumpang</option>
                                </select>
                            </div>
                            <button type="submit" name="tambah_user" class="btn btn-primary w-100 fw-bold">Simpan Akun</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar Pengguna -->
            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-dark text-white fw-bold">Daftar Pengguna Terdaftar</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Nama</th>
                                        <th>Kontak / Email</th>
                                        <th>Role</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($u = mysqli_fetch_assoc($result)) { ?>
                                        <tr>
                                            <td class="fw-bold"><?= $u['nama']; ?></td>
                                            <td>
                                                <div><?= $u['email']; ?></div>
                                                <small class="text-muted"><?= $u['no_hp']; ?></small>
                                            </td>
                                            <td>
                                                <?php if ($u['role'] == 'admin') { ?>
                                                    <span class="badge bg-primary">ADMIN</span>
                                                <?php } else { ?>
                                                    <span class="badge bg-secondary">PENUMPANG</span>
                                                <?php } ?>
                                            </td>
                                            <td>
                                                <?php if ($u['email'] != 'admin@shuttle.com') { ?>
                                                    <a href="pengguna.php?hapus=<?= $u['id']; ?>" onclick="return confirm('Hapus pengguna ini?')" class="btn btn-danger btn-sm">Hapus</a>
                                                <?php } else { ?>
                                                    <span class="text-muted small">Utama</span>
                                                <?php } ?>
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

</body>
</html>