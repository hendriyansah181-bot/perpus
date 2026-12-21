<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'petugas') {
    header("Location: login.php");
    exit;
}

$pesan = "";
$error = "";

// Proses pengembalian
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_peminjaman'])) {
    $id_peminjaman = (int) $_POST['id_peminjaman'];
    $tanggal_kembali = $_POST['tanggal_kembali'] ?? date('Y-m-d');

    // Ambil pinjaman aktif untuk validasi tanggal_pinjam
    $stmt_cek = mysqli_prepare($koneksi, "SELECT tanggal_pinjam FROM peminjaman WHERE id = ? AND tanggal_kembali IS NULL");
    mysqli_stmt_bind_param($stmt_cek, "i", $id_peminjaman);
    mysqli_stmt_execute($stmt_cek);
    $pinjam = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));
    mysqli_stmt_close($stmt_cek);

    if (!$pinjam) {
        $error = "Transaksi pinjaman aktif tidak ditemukan.";
    } elseif ($tanggal_kembali < $pinjam['tanggal_pinjam']) {
        $error = "Tanggal kembali harus sama dengan atau sesudah tanggal pinjam (" . $pinjam['tanggal_pinjam'] . ").";
    } else {
        $stmt_up = mysqli_prepare($koneksi, "UPDATE peminjaman SET tanggal_kembali = ? WHERE id = ? AND tanggal_kembali IS NULL");
        mysqli_stmt_bind_param($stmt_up, "si", $tanggal_kembali, $id_peminjaman);
        if (mysqli_stmt_execute($stmt_up)) {
            $pesan = "Pengembalian berhasil dicatat. Buku tersedia kembali.";
        } else {
            $error = "Gagal mencatat pengembalian.";
        }
        mysqli_stmt_close($stmt_up);
    }
}

// Daftar semua pinjaman yang masih aktif
$sql_aktif = "
    SELECT p.id, b.id AS id_buku, b.judul, u.nama AS nama_peminjam, p.tanggal_pinjam
    FROM peminjaman p
    JOIN buku b ON p.id_buku = b.id
    JOIN users u ON p.id_peminjam = u.id
    WHERE p.tanggal_kembali IS NULL
    ORDER BY p.tanggal_pinjam ASC
";
$res_aktif = mysqli_query($koneksi, $sql_aktif);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Pencatatan Pengembalian</title>
<style>
body { font-family: Arial, sans-serif; padding: 20px; }
table { width: 100%; max-width: 800px; border-collapse: collapse; margin-top: 15px; font-size: 14px; }
th, td { border: 1px solid black; padding: 8px; text-align: left; }
input[type="date"] { padding: 4px; border: 1px solid black; }
button { padding: 5px 10px; background: white; border: 1px solid black; cursor: pointer; }
.box { padding: 10px; border: 1px solid black; max-width: 780px; margin-bottom: 10px; }
</style>
</head>
<body>
    <h1>Pencatatan Pengembalian Buku</h1>
    <p><a href="buku.php">&larr; Kembali ke Kelola Buku</a></p>

    <?php if ($pesan !== ""): ?><div class="box"><?= htmlspecialchars($pesan) ?></div><?php endif; ?>
    <?php if ($error !== ""): ?><div class="box"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID Pinjam</th>
                <th>ID Buku</th>
                <th>Judul Buku</th>
                <th>Peminjam</th>
                <th>Tanggal Pinjam</th>
                <th>Tanggal Kembali & Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($res_aktif && mysqli_num_rows($res_aktif) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($res_aktif)): ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= (int) $row['id_buku'] ?></td>
                        <td><?= htmlspecialchars($row['judul']) ?></td>
                        <td><?= htmlspecialchars($row['nama_peminjam']) ?></td>
                        <td><?= htmlspecialchars($row['tanggal_pinjam']) ?></td>
                        <td>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="id_peminjaman" value="<?= (int) $row['id'] ?>">
                                <input type="date" name="tanggal_kembali" value="<?= date('Y-m-d') ?>" min="<?= htmlspecialchars($row['tanggal_pinjam']) ?>" required>
                                <button type="submit">Kembalikan</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" style="text-align:center;">Tidak ada peminjaman yang sedang aktif.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>