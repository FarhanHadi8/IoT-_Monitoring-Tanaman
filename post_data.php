<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "monitoring";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $suhu = $_POST['suhu'];
    $hum_air = $_POST['kelembaban_udara'];
    $hum_tanah = $_POST['kelembaban_tanah'];

    $stmt = $conn->prepare("INSERT INTO sensor_data (suhu, kelembaban_udara, kelembaban_tanah) VALUES (?, ?, ?)");
    $stmt->bind_param("dii", $suhu, $hum_air, $hum_tanah);

    if ($stmt->execute()) {
        echo "Data berhasil disimpan";
    } else {
        echo "Gagal simpan data";
    }

    $stmt->close();
}
$conn->close();
?>