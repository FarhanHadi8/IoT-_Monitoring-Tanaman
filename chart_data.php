<?php
$koneksi = mysqli_connect("localhost", "root", "", "monitoring_tanaman");
$query = "SELECT * FROM sensor_data ORDER BY timestamp DESC LIMIT 10";
$result = mysqli_query($koneksi, $query);

$labels = [];
$temperature = [];
$humidity = [];
$soil = [];

while ($row = mysqli_fetch_assoc($result)) {
    $labels[] = date("H:i", strtotime($row['timestamp']));
    $temperature[] = $row['temperature'];
    $humidity[] = $row['air_humidity'];
    $soil[] = $row['soil_moisture'];
}

echo json_encode([
    'labels' => array_reverse($labels),
    'temperature' => array_reverse($temperature),
    'humidity' => array_reverse($humidity),
    'soil' => array_reverse($soil)
]);
?>