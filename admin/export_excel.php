<?php
include '../koneksi.php';

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Shuttle_Hiace_" . date('Y-m-d') . ".xls");

$query = "SELECT pemesanan.*, jadwal.kota_asal, jadwal.kota_tujuan, jadwal.tanggal, jadwal.jam_berangkat, jadwal.jenis_layanan,
          armada.nama_unit, users.nama, users.no_hp
          FROM pemesanan
          JOIN jadwal ON pemesanan.jadwal_id = jadwal.id
          JOIN armada ON jadwal.armada_id = armada.id
          JOIN users ON pemesanan.user_id = users.id
          ORDER BY pemesanan.id DESC";
$result = mysqli_query($conn, $query);
?>

<h3>Laporan Data Pemesanan Shuttle Hiace Kotabumi - Tanjung Karang</h3>
<table border="1">
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Nama Penumpang</th>
            <th>No HP</th>
            <th>Layanan</th>
            <th>Rute</th>
            <th>Tanggal & Jam</th>
            <th>Armada</th>
            <th>Titik Jemput</th>
            <th>Total Bayar</th>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php $no = 1; while ($row = mysqli_fetch_assoc($result)) { ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= $row['kode_booking']; ?></td>
                <td><?= $row['nama']; ?></td>
                <td>'<?= $row['no_hp']; ?></td>
                <td><?= $row['jenis_layanan']; ?></td>
                <td><?= $row['kota_asal']; ?> - <?= $row['kota_tujuan']; ?></td>
                <td><?= $row['tanggal']; ?> <?= $row['jam_berangkat']; ?></td>
                <td><?= $row['nama_unit']; ?></td>
                <td><?= $row['titik_jemput']; ?></td>
                <td><?= $row['total_bayar']; ?></td>
                <td><?= strtoupper($row['status_bayar']); ?></td>
            </tr>
        <?php } ?>
    </tbody>
</table>