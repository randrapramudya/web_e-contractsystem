<?php
session_start();
if (!isset($_SESSION['login'])) { header("Location: login.php"); exit; }
include 'koneksi.php';

$id = $_GET['id'];

// Hapus file fisik lampiran dari server local
$att_q = mysqli_query($conn, "SELECT * FROM attachments WHERE contract_id=$id");
while($att = mysqli_fetch_assoc($att_q)) {
    unlink("uploads/" . $att['file_name']);
}

// Menghapus data dari database (otomatis cascading ke tabel attachments)
mysqli_query($conn, "DELETE FROM contracts WHERE id=$id");

header("Location: index.php");
?>