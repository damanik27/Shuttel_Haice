<?php
include 'koneksi.php';

$jadwal_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$query_jadwal = "SELECT jadwal.*, armada.nama_unit, armada.plat_nomor, armada.kapasitas_kursi
                 FROM jadwal JOIN armada ON jadwal.armada_id = armada.id
                 WHERE jadwal.id = $jadwal_id";
$result_jadwal = mysqli_query($conn, $query_jadwal);
$jadwal = $result_jadwal ? mysqli_fetch_assoc($result_jadwal) : null;
if (!$jadwal) {
    header('Location: index.php');
    exit;
}

$result_kursi = mysqli_query($conn, "SELECT nomor_kursi FROM detail_kursi WHERE jadwal_id = $jadwal_id");
$kursi_terisi = [];
if ($result_kursi) {
    while ($row = mysqli_fetch_assoc($result_kursi)) {
        $kursi_terisi[] = (int) $row['nomor_kursi'];
    }
}
$kapasitas = max(0, (int) $jadwal['kapasitas_kursi']);
$harga = (int) $jadwal['harga'];
function kursiEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Urutan kursi mengikuti denah armada 15 kursi.
$barisKursi = [[2, 1], [5, 4, 3], [8, 7, 6], [11, 10, 9], [15, 14, 13, 12]];
if ($kapasitas > 15) {
    foreach (array_chunk(range(16, $kapasitas), 3) as $tambahan) {
        $barisKursi[] = array_reverse($tambahan);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Kursi - Shuttle Hiace</title>
    <link rel="stylesheet" href="public-layout.css">
    <style>
        .seat-page { width: min(1120px, calc(100% - 48px)); margin: 26px auto 44px; }
        .seat-intro { margin-bottom: 20px; }
        .seat-intro h1 { font-size: clamp(27px, 3.5vw, 38px); letter-spacing: -1.2px; line-height: 1.2; }
        .seat-intro p, .seat-muted { color: var(--muted); font-size: 14px; }
        .seat-intro p { margin-top: 5px; }
        .seat-back { display: inline-block; color: var(--blue); font-size: 14px; font-weight: 650; margin-bottom: 12px; }
        .seat-layout { display: grid; grid-template-columns: minmax(230px, .8fr) minmax(0, 1.65fr); gap: 20px; align-items: start; }
        .seat-panel { background: white; border: 1px solid var(--line); border-radius: 18px; padding: 22px; box-shadow: 0 5px 18px #1836540b; min-width: 0; }
        .seat-panel h2 { font-size: 21px; letter-spacing: -.5px; }
        .trip-route { font-size: 20px; font-weight: 750; line-height: 1.35; margin: 12px 0; }
        .trip-info { display: grid; gap: 12px; margin: 18px 0; }
        .trip-info div { display: grid; gap: 2px; }
        .trip-info dt { color: var(--muted); font-size: 12px; font-weight: 600; }
        .trip-info dd { margin: 0; font-size: 15px; font-weight: 650; overflow-wrap: anywhere; }
        .trip-price { border-top: 1px solid var(--line); padding-top: 14px; color: #2457bd; font-size: 21px; font-weight: 750; }
        .trip-price small { font-size: 13px; color: var(--muted); font-weight: 500; }
        .seat-legend { display: flex; flex-wrap: wrap; gap: 9px 16px; margin: 16px 0; font-size: 13px; color: var(--muted); }
        .seat-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .seat-dot { width: 15px; height: 15px; border-radius: 4px; border: 1px solid; }
        .dot-free { background: #e6f6ee; border-color: #369b70; }
        .dot-selected { background: #245fe4; border-color: #245fe4; }
        .dot-busy { background: #dce2ea; border-color: #a1adbc; }
        .seat-map { max-width: 390px; margin: 0 auto 18px; padding: 17px; border: 1px solid #d2deeb; border-radius: 30px 30px 18px 18px; background: #f5f8fc; }
        .map-end { text-align: center; color: var(--muted); font-size: 11px; font-weight: 700; letter-spacing: .7px; }
        .map-end.front { padding-bottom: 12px; border-bottom: 1px solid var(--line); }
        .map-end.rear { padding-top: 12px; border-top: 1px solid var(--line); }
        .map-row { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 9px; margin: 10px 0; }
        .map-row.front-row { grid-template-columns: repeat(2, minmax(0, 1fr)) 1.35fr; margin: 12px 0; }
        .map-row.back-row { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .seat-option { position: relative; min-width: 0; margin: 0; cursor: pointer; }
        .seat-option input { position: absolute; width: 1px; height: 1px; padding: 0; opacity: 0; }
        .seat-face, .driver-seat { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 55px; border-radius: 10px; }
        .seat-face { border: 1px solid #78b99a; background: #e6f6ee; color: #076644; font-size: 17px; font-weight: 750; }
        .seat-option:hover .seat-face { border-color: #238658; }
        .seat-option input:checked + .seat-face { background: var(--blue); border-color: var(--blue); color: white; }
        .seat-option input:focus-visible + .seat-face { outline: 3px solid #80aaff; outline-offset: 2px; }
        .seat-face.busy { border: 1px solid #c4ceda; background: #dce2ea; color: #5b6878; cursor: not-allowed; }
        .seat-face small, .driver-seat small { font-size: 10px; font-weight: 600; }
        .driver-seat { background: #fff0cf; color: #795000; font-size: 12px; font-weight: 700; }
        .driver-seat svg { width: 20px; height: 20px; }
        .seat-summary { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding: 14px; border-radius: 12px; background: #edf4ff; color: #214eaa; }
        .seat-summary strong { display: block; overflow-wrap: anywhere; }
        .seat-summary small { display: block; font-size: 12px; }
        .seat-total { font-size: 21px; font-weight: 750; }
        .seat-divider { border: 0; border-top: 1px solid var(--line); margin: 22px 0; }
        .booking-fields { display: grid; gap: 13px; margin: 14px 0 18px; }
        .booking-fields label { margin-bottom: 5px; }
        .seat-submit { width: 100%; }
        .seat-error { color: #a52e34; font-size: 14px; margin-top: 10px; }
        @media (min-width: 850px) { .trip-panel { position: sticky; top: 16px; } }
        @media (max-width: 760px) {
            .seat-page { width: calc(100% - 28px); margin-top: 18px; }
            .seat-layout { grid-template-columns: 1fr; gap: 12px; }
            .seat-panel { padding: 16px; }
            .trip-info { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 360px) {
            .seat-map { padding: 10px; }
            .map-row { gap: 5px; }
        }
    </style>
</head>
<body>
<?php include 'navbar.php'; ?>
<main class="seat-page">
    <div class="seat-intro">
        <h1>Pilih kursi perjalanan</h1>
        <p>Pilih kursi yang tersedia, lalu isi data pemesan untuk melanjutkan.</p>
    </div>
    <div class="seat-layout">
        <aside class="seat-panel trip-panel">
            <h2>Detail perjalanan</h2>
            <p class="trip-route"><?= kursiEscape($jadwal['kota_asal']) ?> → <?= kursiEscape($jadwal['kota_tujuan']) ?></p>
            <span class="service"><?= kursiEscape($jadwal['jenis_layanan']) ?></span>
            <dl class="trip-info">
                <div><dt>Tanggal</dt><dd><?= date('d M Y', strtotime($jadwal['tanggal'])) ?></dd></div>
                <div><dt>Jam berangkat</dt><dd><?= date('H:i', strtotime($jadwal['jam_berangkat'])) ?> WIB</dd></div>
                <div><dt>Armada</dt><dd><?= kursiEscape($jadwal['nama_unit']) ?></dd></div>
                <div><dt>Plat nomor</dt><dd><?= kursiEscape($jadwal['plat_nomor']) ?></dd></div>
            </dl>
            <div class="trip-price">Rp <?= number_format($harga, 0, ',', '.') ?> <small>/ kursi</small></div>
        </aside>
        <section class="seat-panel" aria-labelledby="seat-heading">
            <h2 id="seat-heading">Denah kursi</h2>
            <p class="seat-muted">Kapasitas <?= $kapasitas ?> kursi. Anda dapat memilih lebih dari satu kursi.</p>
            <div class="seat-legend" aria-label="Keterangan kursi">
                <span><i class="seat-dot dot-free"></i> Tersedia</span>
                <span><i class="seat-dot dot-selected"></i> Dipilih</span>
                <span><i class="seat-dot dot-busy"></i> Terisi</span>
            </div>
            <form id="booking-form" action="proses_pemesanan.php" method="POST">
                <input type="hidden" name="jadwal_id" value="<?= $jadwal_id ?>">
                <div class="seat-map">
                    <div class="map-end front">DEPAN · KABIN KEMUDI</div>
                    <?php foreach ($barisKursi as $index => $baris): ?>
                        <?php $nomorBaris = array_filter($baris, function ($n) use ($kapasitas) { return $n <= $kapasitas; }); ?>
                        <?php if (!$nomorBaris && $index !== 0) continue; ?>
                        <div class="map-row <?= $index === 0 ? 'front-row' : (count($nomorBaris) === 4 ? 'back-row' : '') ?>">
                            <?php foreach ($nomorBaris as $nomor): ?>
                                <?php if (in_array($nomor, $kursi_terisi, true)): ?>
                                    <div class="seat-face busy" aria-label="Kursi <?= $nomor ?> terisi"><?= $nomor ?><small>Terisi</small></div>
                                <?php else: ?>
                                    <label class="seat-option">
                                        <input type="checkbox" name="kursi[]" value="<?= $nomor ?>" aria-label="Kursi <?= $nomor ?>">
                                        <span class="seat-face"><?= $nomor ?><small>Tersedia</small></span>
                                    </label>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <?php if ($index === 0): ?>
                                <div class="driver-seat">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2"/><path d="M3 10h7m4 0h7m-9 4v7"/></svg>
                                    Sopir
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <div class="map-end rear">BELAKANG</div>
                </div>
                <div class="seat-summary" aria-live="polite">
                    <div><small>Kursi dipilih</small><strong id="selected-seats">Belum ada</strong></div>
                    <div><small>Total harga</small><strong class="seat-total" id="seat-total">Rp 0</strong></div>
                </div>
                <p id="seat-error" class="seat-error" role="alert" hidden>Pilih minimal satu kursi sebelum melanjutkan.</p>
                <hr class="seat-divider">
                <h2>Data pemesan</h2>
                <p class="seat-muted">Isi data yang dapat dihubungi oleh admin.</p>
                <div class="booking-fields">
                    <div>
                        <label for="nama">Nama lengkap</label>
                        <input id="nama" name="nama" type="text" autocomplete="name" required placeholder="Masukkan nama lengkap">
                    </div>
                    <div>
                        <label for="no_hp">Nomor WhatsApp / HP</label>
                        <input id="no_hp" name="no_hp" type="tel" autocomplete="tel" required placeholder="Contoh: 081234567890">
                    </div>
                    <div>
                        <label for="titik_jemput">Titik jemput / alamat</label>
                        <textarea id="titik_jemput" name="titik_jemput" rows="3" required placeholder="Masukkan alamat atau patokan penjemputan"></textarea>
                    </div>
                </div>
                <button type="submit" class="seat-submit">Lanjutkan pemesanan</button>
            </form>
        </section>
    </div>
</main>
<script>
const form = document.getElementById('booking-form');
const seats = Array.from(form.querySelectorAll('input[name="kursi[]"]'));
const selected = document.getElementById('selected-seats');
const total = document.getElementById('seat-total');
const error = document.getElementById('seat-error');
const price = <?= $harga ?>;
function updateSeats() {
    const numbers = seats.filter(seat => seat.checked).map(seat => Number(seat.value)).sort((a, b) => a - b);
    selected.textContent = numbers.length ? numbers.join(', ') + ' (' + numbers.length + ' kursi)' : 'Belum ada';
    total.textContent = 'Rp ' + (numbers.length * price).toLocaleString('id-ID');
    if (numbers.length) error.hidden = true;
    seats.forEach(seat => {
        seat.nextElementSibling.querySelector('small').textContent = seat.checked ? 'Dipilih' : 'Tersedia';
    });
}
seats.forEach(seat => seat.addEventListener('change', updateSeats));
form.addEventListener('submit', event => {
    if (!seats.some(seat => seat.checked)) {
        event.preventDefault();
        error.hidden = false;
        if (seats.length) seats[0].focus();
        else error.scrollIntoView({block: 'center'});
    }
});
updateSeats();
</script>
</body>
</html>
