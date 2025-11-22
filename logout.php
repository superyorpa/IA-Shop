<?php
session_start();

// Hapus semua data session
session_unset();
session_destroy();

// Simpan pesan ke session sementara (pakai query string aja)
header("Location: login.php?logout=success");
exit;
?>
