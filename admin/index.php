<?php
session_start();
if (empty($_SESSION['admin_logged'])) {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../koneksi.php';
if (empty($_SESSION['dashboard_csrf'])) {
    $_SESSION['dashboard_csrf'] = bin2hex(random_bytes(32));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $token = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    $id = (int)($_POST['id'] ?? 0);
    $aksi = is_string($_POST['aksi']) ? $_POST['aksi'] : '';
    if (!hash_equals($_SESSION['dashboard_csrf'], $token) || $id < 1 || !in_array($aksi, ['lunas', 'batal'], true)) {
        $_SESSION['dashboard_message'] = 'Permintaan tidak valid. Silakan coba lagi.';
    } else {
        try {
            mysqli_begin_transaction($conn);
            $stmt = mysqli_prepare($conn, "UPDATE pemesanan SET status_bayar = ? WHERE id = ? AND status_bayar = 'pending'");
            mysqli_stmt_bind_param($stmt, 'si', $aksi, $id);
            mysqli_stmt_execute($stmt);
            $changed = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            if ($changed && $aksi === 'batal') {
                mysqli_query($conn, "DELETE FROM detail_kursi WHERE pemesanan_id = $id");
            }
            mysqli_commit($conn);
            $_SESSION['dashboard_message'] = $changed ? 'Status pesanan berhasil diperbarui.' : 'Pesanan sudah diproses atau tidak ditemukan.';
        } catch (Throwable $err) {
            mysqli_rollback($conn);
            $_SESSION['dashboard_message'] = 'Status gagal diperbarui. Silakan coba lagi.';
        }
    }
    header('Location: index.php');
    exit;
}
$message = $_SESSION['dashboard_message'] ?? '';
unset($_SESSION['dashboard_message']);
$stats = mysqli_fetch_assoc(mysqli_query($conn, "SELECT
    ((SELECT COALESCE(SUM(total_bayar),0) FROM pemesanan WHERE status_bayar = 'lunas') +
     (SELECT COALESCE(SUM(total_biaya),0) FROM carter WHERE status_bayar = 'lunas')) AS omset,
    (SELECT COUNT(*) FROM pemesanan WHERE status_bayar = 'pending') AS pending,
    (SELECT COUNT(*) FROM detail_kursi) AS kursi"));
$result = mysqli_query($conn, "SELECT pemesanan.*, jadwal.kota_asal, jadwal.kota_tujuan, jadwal.tanggal,
    jadwal.jam_berangkat, jadwal.jenis_layanan, armada.nama_unit, users.nama, users.no_hp
    FROM pemesanan JOIN jadwal ON pemesanan.jadwal_id = jadwal.id
    JOIN armada ON jadwal.armada_id = armada.id JOIN users ON pemesanan.user_id = users.id
    ORDER BY pemesanan.id DESC");
$period = is_string($_GET['periode'] ?? null) ? $_GET['periode'] : 'harian';
if (!in_array($period, ['harian', 'mingguan', 'bulanan'], true)) $period = 'harian';
$dbToday = mysqli_fetch_assoc(mysqli_query($conn, "SELECT CURDATE() AS today"))['today'];
$today = new DateTimeImmutable($dbToday);
$monday = $today->modify('-' . ((int)$today->format('N') - 1) . ' days');
if ($period === 'bulanan') {
    $start = $today->modify('first day of this month')->modify('-11 months');
    $step = '+1 month';
    $length = 12;
} elseif ($period === 'mingguan') {
    $start = $monday->modify('-7 weeks');
    $step = '+1 week';
    $length = 8;
} else {
    $start = $today->modify('-6 days');
    $step = '+1 day';
    $length = 7;
}
$months = [1=>'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$chart = [];
for ($i = 0, $day = $start; $i < $length; $i++, $day = $day->modify($step)) {
    $key = $day->format('Y-m-d');
    $label = $period === 'bulanan'
        ? $months[(int)$day->format('n')] . ' ' . $day->format('y')
        : $day->format('d') . ' ' . $months[(int)$day->format('n')];
    $chart[$key] = ['label'=>$label, 'tiket'=>0, 'carter'=>0];
}
$from = $start->format('Y-m-d');
$until = $today->modify('+1 day')->format('Y-m-d');
$chartStmt = mysqli_prepare($conn, "SELECT DATE(created_at) AS hari, SUM(total_bayar) AS jumlah, 'tiket' AS jenis
    FROM pemesanan WHERE status_bayar = 'lunas' AND created_at >= ? AND created_at < ? GROUP BY DATE(created_at)
    UNION ALL
    SELECT DATE(created_at) AS hari, SUM(total_biaya) AS jumlah, 'carter' AS jenis
    FROM carter WHERE status_bayar = 'lunas' AND created_at >= ? AND created_at < ? GROUP BY DATE(created_at)");
mysqli_stmt_bind_param($chartStmt, 'ssss', $from, $until, $from, $until);
mysqli_stmt_execute($chartStmt);
$chartResult = mysqli_stmt_get_result($chartStmt);
while ($entry = mysqli_fetch_assoc($chartResult)) {
    $date = new DateTimeImmutable($entry['hari']);
    if ($period === 'bulanan') $date = $date->modify('first day of this month');
    if ($period === 'mingguan') $date = $date->modify('-' . ((int)$date->format('N') - 1) . ' days');
    $key = $date->format('Y-m-d');
    if (isset($chart[$key])) $chart[$key][$entry['jenis']] += max(0, (int)$entry['jumlah']);
}
mysqli_stmt_close($chartStmt);
$chartMax = 0;
$chartTotal = 0;
foreach ($chart as $bucket) {
    $amount = $bucket['tiket'] + $bucket['carter'];
    $chartMax = max($chartMax, $amount);
    $chartTotal += $amount;
}
$rawStep = max(1, $chartMax / 4);
$power = pow(10, floor(log10($rawStep)));
$ratio = $rawStep / $power;
$tickStep = ($ratio <= 1 ? 1 : ($ratio <= 2 ? 2 : ($ratio <= 5 ? 5 : 10))) * $power;
$chartScale = $tickStep * 4;
function chartRupiahShort($value) {
    if ($value >= 1000000000) return rtrim(rtrim(number_format($value / 1000000000, 1, ',', '.'), '0'), ',') . ' M';
    if ($value >= 1000000) return rtrim(rtrim(number_format($value / 1000000, 1, ',', '.'), '0'), ',') . ' jt';
    if ($value >= 1000) return rtrim(rtrim(number_format($value / 1000, 1, ',', '.'), '0'), ',') . ' rb';
    return number_format($value, 0, ',', '.');
}
function esc($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function dashIcon($name) {
    static $paths = [
        'van' => '<path d="M3 16V8a2 2 0 0 1 2-2h11l5 6v4h-4m-11 0H3m8 0h2M3 12h18M8 6v6m6-6v6"/><circle cx="8" cy="16" r="2"/><circle cx="16" cy="16" r="2"/>',
        'grid' => '<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="14" y="3" width="7" height="8" rx="2"/><rect x="3" y="14" width="8" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18"/>',
        'wallet' => '<rect x="3" y="5" width="18" height="15" rx="3"/><path d="M21 10h-6a3 3 0 0 0 0 6h6m-6-3h1"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v1"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'ticket' => '<path d="M3 8V5h18v4a3 3 0 0 0 0 6v4H3v-4a3 3 0 0 0 0-6zM15 6v3m0 3v2m0 3v2"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c5 5 5 13 0 18-5-5-5-13 0-18Z"/>',
        'out' => '<path d="M10 4H5v16h5m4-12 4 4-4 4m-6-4h10"/>',
        'download' => '<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>',
        'check' => '<path d="m4 12 5 5L20 6"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'arrow' => '<path d="M4 12h15m-6-6 6 6-6 6"/>'
    ];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Admin | Shuttle Hiace</title>
<style>
:root{--nav:#10243e;--ink:#17283e;--muted:#5e7086;--blue:#245fe4;--line:#dfe7f0;--bg:#f2f5fa}
*{box-sizing:border-box}body{margin:0;font-family:'Segoe UI',Arial,sans-serif;color:var(--ink);background:var(--bg);line-height:1.45}
a{color:inherit;text-decoration:none}button{font:inherit;cursor:pointer}a:focus-visible,button:focus-visible{outline:3px solid #70a5ff;outline-offset:3px}
.ico{width:20px;height:20px;flex-shrink:0;vertical-align:middle}
.layout{display:grid;grid-template-columns:242px minmax(0,1fr);min-height:100vh}
.sidebar{background:var(--nav);color:#d4e2f4;padding:25px 16px;display:flex;flex-direction:column;gap:24px}
.brand{display:flex;align-items:center;gap:11px;padding:0 8px;color:white;font-size:20px;font-weight:750;letter-spacing:-.6px}
.mark{display:grid;place-items:center;width:42px;height:42px;background:#2864e8;border-radius:13px}.mark .ico{width:26px;height:26px}
.brand small{display:block;font-size:11px;color:#adc5e4;letter-spacing:.5px;font-weight:600}
.nav-label{padding:0 12px;margin-bottom:9px;font-size:11px;letter-spacing:1.3px;text-transform:uppercase;color:#9db4d1;font-weight:700}
.nav-links{display:grid;gap:5px}
.nav-links a,.side-bottom a{display:flex;align-items:center;gap:11px;padding:11px 12px;border-radius:10px;font-size:14px;font-weight:600}
.nav-links a:hover,.side-bottom a:hover{background:#ffffff12;color:white}.nav-links .active{background:#285fce;color:white}
.side-bottom{margin-top:auto;display:grid;gap:4px;border-top:1px solid #ffffff26;padding-top:16px}
.main{min-width:0;padding:32px clamp(18px,3vw,46px) 48px}
.crumb{font-size:13px;color:var(--muted);margin-bottom:15px}.crumb strong{color:var(--blue)}
.heading{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:25px}
h1,h2,p{margin:0}h1{font-size:clamp(29px,3vw,40px);letter-spacing:-1.7px;line-height:1.15}
.heading p,.section-title p{font-size:15px;color:var(--muted);margin-top:6px}
.button{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:10px;padding:10px 15px;min-height:42px;font-weight:700;font-size:14px;background:var(--blue);color:white;white-space:nowrap}
.button:hover{filter:brightness(.94)}.button .ico{width:17px;height:17px}
.stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:28px}
.stat{background:white;border:1px solid var(--line);border-radius:17px;padding:19px;box-shadow:0 4px 15px #18365409;min-width:0}
.stat-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:12px;margin-bottom:13px;background:#e8f6ef;color:#08784c}
.stat.pending .stat-icon{background:#fff2d8;color:#936000}.stat.seats .stat-icon{background:#e8efff;color:#245fe4}
.stat-label{font-size:13px;font-weight:650;color:var(--muted)}.stat-value{font-size:clamp(21px,2.1vw,30px);font-weight:750;letter-spacing:-1px;overflow-wrap:anywhere;line-height:1.3;margin-top:3px}
.stat-note{font-size:12px;color:var(--muted);margin-top:3px}
.panel{background:white;border:1px solid var(--line);border-radius:18px;overflow:hidden;box-shadow:0 5px 18px #1836540b}
.section-title{padding:21px 22px;display:flex;justify-content:space-between;align-items:center;gap:12px}
.section-title h2{font-size:22px;letter-spacing:-.7px}.section-title p{font-size:13px}
.count{background:#e9f0ff;color:#2857aa;border-radius:20px;padding:5px 10px;font-size:12px;font-weight:700;white-space:nowrap}
.table-wrap{overflow-x:auto}table{border-collapse:collapse;width:100%;min-width:940px;text-align:left;font-size:13px}
th{background:#f5f8fc;color:#53667e;font-size:11px;text-transform:uppercase;letter-spacing:.55px;padding:12px 14px;border-block:1px solid var(--line)}
td{padding:15px 14px;border-bottom:1px solid #e8edf4;vertical-align:middle}th:first-child,td:first-child{padding-left:22px}tr:last-child td{border-bottom:0}
tbody tr:hover{background:#f9fbff}.code{font-weight:750;color:#2458c1}.strong{font-weight:700;color:var(--ink)}.minor{font-size:12px;color:var(--muted);margin-top:3px}
.money{font-weight:700;white-space:nowrap}.pill{display:inline-block;border-radius:20px;padding:4px 9px;font-size:11px;font-weight:750;white-space:nowrap}
.paid{background:#e0f5e9;color:#096540}.waiting{background:#fff0d1;color:#805200}.cancelled{background:#ffe5e5;color:#a22e36}
.proof{color:var(--blue);text-decoration:underline;font-weight:600;white-space:nowrap}
.actions{display:flex;gap:6px}.action{border:1px solid;border-radius:8px;padding:6px 9px;font-size:12px;font-weight:700;display:inline-flex;align-items:center;gap:4px;white-space:nowrap}
.action .ico{width:14px;height:14px}.accept{color:#096540;background:#e5f7ed;border-color:#b9e5cd}.reject{color:#a22e36;background:#fff0f0;border-color:#f0c5c5}
.notice{background:#e8f1ff;border:1px solid #c8daf7;color:#254f91;padding:12px 15px;border-radius:10px;margin-bottom:18px;font-size:14px}
.empty{text-align:center;padding:38px;color:var(--muted)}
@media(max-width:1050px){.layout{grid-template-columns:190px minmax(0,1fr)}.sidebar{padding:22px 10px}.brand{font-size:17px}.stats{gap:10px}.stat{padding:14px}}
@media(max-width:760px){.layout{display:block}.sidebar{padding:15px;gap:12px}.nav-label{display:none}.nav-links{display:flex;overflow-x:auto;gap:4px}.nav-links a,.side-bottom a{white-space:nowrap;padding:8px;font-size:12px;gap:5px}.nav-links .ico,.side-bottom .ico{width:16px;height:16px}.side-bottom{margin:0;padding:0;border:0;display:flex}.main{padding:22px 14px 35px}.stats{grid-template-columns:1fr;gap:9px}.stat{display:grid;grid-template-columns:42px 1fr;column-gap:13px;align-items:center}.stat-icon{grid-row:1/4;margin:0}.stat-value{font-size:23px;margin:0}.stat-note{margin:0}.section-title{padding:15px}.section-title h2{font-size:19px}}
.revenue-panel{background:#fff;border:1px solid var(--line);border-radius:18px;padding:21px 22px;margin-bottom:28px;box-shadow:0 5px 18px #1836540b;min-width:0}
.revenue-head{display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap}
.revenue-head h2{font-size:22px;letter-spacing:-.7px}
.revenue-head p,.revenue-note{color:var(--muted);font-size:13px;margin-top:4px}
.revenue-periods{display:flex;gap:4px;padding:4px;background:#eef3fa;border-radius:10px;flex-wrap:wrap}
.revenue-periods a{padding:6px 10px;border-radius:7px;color:#53667e;font-size:13px;font-weight:650}
.revenue-periods a[aria-current=page]{background:#fff;color:#2458c1;box-shadow:0 1px 4px #18365418}
.revenue-summary{display:flex;align-items:end;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:18px 0 20px}
.revenue-total{font-size:clamp(23px,2.5vw,31px);font-weight:750;letter-spacing:-1px;color:#214fae}
.revenue-legend{display:flex;gap:14px;flex-wrap:wrap;font-size:12px;color:var(--muted)}
.revenue-legend span{display:inline-flex;align-items:center;gap:6px}
.revenue-legend i{width:10px;height:10px;border-radius:3px;background:#2864e8}
.revenue-legend .charter-dot{background:#21a389}
.revenue-chart{display:grid;grid-template-columns:63px minmax(0,1fr);gap:8px;margin:8px 0 12px}
.revenue-axis{height:180px;position:relative;font-size:10px;color:var(--muted);text-align:right}
.revenue-axis span{position:absolute;right:0;transform:translateY(-50%);white-space:nowrap}
.revenue-scroll{overflow-x:auto;padding:5px 2px 0}
.revenue-bars{display:flex;gap:8px;position:relative;min-width:calc(var(--columns) * 46px);padding-top:0}
.revenue-bars:before{content:"";position:absolute;top:0;left:0;right:0;height:180px;background:repeating-linear-gradient(to bottom,#dfe7f0 0,#dfe7f0 1px,transparent 1px,transparent 45px);border-bottom:1px solid #dfe7f0;pointer-events:none}
.revenue-column{flex:1;min-width:0;text-align:center;position:relative}
.revenue-track{height:180px;display:flex;flex-direction:column-reverse;align-items:center;justify-content:flex-start}
.revenue-track span{display:block;width:min(70%,42px);flex-shrink:0}
.revenue-track .ticket-bar{background:#2864e8}
.revenue-track .charter-bar{background:#21a389;border-radius:5px 5px 0 0}
.revenue-track .ticket-bar:last-child{border-radius:5px 5px 0 0}
.revenue-label{display:block;margin-top:8px;font-size:11px;color:var(--muted);white-space:nowrap}
.revenue-data{margin-top:12px;color:var(--muted);font-size:13px}
.revenue-data summary{cursor:pointer;color:#2458c1;font-weight:650}
.revenue-data table{min-width:0;margin-top:10px;font-size:12px}
.revenue-empty{padding:28px 12px;text-align:center;background:#f5f8fc;border-radius:10px;color:var(--muted);font-size:14px}
@media(max-width:760px){.revenue-panel{padding:16px;margin-bottom:18px}.revenue-head h2{font-size:19px}.revenue-chart{grid-template-columns:48px minmax(0,1fr);gap:5px}}
</style>
</head>
<body>
<div class="sh-layout">
<?php require __DIR__ . "/admin-sidebar.php"; ?>
<main class="main sh-content">
    <div class="crumb">Panel Admin / <strong>Dashboard</strong></div>
    <header class="heading">
        <div><h1>Dashboard Admin</h1><p>Ringkasan pemesanan dan verifikasi pembayaran Shuttle Hiace.</p></div>
        <a class="button" href="export_excel.php"><?= dashIcon('download') ?> Export Excel</a>
    </header>
    <?php if ($message): ?><div class="notice" role="status"><?= esc($message) ?></div><?php endif; ?>
    <section class="stats" aria-label="Ringkasan">
        <article class="stat"><div class="stat-icon"><?= dashIcon('wallet') ?></div>
            <div class="stat-label">Total pendapatan</div><div class="stat-value">Rp <?= number_format((float)$stats['omset'], 0, ',', '.') ?></div>
            <div class="stat-note">Tiket &amp; carter lunas</div></article>
        <article class="stat pending"><div class="stat-icon"><?= dashIcon('clock') ?></div>
            <div class="stat-label">Menunggu konfirmasi</div><div class="stat-value"><?= (int)$stats['pending'] ?></div>
            <div class="stat-note">Transaksi pending</div></article>
        <article class="stat seats"><div class="stat-icon"><?= dashIcon('users') ?></div>
            <div class="stat-label">Kursi tercatat</div><div class="stat-value"><?= (int)$stats['kursi'] ?></div>
            <div class="stat-note">Total detail kursi</div></article>
    </section>
    <section class="revenue-panel" id="grafik-pendapatan" aria-labelledby="revenue-title">
        <div class="revenue-head">
            <div><h2 id="revenue-title">Grafik pendapatan</h2>
                <p>Pesanan lunas berdasarkan tanggal pemesanan.</p></div>
            <nav class="revenue-periods" aria-label="Periode grafik">
                <?php foreach (['harian'=>'Harian','mingguan'=>'Mingguan','bulanan'=>'Bulanan'] as $key=>$label): ?>
                    <a href="?periode=<?= $key ?>#grafik-pendapatan" <?= $period === $key ? 'aria-current="page"' : '' ?>><?= $label ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <div class="revenue-summary">
            <div><div class="stat-label">Total periode ini</div>
                <div class="revenue-total">Rp <?= number_format($chartTotal, 0, ',', '.') ?></div></div>
            <div class="revenue-legend"><span><i></i> Tiket</span><span><i class="charter-dot"></i> Carter</span></div>
        </div>
        <?php if ($chartMax > 0): ?>
            <div class="revenue-chart">
                <div class="revenue-axis" aria-hidden="true">
                    <?php for ($tick=0; $tick<=4; $tick++): ?>
                        <span style="top:<?= $tick * 25 ?>%"><?= esc(chartRupiahShort($chartScale * (4-$tick) / 4)) ?></span>
                    <?php endfor; ?>
                </div>
                <div class="revenue-scroll">
                    <div class="revenue-bars" style="--columns:<?= count($chart) ?>">
                        <?php foreach ($chart as $bucket): $amount = $bucket['tiket'] + $bucket['carter']; ?>
                            <div class="revenue-column" role="img" aria-label="<?= esc($bucket['label'] . ': Rp ' . number_format($amount, 0, ',', '.')) ?>"
                                 title="<?= esc($bucket['label'] . ' · Rp ' . number_format($amount, 0, ',', '.')) ?>">
                                <div class="revenue-track" aria-hidden="true">
                                    <span class="ticket-bar" style="height:<?= 100 * $bucket['tiket'] / $chartScale ?>%"></span>
                                    <span class="charter-bar" style="height:<?= 100 * $bucket['carter'] / $chartScale ?>%"></span>
                                </div>
                                <span class="revenue-label" aria-hidden="true"><?= esc($bucket['label']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="revenue-empty">Belum ada pendapatan lunas pada periode ini.</div>
        <?php endif; ?>
        <details class="revenue-data"><summary>Lihat rincian angka</summary>
            <table><thead><tr><th>Periode</th><th>Tiket</th><th>Carter</th></tr></thead><tbody>
            <?php foreach ($chart as $bucket): ?><tr><td><?= esc($bucket['label']) ?></td>
                <td>Rp <?= number_format($bucket['tiket'], 0, ',', '.') ?></td>
                <td>Rp <?= number_format($bucket['carter'], 0, ',', '.') ?></td></tr><?php endforeach; ?>
            </tbody></table>
        </details>
        <p class="revenue-note">
            <?= $period === 'harian' ? '7 hari terakhir' : ($period === 'mingguan' ? '8 minggu terakhir, mulai Senin' : '12 bulan terakhir') ?>.
            Nilai mengikuti tanggal pemesanan, bukan tanggal konfirmasi pembayaran.
        </p>
    </section>
    <section class="panel" aria-labelledby="manifest-title">
        <div class="section-title"><div><h2 id="manifest-title">Manifest &amp; transaksi</h2><p>Periksa detail pesanan dan bukti pembayaran.</p></div>
            <span class="count"><?= mysqli_num_rows($result) ?> pesanan</span></div>
        <div class="table-wrap" tabindex="0" aria-label="Tabel manifest, geser untuk melihat semua kolom">
        <table>
            <thead><tr><th>Booking</th><th>Penumpang</th><th>Rute &amp; jadwal</th><th>Armada</th><th>Total</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td class="code"><?= esc($row['kode_booking']) ?></td>
                    <td><div class="strong"><?= esc($row['nama']) ?></div><div class="minor"><?= esc($row['no_hp']) ?></div>
                        <div class="minor"><?= esc($row['titik_jemput']) ?></div></td>
                    <td><div class="strong"><?= esc($row['kota_asal']) ?> <?= dashIcon('arrow') ?> <?= esc($row['kota_tujuan']) ?></div>
                        <div class="minor"><?= esc(date('d M Y', strtotime($row['tanggal']))) ?> · <?= esc(date('H:i', strtotime($row['jam_berangkat']))) ?> WIB</div>
                        <div class="minor"><?= esc($row['jenis_layanan']) ?></div></td>
                    <td><?= esc($row['nama_unit']) ?></td>
                    <td class="money">Rp <?= number_format((float)$row['total_bayar'], 0, ',', '.') ?></td>
                    <td><?php if (!empty($row['bukti_bayar'])): ?><a class="proof" href="../uploads/<?= rawurlencode(basename($row['bukti_bayar'])) ?>" target="_blank" rel="noopener">Lihat foto</a>
                        <?php else: ?><span class="minor">Belum ada</span><?php endif; ?></td>
                    <td><?php $status = $row['status_bayar']; ?>
                        <span class="pill <?= $status === 'lunas' ? 'paid' : ($status === 'batal' ? 'cancelled' : 'waiting') ?>"><?= esc(ucfirst($status)) ?></span></td>
                    <td><?php if ($status === 'pending'): ?>
                        <form method="post" class="actions" onsubmit="return confirm(event.submitter && event.submitter.value === 'batal' ? 'Batalkan pesanan dan kosongkan kursi?' : 'Tandai pembayaran sebagai lunas?')">
                            <input type="hidden" name="csrf" value="<?= esc($_SESSION['dashboard_csrf']) ?>">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <button class="action accept" name="aksi" value="lunas"><?= dashIcon('check') ?> Lunas</button>
                            <button class="action reject" name="aksi" value="batal"><?= dashIcon('close') ?> Batal</button>
                        </form>
                        <?php else: ?><span class="minor">Selesai</span><?php endif; ?></td>
                </tr>
            <?php endwhile; ?>
            <?php if (mysqli_num_rows($result) === 0): ?><tr><td colspan="8" class="empty">Belum ada pemesanan tiket.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </section>
</main>
</div>
</body>
</html>
