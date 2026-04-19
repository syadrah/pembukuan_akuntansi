<?php
require_once '../includes/functions.php';
$conn = getDBConnection();

$id = intval($_GET['id'] ?? 0);
$sql = "SELECT * FROM pelanggan WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

header('Content-Type: application/json');
echo json_encode($data);
