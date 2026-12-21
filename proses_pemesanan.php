<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $jadwal_id    = intval($_POST['jadwal_id']);
    $nama         = mysqli_real_escape_string($conn, $_POST['nama']);
    $no_hp        = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $titik_jemput = mysqli_real_escape_string($conn, $_POST['titik_jemput']);
    $kursi_pilihan = isset($_POST['kursi']) ? $_POST['kursi'] : [];

    // Validasi apakah kursi dipilih
    if (empty($kursi_pilihan)) {
        echo "<script>alert('Silakan pilih minimal 1 kursi!'); window.history.back();</script>";
        exit;
    }

    // Ambil harga jadwal
    $q_jadwal = mysqli_query($conn, "SELECT harga FROM jadwal WHERE id = $jadwal_id");
    $d_jadwal = mysqli_fetch_assoc($q_jadwal);
    $harga_satuan = $d_jadwal['harga'];

    // Hitung total bayar berdasarkan jumlah kursi yang dipilih
    $jumlah_kursi = count($kursi_pilihan);
    $total_bayar  = $harga_satuan * $jumlah_kursi;

    // 1. Simpan atau cari data user (Penumping umum)
    // Cek apakah email/no_hp sudah ada di tabel users, jika belum buat akun otomatis
    $q_user = mysqli_query($conn, "SELECT id FROM users WHERE no_hp = '$no_hp'");
    if (mysqli_num_rows($q_user) > 0) {
        $d_user = mysqli_fetch_assoc($q_user);
        $user_id = $d_user['id'];
    } else {
        $email_dummy = strtolower(str_replace(' ', '', $nama)) . rand(100,999) . '@shuttle.com';
        $pass_dummy  = md5('123456');
        mysqli_query($conn, "INSERT INTO users (nama, no_hp, email, password, role) VALUES ('$nama', '$no_hp', '$email_dummy', '$pass_dummy', 'penumpang')");
        $user_id = mysqli_insert_id($conn);
    }

    // 2. Buat Kode Booking Unik
    $kode_booking = 'SH-' . strtoupper(substr(md5(uniqid()), 0, 6));

    // 3. Simpan ke tabel pemesanan
    $query_pemesanan = "INSERT INTO pemesanan (kode_booking, user_id, jadwal_id, titik_jemput, titik_antar, total_bayar, status_bayar) 
                        VALUES ('$kode_booking', $user_id, $jadwal_id, '$titik_jemput', 'Pool / Tujuan Akhir', $total_bayar, 'pending')";
    
    if (mysqli_query($conn, $query_pemesanan)) {
        $pemesanan_id = mysqli_insert_id($conn);

        // 4. Simpan nomor-nomor kursi yang dipesan ke tabel detail_kursi
        foreach ($kursi_pilihan as $no_kursi) {
            $no_kursi = intval($no_kursi);
            // Insert satu per satu; jika ada bentrok unique key, berarti keduluan orang lain
            $insert_kursi = mysqli_query($conn, "INSERT INTO detail_kursi (pemesanan_id, jadwal_id, nomor_kursi) VALUES ($pemesanan_id, $jadwal_id, $no_kursi)");
            
            if (!$insert_kursi) {
                // Jika kursi sudah terlanjur diambil orang lain saat diklik
                mysqli_query($conn, "DELETE FROM pemesanan WHERE id = $pemesanan_id");
                echo "<script>alert('Maaf, salah satu kursi yang Anda pilih (Kursi No. $no_kursi) baru saja dipesan oleh orang lain. Silakan pilih ulang!'); window.location='pilih_kursi.php?id=$jadwal_id';</script>";
                exit;
            }
        }

        // Jika sukses semua, arahkan ke halaman sukses / tiket
        header("location: sukses.php?kode=$kode_booking");
        exit;

    } else {
        echo "<script>alert('Terjadi kesalahan sistem. Gagal memproses pemesanan.'); window.history.back();</script>";
    }
}
?>