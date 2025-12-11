<?php
$host = "localhost";
$user = "root";
$pass = ""; 
$db = "monitoring_tanaman";

$koneksi = new mysqli($host, $user, $pass, $db);

if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}
?>