<?php
session_start();

if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../login.php");
    exit;
}

include "../config.php";

$pesan = "";
$editData = null;

// ✅ Tambah data baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    $nama_barang  = $_POST['nama_barang'];
    $stok_barang  = $_POST['stok_barang'];
    $harga_satuan = $_POST['harga_satuan'];

    if (!empty($nama_barang) && !empty($stok_barang) && !empty($harga_satuan)) {
        // Cek duplikat
        $cek = mysqli_query($conn, "SELECT * FROM barang WHERE nama_barang='$nama_barang'");
        if (mysqli_num_rows($cek) > 0) {
            $pesan = "⚠️ Barang '$nama_barang' sudah ada!";
        } else {
            $query = "INSERT INTO barang (nama_barang, stock, harga)
                      VALUES ('$nama_barang', '$stok_barang', '$harga_satuan')";
            if (mysqli_query($conn, $query)) {
                $pesan = "✅ Data berhasil ditambah!";
            } else {
                $pesan = "❌ Gagal tambah data: " . mysqli_error($conn);
            }
        }
    } else {
        $pesan = "⚠️ Semua kolom wajib diisi!";
    }
}

// ✅ Hapus data
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    mysqli_query($conn, "DELETE FROM barang WHERE id_barang=$id");
    header("Location: data-barang.php?msg=deleted");
    exit;
}

// ✅ Ambil data untuk edit
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $editQuery = mysqli_query($conn, "SELECT * FROM barang WHERE id_barang=$id");
    $editData = mysqli_fetch_assoc($editQuery);
}

// ✅ Update data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $id_barang   = $_POST['id_barang'];
    $nama_barang = $_POST['nama_barang'];
    $stok_barang = $_POST['stok_barang'];
    $harga_satuan = $_POST['harga_satuan'];

    $update = "UPDATE barang 
               SET nama_barang='$nama_barang', stock='$stok_barang', harga='$harga_satuan'
               WHERE id_barang='$id_barang'";
    if (mysqli_query($conn, $update)) {
        header("Location: data-barang.php?msg=updated");
        exit;
    } else {
        $pesan = "❌ Gagal update: " . mysqli_error($conn);
    }
}

// ✅ Ambil semua data untuk ditampilkan
$hasil_cari = "";

if (isset($_GET['search']) && $_GET['search'] !== "") {
    $keyword = mysqli_real_escape_string($conn, $_GET['search']);

    // Query pencarian
    $result = mysqli_query($conn, "
        SELECT * FROM barang 
        WHERE nama_barang LIKE '%$keyword%' 
        ORDER BY id_barang DESC
    ");

    $hasil_cari = "Hasil pencarian untuk: <b>$keyword</b>";

} else {
    // Default (tanpa pencarian)
    $result = mysqli_query($conn, "SELECT * FROM barang ORDER BY id_barang DESC");
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Barang</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../node_modules\bootstrap-icons\font\bootstrap-icons.css">
    <base href="/sales-apps-2/">
</head>
<body>

    <header class="brand">
       <h1 class="text-center text-white p-4 fw-semibold">Warung Ibu Agus</h1>
   </header>
   <div class="container-fluid wrapper-dashboard">
        <section class="content">
            <div class="row">
                <div class="col-md-10 data-barang overflow-auto h-100">
                    <div class="title-page d-flex justify-content-between align-items-center">
                        <h1 class="p-4 fw-bold">Data Barang</h1>
                        <div class="search-bar px-4">
                            <form action="" method="GET" class="d-flex gap-2">
                                <input type="search" name="search" id="search_product" 
                                    class="rounded-2 p-2 border-2 border-black" placeholder="Cari Barang" 
                                    value="<?= isset($_GET['search']) ? $_GET['search'] : '' ?>">
                                <button type="submit" class="rounded-2 btn border-2 border-black">
                                    <i class="bi bi-search"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <form action="" method="POST">
                        <input type="hidden" name="id_barang" value="<?= $editData['id_barang'] ?? '' ?>">
                        <div class="input-form input-dataBarang px-4 d-flex">
                            <div class="nama_barang">
                                <label for="nama_barang" class="mb-2">Nama Barang</label> <br>
                                <input type="text" name="nama_barang" id="nama_barang" 
                                    value="<?= $editData['nama_barang'] ?? '' ?>">
                            </div>
                            <div class="Stok">
                                <label for="stok_barang" class="mb-2">Stok</label> <br>
                                <input type="text" name="stok_barang" id="stok_barang" 
                                    value="<?= $editData['stock'] ?? '' ?>">
                            </div>
                            <div class="hargaSatuan">
                                <label for="harga_satuan" class="mb-2">Harga Satuan</label> <br>
                                <input type="text" name="harga_satuan" id="harga_satuan"
                                    value="<?= $editData['harga'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="tambahData-barang px-4 py-3">
                            <?php if ($editData): ?>
                                <button type="submit" name="update" class="btn btn-success">Update Barang</button>
                                <a href="staff-toko/data-barang.php" class="btn btn-secondary">Batal</a>
                            <?php else: ?>
                                <button type="submit" name="tambah" class="btn btn-success">Tambah Data Barang</button>
                            <?php endif; ?>
                        </div>
                    </form>

                    <div class="tabel-dataBarang px-4 py-3">
                        <table class="table ">
                            <thead>
                                <tr>
                                    <th scope="col">Id Barang</th>
                                    <th scope="col">Nama Barang</th>
                                    <th scope="col">Stock Barang</th>
                                    <th scope="col">Harga Satuan</th>
                                    <th scope="col">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($result) > 0): ?>
                                    <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                            <td><?= $row['stock'] ?></td>
                                            <td>Rp <?= number_format($row['harga'], 2, ',', '.') ?></td>
                                            <td>
                                                <a href="<?= $_SERVER['PHP_SELF'] ?>?edit=<?= $row['id_barang'] ?>" class="btn btn-warning btn-sm">
                                                <i class="bi bi-pencil"></i> Edit
                                                </a>

                                                <a href="<?= $_SERVER['PHP_SELF'] ?>?hapus=<?= $row['id_barang'] ?>" class="btn btn-danger btn-sm"
                                                onclick="return confirm('Yakin mau hapus barang ini?')">
                                                <i class="bi bi-trash"></i> Hapus
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center">Belum ada data barang.</td>
                                    </tr>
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
                                <h4 class="role text-white mt-2">Staff Toko</h4>
                            </li>
                            <li class="d-flex mt-5 ms-4 gap-3 align-items-end">
                                <a href="staff-toko/data-barang.php" class="text-white fs-5 fw-semibold d-flex align-items-center">Data Barang</a>
                                <i class="bi bi-boxes text-white fs-4"></i>
                            </li>
                            <li class="d-flex mt-3 gap-3">
                                <a href="staff-toko/daftar-belanja.php" class="text-white fs-5 fw-semibold d-flex align-items-center">Daftar Belanja</a>
                                <i class="bi bi-basket text-white fs-4"></i>
                            </li>
                        </ul>
                        <div class="btn-logout">
                            <a href="logout.php" class="btn btn-danger" onclick="return confirm('Yakin mau logout, bro?')">Logout</a>

                        </div>
                    </div>
                </div>
            </div>
        </section>
   </div>

    <script src="../js/popper.min.js"></script>
    <script src="../js/bootstrap.min.js"></script>
    <script>
        document.getElementById("search_product").addEventListener("input", function () {
        if (this.value.trim() === "") {
                window.location.href = "staff-toko/data-barang.php"; // reload ke default
            }
        });
    </script>
</body>
</html>