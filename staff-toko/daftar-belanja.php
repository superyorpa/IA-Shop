<?php 
include "../config.php";
session_start();

// Proteksi
if (!isset($_SESSION['login']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['reset_list'])) {
    $_SESSION['list_belanja'] = [];
    unset($_SESSION['open_modal']);
}

if (!isset($_SESSION['list_belanja'])) {
    $_SESSION['list_belanja'] = [];
}

if (isset($_POST['add_item'])) {

    $barang = trim($_POST['nama_barang']);
    $satuan = trim($_POST['satuan']);
    $jumlah = (int)$_POST['jumlah'];

    if ($barang !== "" && $satuan !== "" && $jumlah > 0) {
        $_SESSION['list_belanja'][] = [
            "nama_barang" => $barang,
            "satuan"      => $satuan,
            "jumlah"      => $jumlah
        ];
    }

    if (!empty($_POST['judul_belanja'])) {
        $_SESSION['judul_belanja'] = trim($_POST['judul_belanja']);
    }

    $_SESSION['open_modal'] = true;
    header("Location: daftar-belanja.php");
    exit;
}


if (isset($_POST['save_list'])) {

    $judul = trim($_POST['judul_belanja']);

    if ($judul !== "" && !empty($_SESSION['list_belanja'])) {

        mysqli_query($conn, "INSERT INTO daftar_belanja (judul) VALUES ('$judul')");
        $id_list = mysqli_insert_id($conn);

        foreach ($_SESSION['list_belanja'] as $item) {
            $barang = $item['nama_barang'];
            $satuan = $item['satuan'];
            $jumlah = $item['jumlah'];

            mysqli_query($conn, 
                "INSERT INTO detail_belanja (id_list, nama_barang, satuan, jumlah)
                 VALUES ($id_list, '$barang', '$satuan', $jumlah)"
            );
        }

        $_SESSION['list_belanja'] = [];
        $_SESSION['pesan'] = "Daftar belanja berhasil disimpan!";

        header("Location: daftar-belanja.php");
        exit;
    }
}

$list_result = mysqli_query($conn,
    "SELECT * FROM daftar_belanja ORDER BY id_list DESC"
);

$detail_items = [];

if (isset($_GET['detail'])) {
    $id = (int)$_GET['detail'];

    $_SESSION['detail_data'] = mysqli_fetch_all(mysqli_query(
        $conn,
        "SELECT * FROM detail_belanja WHERE id_list=$id"
    ), MYSQLI_ASSOC);

    $_SESSION['open_detail_modal'] = 1;

    // Redirect BERSIH TANPA detail=6
    header("Location: daftar-belanja.php?show_detail=1");
    exit;
}

// HAPUS LIST BELANJA
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    // hapus detail
    mysqli_query($conn, "DELETE FROM detail_belanja WHERE id_list=$id");

    // hapus master list
    mysqli_query($conn, "DELETE FROM daftar_belanja WHERE id_list=$id");

    $_SESSION['pesan'] = "Daftar belanja berhasil dihapus!";
    header("Location: daftar-belanja.php");
    exit;
}

// EDIT LIST BELANJA
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    // ambil judul
    $judul_edit = mysqli_fetch_assoc(mysqli_query(
        $conn,
        "SELECT judul FROM daftar_belanja WHERE id_list=$id"
    ));

    // ambil semua item untuk diedit
    $edit_items = mysqli_fetch_all(mysqli_query(
        $conn,
        "SELECT * FROM detail_belanja WHERE id_list=$id"
    ), MYSQLI_ASSOC);

$_SESSION['edit_list_id'] = $id;
$_SESSION['edit_list_judul'] = $judul_edit['judul'];
$_SESSION['edit_list_items'] = $edit_items;
$_SESSION['open_edit_modal'] = 1;

    header("Location: daftar-belanja.php?show_edit=1");
    exit;
}

// SIMPAN PERUBAHAN EDIT
if (isset($_POST['update_list'])) {

    $id = $_SESSION['edit_list_id'];
    $judul = trim($_POST['judul_edit']);

    // update judul
    mysqli_query($conn, "UPDATE daftar_belanja SET judul='$judul' WHERE id_list=$id");

    // hapus item lama
    mysqli_query($conn, "DELETE FROM detail_belanja WHERE id_list=$id");

    // masukkan item baru
    foreach ($_POST['nama_barang_edit'] as $i => $barang) {
        $barang = trim($barang);
        $satuan = trim($_POST['satuan_edit'][$i]);
        $jumlah = (int) $_POST['jumlah_edit'][$i];

        if ($barang !== "" && $jumlah > 0) {
            mysqli_query($conn, 
                "INSERT INTO detail_belanja (id_list, nama_barang, satuan, jumlah)
                 VALUES ($id, '$barang', '$satuan', $jumlah)"
            );
        }
    }

    unset($_SESSION['edit_list_id'], $_SESSION['edit_list_judul'], $_SESSION['edit_list_items']);

    $_SESSION['pesan'] = "Daftar belanja berhasil diperbarui!";
    header("Location: daftar-belanja.php");
    exit;
}


if (isset($_GET['reset_detail'])) {
    unset($_SESSION['detail_data']);
    unset($_SESSION['open_detail_modal']);
    exit;
}

if (isset($_GET['show_detail'])) {
    if (isset($_SESSION['open_detail_modal'])) {
        echo "<script>
            document.addEventListener('DOMContentLoaded', function() {
                new bootstrap.Modal(document.getElementById('modalDetailBelanja')).show();
            });
        </script>";
    }
    unset($_SESSION['open_detail_modal']);
}

if (isset($_GET['print'])) {

    require "../node_modules/fpdf/fpdf.php";  // load FPDF

    $id = (int)$_GET['print'];

    // Ambil judul daftar belanja
    $judul = mysqli_fetch_assoc(mysqli_query(
        $conn,
        "SELECT judul FROM daftar_belanja WHERE id_list=$id"
    ))['judul'];

    // Ambil detail item
    $items = mysqli_fetch_all(mysqli_query(
        $conn,
        "SELECT * FROM detail_belanja WHERE id_list=$id"
    ), MYSQLI_ASSOC);


    // ======== MULAI PDF ========
    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->AddPage();

    // Judul Besar
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, 'Daftar Belanja', 0, 1, 'C');

    // Judul list
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 8, "Judul: " . $judul, 0, 1);

    $pdf->Ln(4);

    // Header Tabel (dengan kolom harga tambahan)
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->SetFillColor(230, 230, 230);
    $pdf->Cell(65, 10, 'Nama Barang', 1, 0, 'C', true);
    $pdf->Cell(35, 10, 'Satuan', 1, 0, 'C', true);
    $pdf->Cell(30, 10, 'Jumlah', 1, 0, 'C', true);
    $pdf->Cell(35, 10, 'Harga', 1, 1, 'C', true);  // ← kolom baru

    // Isi Tabel
    $pdf->SetFont('Arial', '', 12);
    foreach ($items as $item) {
        $pdf->Cell(65, 10, $item['nama_barang'], 1);
        $pdf->Cell(35, 10, $item['satuan'], 1);
        $pdf->Cell(30, 10, $item['jumlah'], 1);
        $pdf->Cell(35, 10, '', 1, 1); // ← harga dikosongkan
    }

    // AUTO DOWNLOAD PDF
    $pdf->Output("Daftar-Belanja-$id.pdf", "D");
    exit;
}



?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Belanja</title>

    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../node_modules/bootstrap-icons/font/bootstrap-icons.css">
</head>
<body>

<header class="brand">
    <h1 class="text-center text-white p-4 fw-semibold">Warung Ibu Agus</h1>
</header>

<div class="container-fluid wrapper-dashboard">
<section class="content">
<div class="row">

    <div class="col-md-10 daftar-belanja overflow-auto h-100">

        <?php if (isset($_SESSION['pesan'])): ?>
            <div class="alert alert-success mt-3 mx-3">
                <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
            </div>
        <?php endif; ?>
        <h1 class="px-3 pt-3 fw-bold">Data Barang</h1>
        <button class="btn btn-success my-3 ms-3" data-bs-toggle="modal" data-bs-target="#modalBelanja">
            Tambah Daftar Belanja
        </button>

        <div class="px-4 py-4">
            <h3 class="fw-bold">Daftar Belanja Yang Tersimpan</h3>

            <?php if (mysqli_num_rows($list_result) > 0): ?>
                <ul class="list-group mt-3">
                <?php while ($row = mysqli_fetch_assoc($list_result)): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center p-4">
                        <span><?= $row['judul'] ?></span>
                        <div class="btn-group gap-2">
                            <a href="daftar-belanja.php?detail=<?= $row['id_list'] ?>" 
                            class="btn btn-primary btn-sm">
                                Lihat Detail
                            </a>
                            <a href="daftar-belanja.php?edit=<?= $row['id_list'] ?>" 
                            class="btn btn-warning btn-sm">Edit</a>

                            <a href="daftar-belanja.php?print=<?= $row['id_list'] ?>" 
                            class="btn btn-secondary btn-sm">Print</a>

                            <a href="daftar-belanja.php?hapus=<?= $row['id_list'] ?>" 
                            onclick="return confirm('Yakin hapus daftar ini bro?')"
                            class="btn btn-danger btn-sm">Hapus</a>
                        </div>
                    </li>

                <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p class="text-muted mt-3">Belum ada daftar belanja tersimpan.</p>
            <?php endif; ?>
        </div>

    </div>

    <div class="col-md-2 menu">
        <div class="row">
            <ul class="d-flex flex-column align-items-center p-3">
                <li class="mt-3 text-center">
                    <div class="user-img text-white"><i class="bi bi-person-circle fs-1"></i></div>
                    <h4 class="role text-white mt-2">Staff Toko</h4>
                </li>
                <li class="d-flex mt-5 gap-3 align-items-end">
                    <a href="data-barang.php" class="text-white fs-5 fw-semibold">Data Barang</a>
                    <i class="bi bi-boxes text-white fs-4"></i>
                </li>
                <li class="d-flex mt-3 gap-3">
                    <a href="daftar-belanja.php" class="text-white fs-5 fw-semibold">Daftar Belanja</a>
                    <i class="bi bi-basket text-white fs-4"></i>
                </li>
            </ul>
            <div class="btn-logout">
                <a href="../logout.php" class="btn btn-danger">Logout</a>
            </div>
        </div>
    </div>

</div>
</section>
</div>


<!-- ==============================
        MODAL BARU
================================= -->
<div class="modal fade" id="modalBelanja" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content p-3">

      <form action="daftar-belanja.php" method="POST">

        <h4 class="fw-bold mb-3">Tambah Daftar Belanja</h4>

        <label class="fw-semibold">Judul Daftar Belanja</label>
        <input type="text" name="judul_belanja" class="form-control mb-3"
            value="<?= $_SESSION['judul_belanja'] ?? '' ?>"
            placeholder="Contoh: Belanja Mingguan">


        <div class="row">
            <div class="col-md-5 mb-3">
                <label class="fw-semibold">Nama Barang</label>
                <input type="text" name="nama_barang" class="form-control"
                       placeholder="Contoh: Teh Pucuk">
            </div>

            <div class="col-md-3 mb-3">
                <label class="fw-semibold">Satuan</label>
                <select name="satuan" class="form-select">
                    <option value="">-- Pilih Satuan --</option>
                    <option value="renceng">Renceng</option>
                    <option value="dus">Dus</option>
                    <option value="paket">Paket</option>
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label class="fw-semibold">Jumlah</label>
                <input type="number" name="jumlah" class="form-control" min="1">
            </div>
        </div>

        <button type="submit" name="add_item" class="btn btn-primary mt-2">
            Tambah Item
        </button>

        <hr>

        <!-- LIST ITEM -->
        <div class="p-3 bg-light rounded" style="max-height: 200px; overflow-y: auto;">
          <h5 class="fw-bold mb-2">List Item</h5>
          <ul class="list-group">
            <?php if (!empty($_SESSION['list_belanja'])): ?>
                <?php foreach ($_SESSION['list_belanja'] as $item): ?>
                  <li class="list-group-item">
                    <b><?= $item['nama_barang'] ?></b>  
                    (<?= $item['satuan'] ?>) — <?= $item['jumlah'] ?>
                  </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li class="list-group-item text-muted">Belum ada item.</li>
            <?php endif; ?>
          </ul>
        </div>

        <button type="submit" name="save_list" class="btn btn-success mt-3">
            Simpan Daftar
        </button>

      </form>

    </div>
  </div>
</div>

<div class="modal fade" id="modalDetailBelanja" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content p-3">
            <h4 class="fw-bold mb-3">Detail Daftar Belanja</h4>
            <ul class="list-group">
                <?php if (!empty($_SESSION['detail_data'])): ?>
                    <?php foreach ($_SESSION['detail_data'] as $item): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <div>
                                <b><?= $item['nama_barang'] ?></b>
                                <small class="text-muted">(<?= $item['satuan'] ?>)</small>
                            </div>
                            <span class="fw-bold"><?= $item['jumlah'] ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li class="list-group-item text-muted">Tidak ada data.</li>
                <?php endif; ?>
            </ul>
            <button class="btn btn-secondary mt-3" data-bs-dismiss="modal">
                Tutup
            </button>

        </div>
    </div>
</div>

<div class="modal fade" id="modalEditBelanja" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content p-3">

            <h4 class="fw-bold mb-3">Edit Daftar Belanja</h4>

            <form action="daftar-belanja.php" method="POST">

                <label class="fw-semibold">Judul Daftar Belanja</label>
                <input type="text" name="judul_edit" class="form-control mb-3"
                    value="<?= $_SESSION['edit_list_judul'] ?? '' ?>">

                <h5 class="fw-bold mb-2">Item</h5>

                <?php if (!empty($_SESSION['edit_list_items'])): ?>
                    <?php foreach ($_SESSION['edit_list_items'] as $i => $item): ?>
                        <div class="row mb-2 align-items-center">

                            <div class="col-md-5">
                                <input type="text" name="nama_barang_edit[]" class="form-control"
                                       value="<?= $item['nama_barang'] ?>">
                            </div>

                            <div class="col-md-3">
                                <select name="satuan_edit[]" class="form-select">
                                    <option value="renceng" <?= $item['satuan']=='renceng'?'selected':'' ?>>Renceng</option>
                                    <option value="dus" <?= $item['satuan']=='dus'?'selected':'' ?>>Dus</option>
                                    <option value="paket" <?= $item['satuan']=='paket'?'selected':'' ?>>Paket</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <input type="number" name="jumlah_edit[]" class="form-control"
                                       value="<?= $item['jumlah'] ?>">
                            </div>

                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <button type="submit" name="update_list" class="btn btn-success mt-3">
                    Simpan Perubahan
                </button>

            </form>

        </div>
    </div>
</div>




<script src="../js/bootstrap.min.js"></script>

<!-- OPEN MODAL -->
<?php if (isset($_SESSION['open_modal'])): ?>
<script>
document.addEventListener("DOMContentLoaded", function() {
    new bootstrap.Modal(document.getElementById('modalBelanja')).show();
});
</script>
<?php unset($_SESSION['open_modal']); ?>
<?php endif; ?>
<!-- OPEN DETAIL -->
<?php if (isset($_SESSION['open_detail_modal'])): ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    new bootstrap.Modal(document.getElementById('modalDetailBelanja')).show();
});
</script>
<?php unset($_SESSION['open_detail_modal']); ?>
<?php endif; ?>

<!-- OPEN EDIT -->
<?php if (isset($_SESSION['open_edit_modal'])): ?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    new bootstrap.Modal(document.getElementById('modalEditBelanja')).show();
});
</script>
<?php unset($_SESSION['open_edit_modal']); ?>
<?php endif; ?>


<script>
document.getElementById('modalDetailBelanja').addEventListener('hidden.bs.modal', function () {
    fetch("daftar-belanja.php?reset_detail=1");
});
</script>




</body>
</html>
