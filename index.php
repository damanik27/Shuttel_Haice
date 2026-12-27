<?php
require_once __DIR__ . '/koneksi.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function icon($name) {
    return '<svg class="icon" aria-hidden="true"><use href="#i-' . e($name) . '"></use></svg>';
}
$cities = ['Kotabumi', 'Tanjung Karang'];
$asal = is_string($_GET['asal'] ?? null) && in_array($_GET['asal'], $cities, true) ? $_GET['asal'] : '';
$tujuan = is_string($_GET['tujuan'] ?? null) && in_array($_GET['tujuan'], $cities, true) ? $_GET['tujuan'] : '';
$tanggal = is_string($_GET['tanggal'] ?? null) ? $_GET['tanggal'] : '';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $tanggal)) $tanggal = '';
$stmt = mysqli_prepare($conn, "SELECT jadwal.*, armada.nama_unit, armada.plat_nomor, armada.kapasitas_kursi,
    (SELECT COUNT(*) FROM detail_kursi WHERE detail_kursi.jadwal_id = jadwal.id) AS kursi_terisi
    FROM jadwal JOIN armada ON jadwal.armada_id = armada.id
    WHERE (? = '' OR jadwal.kota_asal = ?) AND (? = '' OR jadwal.kota_tujuan = ?)
    AND (? = '' OR jadwal.tanggal = ?) ORDER BY jadwal.tanggal ASC, jadwal.jam_berangkat ASC");
mysqli_stmt_bind_param($stmt, 'ssssss', $asal, $asal, $tujuan, $tujuan, $tanggal, $tanggal);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10243e">
    <title>Shuttle Hiace | Jadwal &amp; Pemesanan</title>
    

<link rel="stylesheet" href="public-layout.css?v=2">
</head>
<body class="page-home">
<svg class="symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="i-van" viewBox="0 0 24 24"><path d="M3 16V8a2 2 0 0 1 2-2h11l5 6v4h-3m-11 0H3m8 0h3M3 12h18M8 6v6m6-6v6"/><circle cx="9" cy="16" r="2"/><circle cx="16" cy="16" r="2"/></symbol>
    <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/></symbol>
    <symbol id="i-ticket" viewBox="0 0 24 24"><path d="M3 8V5h18v4a3 3 0 0 0 0 6v4H3v-4a3 3 0 0 0 0-6zM15 6v3m0 3v2m0 3v2"/></symbol>
    <symbol id="i-message" viewBox="0 0 24 24"><path d="M3 4h18v13H8l-5 4zM7 9h10m-10 4h7"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/></symbol>
    <symbol id="i-pin" viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></symbol>
    <symbol id="i-reset" viewBox="0 0 24 24"><path d="M3 11a9 9 0 1 1 3 8M3 4v7h7"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M4 12h15m-6-6 6 6-6 6"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
    <symbol id="i-seat" viewBox="0 0 24 24"><path d="M7 13V5a2 2 0 0 1 2-2h4a3 3 0 0 1 3 3v7M5 12v3a3 3 0 0 0 3 3h10a2 2 0 0 0 0-4h-7M8 18v3m9-3v3"/></symbol>
    <symbol id="i-route" viewBox="0 0 24 24"><circle cx="5" cy="6" r="2"/><circle cx="19" cy="18" r="2"/><path d="M7 6h9a4 4 0 0 1 0 8H8a2 2 0 0 0 0 4h9"/></symbol>
</svg>
<?php require __DIR__ . "/navbar.php"; ?>
<main>
    <section class="hero">
        <div class="container hero-inner">
            <div>
                <span class="kicker"><?= icon('route') ?> Shuttle antarkota</span>
                <h1>Kotabumi ↔<br>Tanjung Karang</h1>
                <p>Cari jadwal keberangkatan, pilih kursi, dan pesan perjalanan Hiace dengan mudah.</p>
            </div>
            <img class="hero-art" src="admin/asset/hero-hiace-transparent-original.png" alt="Toyota Hiace Premio untuk perjalanan shuttle" width="930" height="620" fetchpriority="high">
        </div>
    </section>
    <div class="container">
        <section class="search" aria-labelledby="search-title">
            <h2 class="search-title" id="search-title"><?= icon('search') ?> Cari jadwal perjalanan</h2>
            <form method="get" action="index.php" class="filters">
                <div class="field"><label for="asal"><?= icon('pin') ?> Kota asal</label>
                    <select id="asal" name="asal"><option value="">Semua kota asal</option>
                    <?php foreach ($cities as $city): ?><option value="<?= e($city) ?>" <?= $asal === $city ? 'selected' : '' ?>><?= e($city) ?></option><?php endforeach; ?></select>
                </div>
                <div class="field"><label for="tujuan"><?= icon('pin') ?> Kota tujuan</label>
                    <select id="tujuan" name="tujuan"><option value="">Semua kota tujuan</option>
                    <?php foreach (array_reverse($cities) as $city): ?><option value="<?= e($city) ?>" <?= $tujuan === $city ? 'selected' : '' ?>><?= e($city) ?></option><?php endforeach; ?></select>
                </div>
                <div class="field"><label for="tanggal"><?= icon('calendar') ?> Tanggal berangkat</label>
                    <input id="tanggal" type="date" name="tanggal" value="<?= e($tanggal) ?>">
                </div>
                <div class="actions"><button class="btn" type="submit"><?= icon('search') ?> Cari</button>
                    <a class="btn reset" href="index.php" title="Hapus filter" aria-label="Hapus filter"><?= icon('reset') ?></a></div>
            </form>
        </section>
        <section class="schedule" aria-labelledby="schedule-title">
            <div class="section-head"><div><h2 id="schedule-title">Jadwal keberangkatan</h2><p>Pilih perjalanan yang sesuai dengan kebutuhan Anda.</p></div>
                <span class="count"><?= mysqli_num_rows($result) ?> jadwal</span></div>
            <div class="cards">
            <?php while ($row = mysqli_fetch_assoc($result)):
                $remaining = max(0, (int)$row['kapasitas_kursi'] - (int)$row['kursi_terisi']); ?>
                <article class="card">
                    <div class="card-top"><span class="service <?= $row['jenis_layanan'] === 'Shuttle' ? 'premium' : '' ?>"><?= e($row['jenis_layanan']) ?></span>
                        <span class="unit"><?= icon('van') ?> <?= e($row['nama_unit']) ?></span></div>
                    <h3 class="route"><?= e($row['kota_asal']) ?> <?= icon('arrow') ?> <?= e($row['kota_tujuan']) ?></h3>
                    <div class="details">
                        <div class="detail"><?= icon('calendar') ?> <?= e(date('d M Y', strtotime($row['tanggal']))) ?></div>
                        <div class="detail"><?= icon('clock') ?> <strong><?= e(date('H:i', strtotime($row['jam_berangkat']))) ?> WIB</strong></div>
                        <div class="detail"><?= icon('seat') ?> <span>Sisa kursi: <strong class="<?= $remaining > 0 ? 'available' : 'full' ?>"><?= $remaining ?> / <?= (int)$row['kapasitas_kursi'] ?></strong></span></div>
                    </div>
                    <div class="card-bottom"><div><div class="price-label">Tarif / kursi</div><div class="price">Rp <?= number_format((float)$row['harga'], 0, ',', '.') ?></div></div>
                    <?php if ($remaining > 0): ?><a class="btn" href="pilih_kursi.php?id=<?= (int)$row['id'] ?>">Pilih kursi</a>
                    <?php else: ?><span class="btn disabled">Kursi penuh</span><?php endif; ?></div>
                </article>
            <?php endwhile; ?>
            <?php if (mysqli_num_rows($result) === 0): ?>
                <div class="empty"><?= icon('search') ?><h3>Jadwal belum ditemukan</h3>
                    <p>Coba pilih kota atau tanggal lain untuk melihat jadwal yang tersedia.</p>
                    <a class="btn" href="index.php">Lihat semua jadwal</a></div>
            <?php endif; ?>
            </div>
        </section>
    </div>
</main>
<footer><div class="container footer-inner"><span>© <?= date('Y') ?> Shuttle Hiace</span><span>Sistem Informasi Manajemen Shuttle</span></div></footer>
</body>
</html>
