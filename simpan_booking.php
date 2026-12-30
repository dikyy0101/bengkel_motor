<?php
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = mysqli_real_escape_string($conn, trim($_POST['nama']));
    $wa      = mysqli_real_escape_string($conn, trim($_POST['wa']));
    $motor   = mysqli_real_escape_string($conn, trim($_POST['motor']));
    $plat    = strtoupper(mysqli_real_escape_string($conn, trim($_POST['plat'])));
    $layanan = mysqli_real_escape_string($conn, trim($_POST['layanan']));
    $keluhan = mysqli_real_escape_string($conn, trim($_POST['keluhan']));
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $jam     = mysqli_real_escape_string($conn, $_POST['jam']);

    $layanan_id = "NULL";
    $cek_layanan = mysqli_query($conn, "SELECT id FROM layanan WHERE nama_layanan LIKE '%$layanan%' LIMIT 1");
    if ($row = mysqli_fetch_assoc($cek_layanan)) {
        $layanan_id = $row['id'];
    }

    $catatan = ($layanan_id === "NULL") ? "[$layanan] $keluhan" : $keluhan;

    $query = "INSERT INTO booking (nama_pemilik, no_wa, merk_tipe_motor, plat_nomor, layanan_id, keluhan, tanggal_booking, jam_booking, status)
              VALUES ('$nama', '$wa', '$motor', '$plat', $layanan_id, '$catatan', '$tanggal', '$jam', 'Menunggu')";

    if (mysqli_query($conn, $query)) {
        $nomorAdminWA = "6285794541277";
        $pesan = "Halo Admin *Garasi Mekanik Pro*, saya sudah *Booking Servis*:\n\n"
               . "*Nama:* $nama\n"
               . "*No. WA:* $wa\n"
               . "*Motor:* $motor ($plat)\n"
               . "*Layanan:* $layanan\n"
               . "*Keluhan:* " . ($keluhan ?: "-") . "\n"
               . "*Jadwal:* $tanggal pukul $jam WIB\n\n"
               . "Mohon konfirmasi. Terima kasih!";

        $urlWA = "https://wa.me/$nomorAdminWA?text=" . urlencode($pesan);

        echo "<script>
                alert('Booking berhasil disimpan! Anda akan diarahkan ke WhatsApp admin.');
                window.open('$urlWA', '_blank');
                window.location.href = 'index.html';
              </script>";
    } else {
        echo "<script>
                alert('Gagal menyimpan booking: " . mysqli_error($conn) . "');
                window.history.back();
              </script>";
    }
} else {
    header("Location: index.html");
}
?>