<?php
include '../config/koneksi.php';

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action == 'get') {
    $id = intval($_GET['id']);
    $result = mysqli_query($koneksi, "SELECT * FROM kurs WHERE id=$id");
    echo json_encode(mysqli_fetch_assoc($result));
    exit;
}

if ($action == 'delete') {
    $id = intval($_POST['id']);
    mysqli_query($koneksi, "DELETE FROM kurs WHERE id=$id");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mata_uang = $_POST['mata_uang'];
    $nilai = floatval($_POST['nilai']);
    if (!empty($_POST['id'])) {
        $id = intval($_POST['id']);
        mysqli_query($koneksi, "UPDATE kurs SET mata_uang='$mata_uang', nilai=$nilai WHERE id=$id");
    } else {
        mysqli_query($koneksi, "INSERT INTO kurs (mata_uang, nilai) VALUES ('$mata_uang', $nilai)");
    }
}
