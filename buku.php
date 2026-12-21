
<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'petugas') {
    header("Location: login.php");
    exit;
}

$pesan = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul = trim($_POST['judul']);
    $penulis = trim($_POST['penulis']);
    $stok = (int) $_POST['stok'];
    $id_petugas = (int) $_SESSION['id'];

    if ($judul === "" || $penulis === "" || $stok < 1) {
        $error = "Semua data harus diisi dan stok minimal 1.";
    } else {

        $query = mysqli_prepare($koneksi, "
            INSERT INTO buku (judul, penulis, stok, id_petugas)
            VALUES (?, ?, ?, ?)
        ");

        if (!$query) {
            $error = "Gagal menyiapkan query: " . mysqli_error($koneksi);
        } else {
            mysqli_stmt_bind_param(
                $query,
                "ssii",
                $judul,
                $penulis,
                $stok,
                $id_petugas
            );

            if (mysqli_stmt_execute($query)) {
                $pesan = "Buku berhasil ditambahkan!";
            } else {
                $error = "Gagal menambahkan buku: " .
                         mysqli_stmt_error($query);
            }

            mysqli_stmt_close($query);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tambah Buku</title>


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
    margin: 0;
    padding: 0;
}

h1 {
    font-size: 24px;
    margin-bottom: 10px;
}

p {
    font-size: 14px;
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
    border-radius: 0;
    background: white;
    color: black;
}

button {
    margin-top: 20px;
    padding: 9px 20px;
    background: white;
    color: black;
    border: 1px solid black;
    border-radius: 0;
    cursor: pointer;
}

button:hover {
    background: #eeeeee;
}

.pesan, .error {
    padding: 10px;
    border: 1px solid black;
    color: black;
    background: white;
    margin-top: 10px;
}

a {
    display: block;
    margin-top: 20px;
    color: black;
    text-decoration: underline;
}
</style>

</head>

<body>

<div class="container">

<h1>Tambah Buku</h1>
<p>Masukkan data buku baru ke perpustakaan.</p>

<?php if ($pesan != ""): ?>
    <div class="pesan">
        <?= htmlspecialchars($pesan) ?>
    </div>
<?php endif; ?>

<?php if ($error != ""): ?>
    <div class="error">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>


<form method="POST">

    <label>Judul Buku</label>
    <input
        type="text"
        name="judul"
        placeholder="Masukkan judul buku"
        value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>"
        required
    >

    <label>Penulis</label>
    <input
        type="text"
        name="penulis"
        placeholder="Masukkan nama penulis"
        value="<?= htmlspecialchars($_POST['penulis'] ?? '') ?>"
        required
    >

    <label>Stok Buku</label>
    <input
        type="number"
        name="stok"
        min="1"
        placeholder="Masukkan jumlah stok"
        value="<?= htmlspecialchars($_POST['stok'] ?? '') ?>"
        required
    >

    <button type="submit">Simpan Buku</button>

</form>

<a href="buku.php">&larr; Kembali ke Data Buku</a>




</div>

</body>
</html>
