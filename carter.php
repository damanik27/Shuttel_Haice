<?php
require_once __DIR__ . '/koneksi.php';
$error = '';
if (isset($_POST['pesan_carter'])) {
    $nama = is_string($_POST['nama'] ?? null) ? trim($_POST['nama']) : '';
    $no_hp = is_string($_POST['no_hp'] ?? null) ? trim($_POST['no_hp']) : '';
    $armada = (int)($_POST['armada_id'] ?? 0);
    $tgl = is_string($_POST['tanggal_sewa'] ?? null) ? $_POST['tanggal_sewa'] : '';
    $tujuan = is_string($_POST['tujuan'] ?? null) ? trim($_POST['tujuan']) : '';
    $biaya = (int)($_POST['total_biaya'] ?? 0);
    if ($nama === '' || $no_hp === '' || $armada < 1 || $tujuan === '' || $biaya < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $tgl)) {
        $error = 'Lengkapi semua data pemesanan dengan benar.';
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO carter (nama_pemesan, no_hp, armada_id, tanggal_sewa, tujuan, total_biaya, status_bayar) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
        mysqli_stmt_bind_param($stmt, 'ssissi', $nama, $no_hp, $armada, $tgl, $tujuan, $biaya);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        echo "<script>alert('Pemesanan carter berhasil diajukan! Admin akan segera menghubungi Anda.'); window.location='index.php';</script>";
        exit;
    }
}
$q_armada = mysqli_query($conn, "SELECT * FROM armada ORDER BY nama_unit");
function carterEsc($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function oldCarter($name, $default = '') {
    return carterEsc(is_string($_POST[$name] ?? null) ? $_POST[$name] : $default);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sewa Carter | Shuttle Hiace</title>


<link rel="stylesheet" href="public-layout.css?v=2">
</head>
<body class="page-carter">
<svg width="0" height="0" style="position:absolute;overflow:hidden" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
<symbol id="van" viewBox="0 0 24 24"><path d="M3 16V8a2 2 0 0 1 2-2h11l5 6v4h-4m-11 0H3m8 0h3M3 12h18M8 6v6m6-6v6"/><circle cx="9" cy="16" r="2"/><circle cx="16" cy="16" r="2"/></symbol>
<symbol id="users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5"/></symbol>
<symbol id="route" viewBox="0 0 24 24"><circle cx="5" cy="6" r="2"/><circle cx="19" cy="18" r="2"/><path d="M7 6h9a4 4 0 0 1 0 8H8a2 2 0 0 0 0 4h9"/></symbol>
<symbol id="arrow" viewBox="0 0 24 24"><path d="M4 12h15m-6-6 6 6-6 6"/></symbol>
</svg>
<?php require __DIR__ . "/navbar.php"; ?>
<section class="hero">
<div class="hero-icon"><svg class="icon" aria-hidden="true"><use href="#van"/></svg></div>
<h1>Sewa unit Hiace</h1>
<p>Ajukan sewa satu unit untuk rombongan, keluarga, atau perjalanan dinas.</p>
</section>
<main>
<section class="panel" aria-labelledby="form-title">
<div class="panel-head"><h2 id="form-title">Formulir pemesanan carter</h2><p>Lengkapi data berikut agar admin dapat menghubungi Anda.</p></div>
<form method="post" action="carter.php">
<?php if ($error): ?><div class="error" role="alert"><?= carterEsc($error) ?></div><?php endif; ?>
<div class="section-label"><svg class="icon" aria-hidden="true"><use href="#users"/></svg> Data pemesan</div>
<div class="fields">
<div class="field"><label for="nama">Nama pemesan / perusahaan</label><input id="nama" name="nama" required autocomplete="name" placeholder="Contoh: Budi Santoso" value="<?= oldCarter('nama') ?>"></div>
<div class="field"><label for="no_hp">No HP / WhatsApp</label><input id="no_hp" name="no_hp" type="tel" required autocomplete="tel" placeholder="08xxxxxxxxxx" value="<?= oldCarter('no_hp') ?>"></div>
</div>
<hr class="divider">
<div class="section-label"><svg class="icon" aria-hidden="true"><use href="#route"/></svg> Detail perjalanan</div>
<div class="fields">
<div class="field"><label for="armada">Pilih unit armada</label>
<select id="armada" name="armada_id" required><option value="">Pilih unit Hiace</option>
<?php while ($a = mysqli_fetch_assoc($q_armada)): ?>
<option value="<?= (int)$a['id'] ?>" <?= oldCarter('armada_id') == $a['id'] ? 'selected' : '' ?>><?= carterEsc($a['nama_unit']) ?> · <?= carterEsc($a['plat_nomor']) ?> · <?= (int)$a['kapasitas_kursi'] ?> kursi</option>
<?php endwhile; ?></select></div>
<div class="field"><label for="tanggal">Tanggal sewa</label><input id="tanggal" name="tanggal_sewa" type="date" required value="<?= oldCarter('tanggal_sewa', date('Y-m-d')) ?>"></div>
<div class="field wide"><label for="tujuan">Tujuan perjalanan / rencana rute</label><textarea id="tujuan" name="tujuan" required placeholder="Contoh: Kotabumi – Bandar Lampung – PP"><?= oldCarter('tujuan') ?></textarea></div>
<div class="field wide"><label for="biaya">Estimasi biaya carter (Rp)</label><input id="biaya" name="total_biaya" type="number" min="1" required value="<?= oldCarter('total_biaya', '1200000') ?>">
<small class="hint">Standar harga 1 hari. Biaya menyesuaikan kesepakatan dengan admin.</small></div>
</div>
<div class="submit"><button type="submit" name="pesan_carter">Ajukan pemesanan carter <svg class="icon" aria-hidden="true"><use href="#arrow"/></svg></button></div>
</form>
</section>
</main>
<footer><div class="container footer-inner"><span>© <?= date('Y') ?> Shuttle Hiace</span><span>Sistem Informasi Manajemen Shuttle</span></div></footer>
</body>
</html>
