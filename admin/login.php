<?php
include '../koneksi.php';
session_start();

if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = md5($_POST['password']);

    $q = mysqli_query($conn, "SELECT * FROM users WHERE email = '$email' AND password = '$password' AND role = 'admin'");
    if (mysqli_num_rows($q) > 0) {
        $admin = mysqli_fetch_assoc($q);
        $_SESSION['admin_logged'] = true;
        $_SESSION['admin_nama'] = $admin['nama'];
        header("location: index.php");
        exit;
    } else {
        $error = "Email atau password admin salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login Admin - Shuttle Hiace</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome untuk Icon -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #1a1d20; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card-login { border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.3); }
        .logo-icon { width: 65px; height: 65px; background: #0d6efd; color: white; display: flex; align-items: center; justify-content: center; border-radius: 50%; margin: 0 auto 15px auto; font-size: 28px; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center vh-100">
    <div class="card card-login p-4 border-0" style="width: 400px;">
        <!-- Logo / Icon Shuttle -->
        <div class="logo-icon shadow-sm">
            <i class="fa-solid fa-van-shuttle"></i>
        </div>

        <h3 class="fw-bold text-center mb-1 text-dark">Admin Login</h3>
        <p class="text-muted text-center small mb-4">Sistem Manajemen Shuttle Hiace</p>
        
        <?php if (isset($error)) { ?>
            <div class="alert alert-danger py-2 small text-center"><?= $error; ?></div>
        <?php } ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Email Admin</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-envelope text-muted"></i></span>
                    <input type="email" name="email" class="form-control" value="admin@shuttle.com" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-bold text-secondary">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input type="password" name="password" class="form-control" value="admin123" required>
                </div>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100 fw-bold py-2 shadow-sm">
                <i class="fa-solid fa-right-to-bracket me-2"></i> Masuk Panel Admin
            </button>
        </form>
        <div class="text-center mt-4">
            <a href="../index.php" class="text-decoration-none small text-muted">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Website Utama
            </a>
        </div>
    </div>
</body>
</html>