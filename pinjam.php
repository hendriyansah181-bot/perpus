<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id_buku'])) {
    header("Location: katalog.php");
    exit;
}

$id_buku = (int) $_POST['id_buku'];
$id_peminjam = (int) $_SESSION['id'];
$tanggal_pinjam = date('Y-m-d H:i:s');
$batas_kembali  = date('Y-m-d H:i:s', strtotime('+7 days'));

mysqli_begin_transaction($koneksi);

try {
    // 1. Kunci baris buku dengan SELECT ... FOR UPDATE
    $stmt_lock = mysqli_prepare($koneksi, "SELECT id FROM buku WHERE id = ? FOR UPDATE");
    if (!$stmt_lock) {
        throw new Exception("Gagal menyiapkan query lock buku.");
    }
    mysqli_stmt_bind_param($stmt_lock, "i", $id_buku);
    mysqli_stmt_execute($stmt_lock);
    $res_lock = mysqli_stmt_get_result($stmt_lock);
    if (mysqli_num_rows($res_lock) === 0) {
        throw new Exception("Eksemplar buku tidak ditemukan.");
    }
    mysqli_stmt_close($stmt_lock);

    // 2. Cek apakah masih ada pinjaman aktif (tanggal_kembali IS NULL)
    $stmt_cek = mysqli_prepare($koneksi, "SELECT id FROM peminjaman WHERE id_buku = ? AND tanggal_kembali IS NULL");
    if (!$stmt_cek) {
        throw new Exception("Gagal menyiapkan query cek pinjaman.");
    }
    mysqli_stmt_bind_param($stmt_cek, "i", $id_buku);
    mysqli_stmt_execute($stmt_cek);
    $res_cek = mysqli_stmt_get_result($stmt_cek);
    if (mysqli_num_rows($res_cek) > 0) {
        throw new Exception("Buku sedang dipinjam oleh pengguna lain.");
    }
    mysqli_stmt_close($stmt_cek);

    // 3. Simpan transaksi peminjaman dengan tanggal_kembali = NULL
    $stmt_ins = mysqli_prepare(
        $koneksi,
        "INSERT INTO peminjaman (id_buku, id_peminjam, tanggal_pinjam, batas_kembali, tanggal_kembali) VALUES (?, ?, ?, ?, NULL)"
    );
    if (!$stmt_ins) {
        throw new Exception("Gagal menyiapkan query insert peminjaman.");
    }
    mysqli_stmt_bind_param($stmt_ins, "iiss", $id_buku, $id_peminjam, $tanggal_pinjam, $batas_kembali);
    if (!mysqli_stmt_execute($stmt_ins)) {
        throw new Exception("Gagal menyimpan transaksi peminjaman.");
    }
    mysqli_stmt_close($stmt_ins);

    mysqli_commit($koneksi);
    header("Location: katalog.php?status=berhasil_pinjam");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($koneksi);
    header("Location: katalog.php?status=gagal&pesan=" . urlencode($e->getMessage()));
    exit;
}
?>