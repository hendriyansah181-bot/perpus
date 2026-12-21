<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
include 'koneksi.php';

if (!isset($_SESSION['id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'peminjam') {
    header("Location: login.php");
    exit;
}

$id_peminjam = (int) $_SESSION['id'];
$nama_user = $_SESSION['nama'] ?? 'Peminjam';
$batas_hari_pinjam = 7; // Batas waktu peminjaman (ubah sesuai kebutuhan)

/**
 * Menghitung durasi peminjaman dan status waktu kembali.
 */
function hitungWaktuKembali($tanggalPinjam, $tanggalKembali, $batasHari = 7) {
    $tglPinjam = new DateTime($tanggalPinjam);
    $tglJatuhTempo = (clone $tglPinjam)->modify('+' . (int) $batasHari . ' days');

    if (empty($tanggalKembali)) {
        $sekarang = new DateTime();
        $durasiAktif = $tglPinjam->diff($sekarang);
        $durasiText = $durasiAktif->days . ' hari ' . $durasiAktif->h . ' jam';

        if ($sekarang > $tglJatuhTempo) {
            $hariTerlambat = $tglJatuhTempo->diff($sekarang)->days;
            $status = 'Sedang dipinjam (Lewat ' . $hariTerlambat . ' hari)';
        } else {
            $sisaHari = $sekarang->diff($tglJatuhTempo)->days;
            $status = 'Sedang dipinjam (Sisa ' . $sisaHari . ' hari)';
        }

        return [
            'waktu_kembali_tampil' => '-',
            'durasi_tampil'        => $durasiText,
            'status_tampil'        => $status,
        ];
    }

    $tglKembali = new DateTime($tanggalKembali);
    $durasiSelesai = $tglPinjam->diff($tglKembali);
    $durasiText = $durasiSelesai->days . ' hari ' . $durasiSelesai->h . ' jam';

    if ($tglKembali > $tglJatuhTempo) {
        $hariTerlambat = $tglJatuhTempo->diff($tglKembali)->days;
        $status = 'Dikembalikan (Terlambat ' . $hariTerlambat . ' hari)';
    } else {
        $status = 'Dikembalikan (Tepat waktu)';
    }

    return [
        'waktu_kembali_tampil' => $tglKembali->format('d-m-Y H:i'),
        'durasi_tampil'        => $durasiText,
        'status_tampil'        => $status,
    ];
}

// 1. Ambil daftar eksemplar buku yang sedang tersedia (tidak punya pinjaman aktif)
$buku = mysqli_query($koneksi, "
    SELECT b.id, b.judul, b.penulis
    FROM buku b
    WHERE NOT EXISTS (
        SELECT 1
        FROM peminjaman p
        WHERE p.id_buku = b.id
          AND p.tanggal_kembali IS NULL
    )
    ORDER BY b.id ASC
");

if (!$buku) {
    die("Query katalog gagal: " . mysqli_error($koneksi));
}

// 2. Ambil riwayat peminjaman milik peminjam yang sedang login
$stmt_riwayat = mysqli_prepare($koneksi, "
    SELECT
        p.id,
        b.judul,
        u.nama AS nama_peminjam,
        p.tanggal_pinjam,
        p.tanggal_kembali
    FROM peminjaman p
    JOIN buku b ON p.id_buku = b.id
    JOIN users u ON p.id_peminjam = u.id
    WHERE p.id_peminjam = ?
    ORDER BY p.id DESC
");

if (!$stmt_riwayat) {
    die("Query riwayat gagal: " . mysqli_error($koneksi));
}

mysqli_stmt_bind_param($stmt_riwayat, "i", $id_peminjam);
mysqli_stmt_execute($stmt_riwayat);
$res_riwayat = mysqli_stmt_get_result($stmt_riwayat);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Katalog Buku</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #111;
            background: #fff;
        }
        table {
            width: 100%;
            max-width: 960px;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 24px;
            font-size: 14px;
        }
        th, td {
            border: 1px solid #333;
            padding: 8px 10px;
            text-align: left;
        }
        button {
            padding: 5px 12px;
            background: #fff;
            border: 1px solid #333;
            cursor: pointer;
        }
        button:hover {
            background: #eee;
        }
        .notif {
            max-width: 940px;
            padding: 10px;
            border: 1px solid #333;
            margin-bottom: 16px;
        }
    </style>
</head>
<body>

    <h1>Katalog Buku Perpustakaan</h1>
    <p>Selamat datang, <?= htmlspecialchars($nama_user) ?></p>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'berhasil_pinjam'): ?>
        <div class="notif">Buku berhasil dipinjam.</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] === 'gagal'): ?>
        <div class="notif"><?= htmlspecialchars($_GET['pesan'] ?? 'Gagal meminjam buku.') ?></div>
    <?php endif; ?>

    <h3>Daftar Buku Tersedia</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Judul</th>
                <th>Penulis</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($buku) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($buku)): ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['judul']) ?></td>
                        <td><?= htmlspecialchars($row['penulis']) ?></td>
                        <td>
                            <form method="POST" action="pinjam.php" style="margin: 0;">
                                <input type="hidden" name="id_buku" value="<?= (int) $row['id'] ?>">
                                <button type="submit">Pinjam</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4" style="text-align: center;">Tidak ada buku yang tersedia saat ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <h3>Riwayat Peminjaman Saya</h3>
    <p>Batas peminjaman: <?= (int) $batas_hari_pinjam ?> hari sejak waktu pinjam.</p>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Judul Buku</th>
                <th>Peminjam</th>
                <th>Waktu Pinjam</th>
                <th>Waktu Kembali</th>
                <th>Lama Pinjam</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($res_riwayat && mysqli_num_rows($res_riwayat) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($res_riwayat)): ?>
                    <?php $hitung = hitungWaktuKembali($row['tanggal_pinjam'], $row['tanggal_kembali'], $batas_hari_pinjam); ?>
                    <tr>
                        <td><?= (int) $row['id'] ?></td>
                        <td><?= htmlspecialchars($row['judul']) ?></td>
                        <td><?= htmlspecialchars($row['nama_peminjam']) ?></td>
                        <td><?= htmlspecialchars(date('d-m-Y H:i', strtotime($row['tanggal_pinjam']))) ?></td>
                        <td><?= htmlspecialchars($hitung['waktu_kembali_tampil']) ?></td>
                        <td><?= htmlspecialchars($hitung['durasi_tampil']) ?></td>
                        <td><?= htmlspecialchars($hitung['status_tampil']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center;">Belum ada riwayat peminjaman.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>
<?php
mysqli_stmt_close($stmt_riwayat);
?>