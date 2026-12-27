<?php
require_once __DIR__ . '/koneksi.php';
$kode = is_string($_GET['kode'] ?? null) ? trim($_GET['kode']) : '';
$data = null;
$arr_kursi = [];
if ($kode !== '') {
    $stmt = mysqli_prepare($conn, "SELECT pemesanan.*, jadwal.kota_asal, jadwal.kota_tujuan,
        jadwal.tanggal, jadwal.jam_berangkat, jadwal.jenis_layanan, armada.nama_unit,
        armada.plat_nomor, users.nama, users.no_hp FROM pemesanan
        JOIN jadwal ON pemesanan.jadwal_id = jadwal.id
        JOIN armada ON jadwal.armada_id = armada.id
        JOIN users ON pemesanan.user_id = users.id WHERE pemesanan.kode_booking = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $kode);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    if ($data) {
        $id = (int)$data['id'];
        $seats = mysqli_query($conn, "SELECT nomor_kursi FROM detail_kursi WHERE pemesanan_id = $id");
        while ($seat = mysqli_fetch_assoc($seats)) $arr_kursi[] = $seat['nomor_kursi'];
    }
}
function ticketEsc($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cek Tiket | Shuttle Hiace</title>


<link rel="stylesheet" href="public-layout.css?v=2">
</head>
<body class="page-ticket">
<svg class="symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
<symbol id="ticket" viewBox="0 0 24 24"><path d="M3 8V5h18v4a3 3 0 0 0 0 6v4H3v-4a3 3 0 0 0 0-6zM15 6v3m0 3v2m0 3v2"/></symbol>
<symbol id="search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></symbol>
<symbol id="calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/></symbol>
<symbol id="arrow" viewBox="0 0 24 24"><path d="M4 12h15m-6-6 6 6-6 6"/></symbol>
</svg>
<?php require __DIR__ . "/navbar.php"; ?>
<section class="hero">
<div class="hero-icon"><svg class="icon" aria-hidden="true"><use href="#ticket"/></svg></div>
<h1>Cek tiket perjalanan</h1>
<p>Temukan detail perjalanan dan status pembayaran Anda dengan kode booking.</p>
</section>
<main>
<section class="search" aria-labelledby="search-title">
<h2 id="search-title">Cari tiket Anda</h2>
<p>Masukkan kode booking yang diterima saat memesan.</p>
<form method="get" action="cek_tiket.php">
<label for="kode">Kode booking</label>
<div class="form-row"><div class="input-wrap">
<svg class="icon" aria-hidden="true"><use href="#search"/></svg>
<input id="kode" name="kode" type="text" value="<?= ticketEsc($kode) ?>" placeholder="Contoh: SH-ABC123" required>
</div><button type="submit"><svg class="icon" aria-hidden="true"><use href="#search"/></svg> Cari tiket</button></div>
</form>
</section>
<?php if ($kode !== '' && !$data): ?>
<div class="notice" role="alert">Kode booking <strong><?= ticketEsc($kode) ?></strong> tidak ditemukan. Periksa kembali kode Anda.</div>
<?php endif; ?>
<?php if ($data):
    $status = $data['status_bayar'];
    $statusClass = $status === 'lunas' ? 'paid' : ($status === 'batal' ? 'cancelled' : '');
    $statusLabel = $status === 'lunas' ? 'Lunas' : ($status === 'batal' ? 'Dibatalkan' : 'Menunggu pembayaran');
?>
<section class="ticket" aria-labelledby="ticket-title">
<div class="ticket-head"><div><h2 id="ticket-title" class="eyeline">Kode booking</h2>
<div class="booking"><?= ticketEsc($data['kode_booking']) ?></div></div>
<span class="status <?= $statusClass ?>"><?= ticketEsc($statusLabel) ?></span></div>
<div class="ticket-body">
<div class="eyeline">Rute perjalanan</div>
<div class="route"><span class="city"><?= ticketEsc($data['kota_asal']) ?></span>
<span class="route-line"><svg class="icon" aria-hidden="true"><use href="#arrow"/></svg></span>
<span class="city"><?= ticketEsc($data['kota_tujuan']) ?></span></div>
<div class="details">
<div class="detail"><span class="eyeline">Jadwal</span><strong><?= ticketEsc(date('d M Y', strtotime($data['tanggal']))) ?> · <?= ticketEsc(date('H:i', strtotime($data['jam_berangkat']))) ?> WIB</strong></div>
<div class="detail"><span class="eyeline">Armada</span><strong><?= ticketEsc($data['nama_unit']) ?> · <?= ticketEsc($data['plat_nomor']) ?></strong></div>
<div class="detail"><span class="eyeline">Nama pemesan</span><strong><?= ticketEsc($data['nama']) ?></strong></div>
<div class="detail"><span class="eyeline">Nomor HP</span><strong><?= ticketEsc($data['no_hp']) ?></strong></div>
<div class="detail"><span class="eyeline">Titik jemput</span><strong><?= ticketEsc($data['titik_jemput']) ?></strong></div>
<div class="detail"><span class="eyeline">Nomor kursi</span><strong><?= ticketEsc(implode(', ', $arr_kursi) ?: '—') ?></strong></div>
</div>
<div class="total"><span>Total bayar</span><strong>Rp <?= number_format((float)$data['total_bayar'], 0, ',', '.') ?></strong></div>
</div>
</section>
<?php endif; ?>
</main>
<footer><div class="container footer-inner"><span>© <?= date('Y') ?> Shuttle Hiace</span><span>Sistem Informasi Manajemen Shuttle</span></div></footer>
</body>
</html>
