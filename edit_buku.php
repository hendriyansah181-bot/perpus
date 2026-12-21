
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'petugas') {
    header("Location: login.php");
    exit;
}

$id = (int) ($_GET['id'] ?? 0);

if ($id < 1) {
    die("ID buku tidak valid.");
}

// Mengambil data buku
$query = mysqli_prepare($koneksi,
    "SELECT * FROM buku WHERE id = ?"
);

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    die("Data buku tidak ditemukan.");
}

$error = "";

// Menyimpan perubahan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul = trim($_POST['judul']);
    $penulis = trim($_POST['penulis']);
    $stok = (int) $_POST['stok'];

    if ($judul === "" || $penulis === "" || $stok < 1) {
        $error = "Semua data harus diisi dan stok minimal 1.";
    } else {

        $update = mysqli_prepare($koneksi, "
            UPDATE buku
            SET judul = ?, penulis = ?, stok = ?
            WHERE id = ?
        ");

        mysqli_stmt_bind_param(
            $update,
            "ssii",
            $judul,
            $penulis,
            $stok,
            $id
        );

        if (mysqli_stmt_execute($update)) {
            header("Location: buku.php");
            exit;
        } else {
            $error = "Gagal mengubah data buku.";
        }

        mysqli_stmt_close($update);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit Buku</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: white;
    color: black;
    margin: 0;
    padding: 20px;
}

.container {
    width: 100%;
    max-width: 500px;
}

h1 {
    font-size: 24px;
}

label {
    display: block;
    margin-top: 15px;
    margin-bottom: 7px;
    font-size: 14px;
}

input {
    width: 100%;
    padding: 9px;
    box-sizing: border-box;
    border: 1px solid black;
    background: white;
    color: black;
}

button {
    margin-top: 20px;
    padding: 9px 20px;
    background: white;
    color: black;
    border: 1px solid black;
    cursor: pointer;
}

.error {
    padding: 10px;
    border: 1px solid black;
    margin-top: 10px;
}

a {
    display: block;
    margin-top: 20px;
    color: black;
}
</style>
</head>

<body>

<div class="container">

<h1>Edit Data Buku</h1>
<p>Ubah informasi buku perpustakaan.</p>

<?php if ($error !== ""): ?>
    <div class="error">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<form method="POST">

    <label>Judul Buku</label>
    <input type="text" name="judul"
        value="<?= htmlspecialchars($_POST['judul'] ?? $data['judul']) ?>"
        required>

    <label>Penulis</label>
    <input type="text" name="penulis"
        value="<?= htmlspecialchars($_POST['penulis'] ?? $data['penulis']) ?>"
        required>

    <label>Stok Buku</label>
    <input type="number" name="stok" min="1"
        value="<?= htmlspecialchars($_POST['stok'] ?? $data['stok']) ?>"
        required>

    <button type="submit">Simpan Perubahan</button>

</form>

<a href="buku.php">&larr; Kembali ke Data Buku</a>

</div>

</body>
</html>
