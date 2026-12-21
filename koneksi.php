
<?php
$koneksi = mysqli_connect(
    "localhost",
    "root",
    "",
    "perpustakaan_sederhana"
);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>

