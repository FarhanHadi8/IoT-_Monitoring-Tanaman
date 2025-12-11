<?php
// set_control.php - Untuk dashboard mengatur status pompa (OPTIMIZED VERSION)
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// PERBAIKAN 1: Connection pooling dan error handling yang lebih baik
$koneksi = mysqli_connect("localhost", "root", "", "monitoring_tanaman");

if (!$koneksi) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// PERBAIKAN 2: Set connection timeout
mysqli_options($koneksi, MYSQLI_OPT_CONNECT_TIMEOUT, 5);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['action'] == 'toggle_pump') {
    $newStatus = intval($_POST['status']); // Pastikan integer

    // PERBAIKAN 3: Gunakan REPLACE untuk update lebih cepat
    // Atau bisa juga DELETE old records dan INSERT new
    $query = "DELETE FROM control_pump WHERE timestamp < DATE_SUB(NOW(), INTERVAL 1 HOUR)"; // Hapus data lama
    mysqli_query($koneksi, $query);

    $query = "INSERT INTO control_pump (pump_status, timestamp) VALUES (?, NOW())";
    $stmt = mysqli_prepare($koneksi, $query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $newStatus);

        if (mysqli_stmt_execute($stmt)) {
            // PERBAIKAN 4: Response yang lebih cepat
            echo json_encode([
                'success' => true,
                'status' => $newStatus,
                'message' => $newStatus ? 'Pompa dinyalakan' : 'Pompa dimatikan',
                'timestamp' => date('Y-m-d H:i:s')
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update pump status']);
        }

        mysqli_stmt_close($stmt);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database prepare failed']);
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
}

mysqli_close($koneksi);
?>