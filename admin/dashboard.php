<?php
include "../config.php";
session_start();



// Proteksi: cuma bisa diakses kalau sudah login
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}


// Ambil data statistik
$total_transaksi = 0;
$total_barang_terjual = 0;
$total_pendapatan = 0;

// Total transaksi
$q1 = mysqli_query($conn, "SELECT COUNT(*) AS total_transaksi FROM transaksi");
if ($q1 && $r1 = mysqli_fetch_assoc($q1)) {
    $total_transaksi = $r1['total_transaksi'];
}

// Total barang terjual
$q2 = mysqli_query($conn, "SELECT SUM(jumlah) AS total_jumlah FROM transaksi");
if ($q2 && $r2 = mysqli_fetch_assoc($q2)) {
    $total_barang_terjual = $r2['total_jumlah'] ?? 0;
}

// Total pendapatan
$q3 = mysqli_query($conn, "SELECT SUM(total_harga) AS total_pendapatan FROM transaksi");
if ($q3 && $r3 = mysqli_fetch_assoc($q3)) {
    $total_pendapatan = $r3['total_pendapatan'] ?? 0;
}

// Riwayat transaksi terakhir (5 transaksi)
$riwayat_result = mysqli_query($conn, "
    SELECT t.id_transaksi, t.tanggal_transaksi, b.nama_barang, t.jumlah, t.total_harga 
    FROM transaksi t
    LEFT JOIN barang b ON t.id_barang = b.id_barang
    ORDER BY t.id_transaksi DESC
    LIMIT 3
");

$chart_result = mysqli_query($conn, "
    SELECT b.nama_barang, SUM(t.jumlah) AS total_keluar
    FROM transaksi t
    LEFT JOIN barang b ON t.id_barang = b.id_barang
    GROUP BY t.id_barang
    ORDER BY total_keluar DESC
");

$nama_barang = [];
$total_keluar = [];

while ($row = mysqli_fetch_assoc($chart_result)) {
    $nama_barang[] = $row['nama_barang'];
    $total_keluar[] = $row['total_keluar'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../node_modules/bootstrap-icons/font/bootstrap-icons.css">
    <base href="/sales-apps-2/">
</head>
<body>
 
<header class="brand">
   <h1 class="text-center text-white p-4 fw-semibold">Warung Ibu Agus</h1>
</header>

<div class="container-fluid wrapper-dashboard">
<section class="content">
    <div class="row">
        <div class="col-md-10 statistik overflow-auto h-100">
            <ul class="d-flex justify-content-center mt-4 p-0 statistik-penjualan gap-3" style="list-style:none;">
                <li class="bg-primary text-white py-3 rounded-3 shadow-sm flex-fill">
                    <h3>Total Transaksi</h3>
                    <h4><?= $total_transaksi ?></h4>
                </li>
                <li class="bg-warning text-white py-3 rounded-3 shadow-sm flex-fill">
                    <h3>Barang Terjual</h3>
                    <h4><?= $total_barang_terjual ?></h4>
                </li>
                <li class="bg-success text-white py-3 rounded-3 shadow-sm flex-fill">
                    <h3>Pendapatan</h3>
                    <h4>Rp <?= number_format($total_pendapatan, 2, ',', '.') ?></h4>
                </li>
            </ul>

            <!-- Riwayat Transaksi Terakhir -->
            <div class="riwayat-transaksi mt-5 px-2">
                <h2 class="fw-bold mb-3" style="color: #073763;">Riwayat Transaksi Terakhir</h2>
                <table class="table table-striped table-hover">
                    <thead class="">
                        <tr>
                            <th>ID</th>
                            <th>Tanggal</th>
                            <th>Nama Barang</th>
                            <th>Jumlah</th>
                            <th>Total Harga</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($riwayat_result) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($riwayat_result)): ?>
                                <tr>
                                    <td><?= $row['id_transaksi'] ?></td>
                                    <td><?= $row['tanggal_transaksi'] ?></td>
                                    <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                    <td><?= $row['jumlah'] ?></td>
                                    <td>Rp <?= number_format($row['total_harga'], 2, ',', '.') ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="text-center">Belum ada transaksi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="px-2 py-3">
                <h3 class="fw-bold" style="color: #073763;">Grafik Transaksi Keluar</h3>
                <canvas id="chartTransaksi" style="max-height: 350px;"></canvas>
            </div>
        </div>

        

        <!-- Sidebar Menu -->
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
                       onclick="return confirm('Yakin mau logout, bro?')">Logout</a>
                </div>
            </div>
        </div>
    </div>
</section>
</div>

<script src="../js/popper.min.js"></script>
<script src="../js/bootstrap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ctx = document.getElementById('chartTransaksi');

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($nama_barang) ?>,
            datasets: [{
                label: 'Jumlah Keluar',
                data: <?= json_encode($total_keluar) ?>,
                borderWidth: 1
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>

</body>
</html>
