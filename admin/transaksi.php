<?php
include "../config.php";
session_start();
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}


if (isset($_SESSION['pesan'])) {
    $pesan = $_SESSION['pesan'];
    unset($_SESSION['pesan']);
}

$pesan = "";

// ✅ Hapus semua transaksi dan reset AUTO_INCREMENT
if (isset($_GET['hapus_semua'])) {
    mysqli_query($conn, "TRUNCATE TABLE transaksi");
    $_SESSION['pesan'] = "🗑️ Semua transaksi berhasil dihapus dan ID telah di-reset mulai dari 1!";
    header("Location: transaksi.php");
    exit;
}


// ✅ Tambah transaksi baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $tanggal = $_POST['tanggal'];
    $id_barang = $_POST['id_barang'];
    $jumlah = (int)$_POST['jumlah'];

    // Ambil data barang untuk cek harga dan stok
    $barang = mysqli_query($conn, "SELECT * FROM barang WHERE id_barang = '$id_barang'");
    $data_barang = mysqli_fetch_assoc($barang);

    if ($data_barang) {
        $harga = $data_barang['harga'];
        $stok_sekarang = $data_barang['stock'];

        // Cek stok
        if ($jumlah > $stok_sekarang) {
            $pesan = "⚠️ Stok tidak mencukupi! Sisa stok: $stok_sekarang";
        } else {
            $total = $jumlah * $harga;
            $waktu = $_POST['waktu'];
            $tanggal_transaksi = "$tanggal $waktu";

            // Simpan transaksi
            $insert = "INSERT INTO transaksi (tanggal_transaksi, id_barang, jumlah, total_harga)
                       VALUES ('$tanggal_transaksi', '$id_barang', '$jumlah', '$total')";
            if (mysqli_query($conn, $insert)) {
                // Kurangi stok barang
                $stok_baru = $stok_sekarang - $jumlah;
                mysqli_query($conn, "UPDATE barang SET stock = '$stok_baru' WHERE id_barang = '$id_barang'");

                // Simpan pesan ke session agar bisa ditampilkan setelah redirect
                session_start();
                $_SESSION['pesan'] = "✅ Transaksi berhasil disimpan!";
                
                // Redirect untuk mencegah duplicate saat refresh
                header("Location: transaksi.php");
                exit;
            }
            else {
                $pesan = "❌ Gagal menyimpan transaksi: " . mysqli_error($conn);
            }
        }
    } else {
        $pesan = "❌ Barang tidak ditemukan!";
    }
    
}

// ✅ Ambil semua data barang untuk dropdown
$barang_result = mysqli_query($conn, "SELECT * FROM barang ORDER BY nama_barang ASC");

// ✅ Ambil semua transaksi
$transaksi_result = mysqli_query($conn, "
    SELECT t.*, b.nama_barang, b.harga
    FROM transaksi t
    LEFT JOIN barang b ON t.id_barang = b.id_barang
    ORDER BY t.id_transaksi DESC
");
// ==========================
// EXPORT EXCEL
// ==========================
if (isset($_GET['export'])) {

    // Ambil ulang data transaksi (karena $transaksi_result sudah dipakai di tampilan)
    $export = mysqli_query($conn, "
        SELECT t.*, b.nama_barang, b.harga
        FROM transaksi t
        LEFT JOIN barang b ON t.id_barang = b.id_barang
        ORDER BY t.id_transaksi DESC
    ");

    $filename = "data_transaksi_" . date('Y-m-d') . ".xls";

    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=\"$filename\"");

    echo "
    <table border='1'>
        <tr>
            <th>ID Transaksi</th>
            <th>Tanggal</th>
            <th>Nama Barang</th>
            <th>Jumlah</th>
            <th>Harga Satuan</th>
            <th>Total Harga</th>
        </tr>
    ";

    while ($row = mysqli_fetch_assoc($export)) {
        echo "
        <tr>
            <td>{$row['id_transaksi']}</td>
            <td>{$row['tanggal_transaksi']}</td>
            <td>{$row['nama_barang']}</td>
            <td>{$row['jumlah']}</td>
            <td>{$row['harga']}</td>
            <td>{$row['total_harga']}</td>
        </tr>
        ";
    }

    echo "</table>";
    exit;
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../node_modules\bootstrap-icons\font\bootstrap-icons.css">
    <base href="/sales-apps-2/">
</head>
<body>

    <header class="brand">
       <h1 class="text-center text-white p-4 fw-semibold">Toko Ibu Agus</h1>
   </header>

   <div class="container-fluid wrapper-dashboard">
    <section class="content">
        <div class="row">
            <div class="col-md-10 transaksi">
                <h1 class="p-4 fw-bold">Transaksi</h1>
                <form action="" method="POST">
                <input type="hidden" name="waktu" id="waktu">

                <div class="input-form input-transaksi px-4 d-flex">
                    <div class="tanggal">
                        <label for="tanggal" class="mb-2">Tanggal</label> <br>
                        <input type="date" name="tanggal" id="tanggal" required class="p-2" style="border:2px solid #073763">
                    </div>
                    <div class="id-barang">
                        <label for="id_barang" class="mb-2">Nama Barang</label> <br>
                        <select name="id_barang" id="id_barang" class="form-select" required
                        style="width:300px; height:40px; border:2px solid #073763">
                            <option value="">-- Pilih Barang --</option>
                            <?php while ($b = mysqli_fetch_assoc($barang_result)): ?>
                                <option value="<?= $b['id_barang'] ?>">
                                    <?= htmlspecialchars($b['nama_barang']) ?> (stok: <?= $b['stock'] ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="jumlah ms-3">
                        <label for="jumlah" class="mb-2">Jumlah</label> <br>
                        <input type="number" name="jumlah" id="jumlah" min="1" required style="border:2px solid #073763">
                    </div>
                </div>
                <div class="button-transaksi px-4 py-3 d-flex gap-2">
                    <button type="submit" name="tambah" class="btn btn-success">Tambah Transaksi</button>
                    <a href="admin/transaksi.php?hapus_semua=1" 
                    class="btn btn-danger"
                    onclick="return confirm('Yakin mau hapus SEMUA transaksi?')">
                        Hapus Semua Transaksi
                    </a>
                     <a href="admin/transaksi.php?export=1" 
                        class="btn btn-primary">
                        Export Excel
                    </a>
                </div>

            </form>

            <!-- Pesan -->
            <?php if (!empty($pesan)): ?>
                <div class="alert alert-info mx-4"><?= $pesan ?></div>
            <?php endif; ?>

                 <div class="tabel-transaksi px-4 py-3">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th scope="col">Id Transaksi</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Nama Barang</th>
                            <th scope="col">Jumlah</th>
                            <th scope="col">Harga Satuan</th>
                            <th scope="col">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($transaksi_result) > 0): ?>
                            <?php while ($t = mysqli_fetch_assoc($transaksi_result)): ?>
                                <tr>
                                    <td><?= $t['id_transaksi'] ?></td>
                                    <td><?= $t['tanggal_transaksi'] ?></td>
                                    <td><?= htmlspecialchars($t['nama_barang']) ?></td>
                                    <td><?= $t['jumlah'] ?></td>
                                    <td>Rp <?= number_format($t['harga'], 2, ',', '.') ?></td>
                                    <td>Rp <?= number_format($t['total_harga'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center">Belum ada transaksi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            </div>
            <div class="col-md-2 menu">
                <div class="row">
                    <ul class="d-flex flex-column align-items-center p-3">
                        <li class="mt-3 text-center">
                            <div class="user-img text-white"><i class="bi bi-person-circle fs-1"></i></div>
                            <h4 class="role text-white mt-2">Admin</h4>
                        </li>
                        <li class="d-flex mt-5 ms-4 gap-4 align-items-end">
                            <a href="admin/dashboard.php" class="text-white fs-5 fw-semibold d-flex align-items-center">Home</a>
                            <i class="bi bi-house-door text-white fs-4"></i>
                        </li>
                        <li class="d-flex mt-3 gap-4">
                            <a href="admin/transaksi.php" class="text-white fs-5 fw-semibold d-flex align-items-center">Transaksi</a>
                            <i class="bi bi-cash text-white fs-4"></i>
                        </li>
                    </ul>
                    <div class="btn-logout">
                         <a href="logout.php" class="btn btn-danger"
                            onclick="return confirm('Yakin mau logout?')">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
   </div>

   <script>
    document.querySelector("form").addEventListener("submit", function() {
        const now = new Date();
        const jam = now.toLocaleTimeString('en-GB', { hour12: false }); // Format HH:MM:SS
        document.getElementById("waktu").value = jam;
    });
    </script>


    <script src="../js/script.js"></script>
    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>