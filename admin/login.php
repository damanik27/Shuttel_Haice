<?php
session_start();
require_once __DIR__ . '/../koneksi.php';

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $token = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    if (!hash_equals($_SESSION['login_csrf'], $token)) {
        $error = 'Sesi formulir berakhir. Silakan coba lagi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Masukkan email dan password yang valid.';
    } else {
        // Tetap kompatibel dengan password MD5 pada database lama.
        $hash = md5($password);
        $stmt = mysqli_prepare($conn, "SELECT nama FROM users WHERE email = ? AND password = ? AND role = 'admin' LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $email, $hash);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $nama);
            if (mysqli_stmt_fetch($stmt)) {
                session_regenerate_id(true);
                $_SESSION['admin_logged'] = true;
                $_SESSION['admin_nama'] = $nama;
                unset($_SESSION['login_csrf']);
                mysqli_stmt_close($stmt);
                header('Location: index.php');
                exit;
            }
            mysqli_stmt_close($stmt);
        }
        $error = 'Email atau password admin salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10243e">
    <title>Login Admin | Shuttle Hiace</title>
    <style>
        :root{color-scheme:light;--navy:#10243e;--ink:#15283e;--muted:#5d6e82;--gold:#2463eb;--line:#d3dce7}
        *{box-sizing:border-box}
        body{margin:0;min-height:100vh;min-height:100svh;font-family:'Segoe UI',Arial,sans-serif;color:var(--ink);background:#eef3fa}
        .layout{min-height:100vh;min-height:100svh;display:grid;grid-template-columns:53.5% 46.5%}
        .brand{position:relative;overflow:hidden;display:flex;flex-direction:column;padding:clamp(28px,3.8vw,64px);color:#fff;background:linear-gradient(150deg,#12243e 0%,#173b70 64%,#225ba0 100%)}
        .brand-top{display:flex;align-items:center;justify-content:space-between;gap:12px;position:relative;z-index:1}
        .identity{display:flex;align-items:center;gap:12px}
        .mark{width:46px;height:46px;display:grid;place-items:center;border-radius:50%;background:#fff;overflow:hidden;flex-shrink:0;border:1px solid #ffffff80}
        .mark img{display:block;width:100%;height:100%;object-fit:cover}
        .identity strong{font-size:19px;letter-spacing:-.5px;display:block}
        .identity small{color:#b5c6db;font-size:12px;display:block}
        .home{display:inline-flex;align-items:center;gap:7px;color:#fff;border:1px solid #ffffff50;border-radius:30px;padding:9px 14px;text-decoration:none;font-size:13px;font-weight:650;white-space:nowrap}
        .home:hover{background:#ffffff15}
        .home svg{width:16px;height:16px}
        .intro{position:relative;z-index:1;margin-top:clamp(30px,5vh,65px);max-width:540px}
        h1,h2,p{margin:0}
        h1{font-size:clamp(36px,4.1vw,66px);line-height:1.06;letter-spacing:-2.3px;font-weight:750}
        .intro p{margin-top:18px;color:#c4d2e4;font-size:clamp(15px,1.25vw,19px);line-height:1.6;max-width:470px}
        .art{width:100%;margin:24px 0 0;flex:1;min-height:160px;max-height:320px;display:block;object-fit:contain;filter:drop-shadow(0 10px 8px #07182e55)}
        .copyright{font-size:13px;color:#a8bbd4;margin-top:auto;padding-top:20px}
        .form-side{display:flex;align-items:center;justify-content:center;padding:40px 28px}
        .form-wrap{width:min(380px,100%)}
        h2{font-size:32px;line-height:1.2;letter-spacing:-1px}
        .sub{font-size:15px;line-height:1.6;color:var(--muted);margin:9px 0 29px}
        .field{margin-bottom:18px}
        label{display:block;font-weight:650;font-size:14px;margin-bottom:7px}
        .input-wrap{position:relative;display:flex;align-items:center}
        .input-wrap>svg{position:absolute;left:15px;width:18px;height:18px;color:#77899e;pointer-events:none}
        input:not([type=hidden]){width:100%;height:49px;border:1px solid var(--line);background:#fafbfc;border-radius:10px;padding:0 43px 0 43px;color:var(--ink);font:inherit;font-size:15px;outline:none}
        input::placeholder{color:#7d8da1}
        input:focus{border-color:var(--gold);box-shadow:0 0 0 3px #2463eb30;background:white}
        button{font:inherit;cursor:pointer}
        .reveal{position:absolute;right:8px;width:34px;height:34px;display:grid;place-items:center;border:0;border-radius:7px;background:transparent;color:#77899e}
        .reveal svg{width:19px;height:19px}
        .reveal:hover{background:#e9edf3}
        .submit{width:100%;height:50px;margin-top:7px;background:var(--gold);border:0;border-radius:10px;color:#fff;font-size:16px;font-weight:700;box-shadow:0 6px 15px #2463eb30}
        .submit:hover{background:#1852d2}
        .note{font-size:14px;line-height:1.6;color:var(--muted);margin-top:22px}
        .alert{padding:11px 13px;margin-bottom:18px;border:1px solid #f3c3c3;background:#fff2f2;color:#9c2525;border-radius:10px;font-size:14px}
        button:focus-visible,a:focus-visible{outline:3px solid #70a5ff;outline-offset:3px}
        @media(max-width:850px){.layout{grid-template-columns:48% 52%}.brand{padding:25px}.brand-top{flex-wrap:wrap}.identity small{display:none}.home{padding:7px 10px}.intro{margin-top:32px}h1{letter-spacing:-1.5px}}
        @media(max-width:650px){.layout{display:flex;flex-direction:column}.brand{padding:21px 23px}.brand-top{flex-wrap:nowrap}.identity strong{font-size:17px}.mark{width:36px;height:36px}.intro{margin-top:19px}h1{font-size:30px;letter-spacing:-1px}.intro p{font-size:14px;margin-top:8px}.art{display:block;width:100%;height:auto;min-height:0;max-height:160px;flex:none;margin:16px 0 0}.copyright{display:none}.form-side{flex:1;padding:29px 23px 38px;align-items:flex-start}.sub{margin-bottom:22px}h2{font-size:27px}}
    /* Penyesuaian panel login desktop */
@media(min-width:851px){
    .brand{background:radial-gradient(ellipse at 51% 69%,#3167a2 0%,transparent 43%),linear-gradient(150deg,#12243e 0%,#173b70 64%,#225ba0 100%)}
    .art{position:relative;z-index:1;align-self:center;width:min(100%,560px);height:clamp(150px,36vh,310px);min-height:0;max-height:310px;flex:0 1 auto;margin:clamp(14px,3vh,28px) 0 0;object-fit:contain;filter:drop-shadow(0 12px 9px #07182e55)}
    .copyright{position:relative;z-index:1}
}
@media(min-width:851px) and (max-height:760px){
    .brand{padding:clamp(24px,3.5vw,48px)}
    .intro{margin-top:clamp(14px,3vh,28px)}
    .intro h1{font-size:clamp(34px,3.7vw,56px)}
    .intro p{margin-top:12px}
    .copyright{padding-top:12px}
}
/* Ukuran foto Hiace */
@media(min-width:851px){
    .art{width:min(108%,680px);max-width:calc(100% + 40px);height:clamp(190px,43vh,390px);max-height:390px;flex:0 1 auto}
}
@media(max-width:650px){
    .art{width:100%;height:auto;max-height:210px;min-height:0}
}
</style>
</head>
<body>
<main class="layout">
    <section class="brand" aria-label="Shuttle Hiace">
        <div class="brand-top">
            <div class="identity">
                <span class="mark"><img src="asset/nzr-logo.jpg" alt="" width="46" height="46"></span>
                <span><strong>Shuttle Hiace</strong><small>Sistem Manajemen Shuttle</small></span>
            </div>
            <a class="home" href="../index.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 10 9-7 9 7v11h-6v-7H9v7H3z"/></svg> Ke beranda</a>
        </div>
        <div class="intro">
            <h1>Panel Admin<br>Shuttle Hiace</h1>
            <p>Kelola jadwal, armada, dan pemesanan perjalanan dalam satu tempat.</p>
        </div>
        <img class="art" src="asset/hero-hiace-transparent-original.png" alt="Toyota Hiace Premio" width="930" height="620">

        <div class="copyright">© <?= date('Y') ?> Shuttle Hiace</div>
    </section>
    <section class="form-side" aria-labelledby="login-title">
        <div class="form-wrap">
            <h2 id="login-title">Masuk</h2>
            <p class="sub">Masuk untuk mengakses panel pengelolaan shuttle Hiace</p>
            <?php if ($error !== ''): ?><div class="alert" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <form method="post" action="">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="field"><label for="email">Email Admin</label><div class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></svg>
                    <input id="email" name="email" type="email" autocomplete="username" placeholder="Masukkan email admin" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
                </div></div>
                <div class="field"><label for="password">Password</label><div class="input-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></svg>
                    <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan password" required>
                    <button class="reveal" type="button" id="toggle-password" aria-label="Tampilkan password" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
                </div></div>
                <button class="submit" type="submit" name="login">Masuk</button>
            </form>
            <p class="note">Lupa password? Hubungi pengelola untuk bantuan perubahan password.</p>
        </div>
    </section>
</main>
<script>
    const toggle = document.getElementById('toggle-password');
    const password = document.getElementById('password');
    toggle.addEventListener('click', () => {
        const visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(visible));
        toggle.setAttribute('aria-label', visible ? 'Sembunyikan password' : 'Tampilkan password');
    });
</script>
</body>
</html>
