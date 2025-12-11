<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Dashboard Monitoring</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="realtime-style.css">
</head>

<body>

    <?php
include 'koneksi.php';
$result = $koneksi->query("SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1");
$data = $result->fetch_assoc();
?>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Suhu (°C)</th>
                    <th>Kelembaban Udara (%)</th>
                    <th>Kelembaban Tanah (%)</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td data-label="Suhu (°C)"><?= $data['temperature'] ?></td>
                    <td data-label="Kelembaban Udara (%)"><?= $data['air_humidity'] ?></td>
                    <td data-label="Kelembaban Tanah (%)"><?= $data['soil_moisture'] ?></td>
                    <td data-label="Waktu"><?= $data['timestamp'] ?></td>
                </tr>
            </tbody>
        </table>
    </div>

</body>

</html>