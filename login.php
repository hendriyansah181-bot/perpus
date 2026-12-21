
<?php
session_start();
include 'koneksi.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT id, nama, username, password, role
         FROM users WHERE username = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user) {

        // Mendukung password lama dan password yang sudah di-hash
        $valid = password_verify($password, $user['password'])
            || hash_equals((string)$user['password'], $password);

        if ($valid) {

            // Ubah password lama menjadi hash
            if (!password_verify($password, $user['password'])) {
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $update = mysqli_prepare(
                    $koneksi,
                    "UPDATE users SET password = ? WHERE id = ?"
                );

                mysqli_stmt_bind_param(
                    $update, "si", $hash, $user['id']
                );

                mysqli_stmt_execute($update);
            }

            session_regenerate_id(true);

            $_SESSION['id'] = $user['id'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'petugas') {
                header("Location: index.php");
                exit;
            }

            if ($user['role'] === 'peminjam') {
                header("Location: katalog.php");
                exit;
            }

            $error = "Role pengguna tidak dikenali.";

        } else {
            $error = "Password salah!";
        }

    } else {
        $error = "Username tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Login Perpustakaan</title>

<style>
body {
    margin: 0;
    font-family: Arial;
    background: #edf2f7;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}

.login {
    background: white;
    width: 350px;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px #ccc;
}

h2 {
    color: #17365d;
    text-align: center;
}

input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    box-sizing: border-box;
}

button {
    width: 100%;
    padding: 12px;
    background: #17365d;
    color: white;
    border: none;
    cursor: pointer;
    border-radius: 5px;
}

.error {
    color: red;
    text-align: center;
}
</style>
</head>

<body>

<div class="login">
    <h2>LOGIN PERPUSTAKAAN</h2>
    <p style="text-align:center">
        Silakan masuk ke akun Anda
    </p>

    <?php if ($error): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">
        <input
            type="text"
            name="username"
            placeholder="Username"
            required
        >

        <input
            type="password"
            name="password"
            placeholder="Password"
            required
        >

        <button type="submit">MASUK</button>
    </form>
</div>

</body>
</html>
