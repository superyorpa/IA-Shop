<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    $username = mysqli_real_escape_string($conn, $username);

    // === 1️⃣ Cek di tabel admin ===
    $query_admin = "SELECT * FROM admin WHERE username = '$username'";
    $result_admin = mysqli_query($conn, $query_admin);

    if (mysqli_num_rows($result_admin) > 0) {
        $data = mysqli_fetch_assoc($result_admin);

        if ($password === $data['password']) {  // belum pakai hash
            $_SESSION['login'] = true;
            $_SESSION['role'] = 'admin';
            $_SESSION['id_admin'] = $data['id_admin'];
            $_SESSION['nama_admin'] = $data['nama_admin'];
            $_SESSION['username'] = $data['username']; // ✅ Tambahkan ini

            header("Location: admin/dashboard.php");
            exit;
        } else {
            echo "<script>alert('Password salah!'); window.location='login.php';</script>";
            exit;
        }
    }

    // === 2️⃣ Kalau bukan admin, cek di tabel staff_toko ===
    // === 2️⃣ Kalau bukan admin, cek di tabel staff_toko ===
    $query_staff = "SELECT * FROM staff_toko WHERE username = '$username'";
    $result_staff = mysqli_query($conn, $query_staff);

    if (mysqli_num_rows($result_staff) > 0) {
        $data = mysqli_fetch_assoc($result_staff);

        if ($password === $data['password']) {  // jika belum pakai hash
            $_SESSION['login'] = true;
            $_SESSION['role'] = 'staff';
            $_SESSION['id_staff_toko'] = $data['id_staff_toko'];
            $_SESSION['nama_staff_toko'] = $data['nama_staff_toko'];

            header("Location: staff-toko/data-barang.php");
            exit;
        } else {
            echo "<script>alert('Password salah!'); window.location='login.php';</script>";
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>login</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <base href="/sales-apps-2/">
</head>
<body>

<div class="container-fluid">
       <div class="wrapper-login d-flex justify-content-center align-items-center">
           <form method="POST" id="loginForm" class="w-25 p-5 rounded-3 text-center">
            <h2 class="mb-5 fw-bold text-white fs-1">Login</h2>
            <input type="text" name="username" placeholder="Username" class="username-login form-control mb-3 fw-semibold">
            <input type="password" name="password" placeholder="Password" class="password-login form-control mb-4 fw-semibold">
            <button type="submit" name="login" class="btn btn-login btn-light fw-bold w-50" style="color:#073763;">Login</button>
        </form>
       </div>
    </div>

    <script src="js/script.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/popper.min.js"></script>
</body>
</html>