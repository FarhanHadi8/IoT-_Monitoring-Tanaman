<?php
// get_control.php - Optimized for faster response
header('Content-Type: text/plain');
header('Cache-Control: no-cache, must-revalidate');
header('Connection: close'); // Close connection immediately after response

// Faster connection with timeout
$koneksi = new mysqli("localhost", "root", "", "monitoring_tanaman");
$koneksi->options(MYSQLI_OPT_CONNECT_TIMEOUT, 2);

if ($koneksi->connect_error) {
    echo "0";
    exit;
}

// Optimized query with prepared statement
$stmt = $koneksi->prepare("SELECT pump_status FROM control_pump ORDER BY id DESC LIMIT 1");
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        echo $row['pump_status'];
    } else {
        echo "0";
    }
    $stmt->close();
} else {
    echo "0";
}

$koneksi->close();
?>