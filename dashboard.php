<?php
$koneksi = mysqli_connect("localhost", "root", "", "monitoring_tanaman");

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Ambil data terbaru
$query = "SELECT * FROM sensor_data ORDER BY timestamp DESC LIMIT 1";
$result = mysqli_query($koneksi, $query);
$latest = mysqli_fetch_assoc($result);
if (!$latest) {
    $latest = [
        'temperature' => 'N/A',
        'air_humidity' => 'N/A',
        'soil_moisture' => 'N/A',
        'timestamp' => 'N/A'
    ];
}

// Ambil data historis untuk grafik (misal 10 data terakhir)
$query_history = "SELECT * FROM sensor_data ORDER BY timestamp DESC LIMIT 10";
$result_history = mysqli_query($koneksi, $query_history);
$temperature_data = [];
$humidity_data = [];
$soil_moisture_data = [];  // Menambahkan array untuk kelembaban tanah
$labels = [];

while ($row = mysqli_fetch_assoc($result_history)) {
    $temperature_data[] = $row['temperature'];
    $humidity_data[] = $row['air_humidity'];
    $soil_moisture_data[] = $row['soil_moisture']; // Menambahkan kelembaban tanah
    $labels[] = date("H:i", strtotime($row['timestamp']));
}

// Ambil daftar tanaman
$tanaman_result = mysqli_query($koneksi, "SELECT * FROM jenis_tanaman");
$daftar_tanaman = [];
while ($row = mysqli_fetch_assoc($tanaman_result)) {
    $daftar_tanaman[$row['nama_tanaman']] = [
        'suhu_min' => $row['suhu_min'],
        'suhu_max' => $row['suhu_max'],
        'tanah_min' => $row['kelembaban_tanah_min'],
        'tanah_max' => $row['kelembaban_tanah_max'],
        'deskripsi' => $row['deskripsi_kondisi']
    ];
}

// Ambil data terbaru
$query = "SELECT * FROM sensor_data ORDER BY timestamp DESC LIMIT 1";
$result = mysqli_query($koneksi, $query);
$latest = mysqli_fetch_assoc($result) ?: [
    'suhu' => 'N/A',
    'kelembaban_udara' => 'N/A',
    'kelembaban_tanah' => 'N/A',
    'waktu' => 'N/A'
];

// Ambil data historis default (10 terakhir)
$query_history = "SELECT * FROM sensor_data ORDER BY timestamp DESC LIMIT 10";
$result_history = mysqli_query($koneksi, $query_history);
$temperature_data = $humidity_data = $soil_moisture_data = $labels = [];

while ($row = mysqli_fetch_assoc($result_history)) {
    $temperature_data[] = $row['temperature'];
    $humidity_data[] = $row['air_humidity'];
    $soil_moisture_data[] = $row['soil_moisture'];
    $labels[] = date("H:i", strtotime($row['timestamp']));

}

// Filter & Analisis
$filtered_data = [];
$jenis_tanaman = $_GET['tanaman'] ?? null;
$start = $_GET['start'] ?? null;
$end = $_GET['end'] ?? null;
$analisis = null;

if ($jenis_tanaman && $start && $end) {
    $filtered_temp = [];
    $filtered_udara = [];
    $filtered_tanah = [];
    $filtered_labels = [];

    foreach ($filtered_data as $d) {
        $filtered_temp[] = $d['temperature'];
        $filtered_udara[] = $d['air_humidity'];
        $filtered_tanah[] = $d['soil_moisture'];
        $filtered_labels[] = date("H:i", strtotime($d['timestamp']));
    }

    $q = "SELECT * FROM sensor_data WHERE timestamp BETWEEN '$start' AND '$end' ORDER BY timestamp ASC";
    $r = mysqli_query($koneksi, $q);

    while ($row = mysqli_fetch_assoc($r)) {
        $filtered_data[] = $row;
    }

    $count = count($filtered_data);
    $avg_suhu = $avg_udara = $avg_tanah = 0;

    if ($count > 0) {
        foreach ($filtered_data as $d) {
            $avg_suhu += $d['temperature'];
            $avg_udara += $d['air_humidity'];
            $avg_tanah += $d['soil_moisture'];
        }
        $avg_suhu /= $count;
        $avg_udara /= $count;
        $avg_tanah /= $count;

        $standar = $daftar_tanaman[$jenis_tanaman];
        $analisis = [
            'rata2' => [
                'suhu' => round($avg_suhu, 1),
                'udara' => round($avg_udara, 1),
                'tanah' => round($avg_tanah, 1)
            ],
            'ideal' => $standar,
            'rekomendasi' => []
        ];

        if ($avg_tanah < $standar['tanah_min']) {
            $analisis['rekomendasi'][] = "Tanah terlalu kering. Butuh disiram! 💧";
        } elseif ($avg_tanah > $standar['tanah_max']) {
            $analisis['rekomendasi'][] = "Tanah terlalu lembap. Cek sistem drainase.";
        } else {
            $analisis['rekomendasi'][] = "Kelembaban tanah ideal. 🆗";
        }

        if ($avg_suhu < $standar['suhu_min']) {
            $analisis['rekomendasi'][] = "Suhu terlalu rendah. Waspada jamur!";
        } elseif ($avg_suhu > $standar['suhu_max']) {
            $analisis['rekomendasi'][] = "Suhu terlalu tinggi. Bisa bikin tanaman stres!";
        } else {
            $analisis['rekomendasi'][] = "Suhu oke, lanjutkan! 🔥";
        }
    }
}

setlocale(LC_TIME, 'id_ID.utf8'); // pastikan server support lokal ini

$startFormatted = strftime("%d %B %Y, %H:%M", strtotime($start));
$endFormatted = strftime("%d %B %Y, %H:%M", strtotime($end));

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Monitoring Tanaman</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-annotation@1.4.0"></script>
    <link rel="stylesheet" href="https://unpkg.com/aos@next/dist/aos.css" />
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="realtime-style.css">


</head>

<body>

    <h1>Dashboard Monitoring Tanaman</h1>

    <div id="realtime-data">
        <!-- Data akan di-load otomatis dari realtime_data.php -->
    </div>

    <div class="chart-container" data-aos="flip-up">
        <div class="chart-card">
            <h2>Grafik Suhu 🌡️</h2>
            <canvas id="temperatureChart"></canvas>
        </div>
        <div class="chart-card">
            <h2>Grafik Kelembaban Udara 💨</h2>
            <canvas id="humidityChart"></canvas>
        </div>
        <div class="chart-card">
            <h2>Grafik Kelembaban Tanah 🌱</h2>
            <canvas id="soilMoistureChart"></canvas>
        </div>

        <div class="pump-control">
            <h3>Kontrol Pompa Air 💧</h3>
            <label class="switch">
                <input type="checkbox" id="toggleSirami">
                <span class="slider round"></span>
            </label>
            <span id="pumpStatus">OFF</span>
        </div>
    </div>


    <!-- Form filter -->
    <!-- Bungkus dengan div Flex -->
    <div class="plant-wrapper">
        <!-- Form filter -->
        <form method="GET" action="dashboard.php" class="container-plant">
            <h3>Pilih Tanaman</h3>
            <label>Jenis Tanaman:</label>
            <select name="tanaman" required>
                <option disabled selected value="">-- Pilih Tanaman --</option>
                <?php foreach ($daftar_tanaman as $nama => $data): ?>
                    <option value="<?= $nama ?>" <?= $jenis_tanaman === $nama ? 'selected' : '' ?>>
                        <?= ucfirst($nama) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label>Dari:</label>
            <input type="datetime-local" name="start" value="<?= $start ?>" required>
            <label>Sampai:</label>
            <input type="datetime-local" name="end" value="<?= $end ?>" required>
            <button type="submit">Tampilkan Data</button>
        </form>

        <?php if ($analisis): ?>
            <div class="analisis-box">
                <h2>Analisis Data untuk
                    <?= ucfirst($jenis_tanaman) ?>
                </h2>
                <p><strong>Periode:</strong> <?= $startFormatted ?> ➡️
                    <?= $endFormatted ?>
                </p>
                <ul>
                    <li>🌡️ Rata-rata Suhu:
                        <?= $analisis['rata2']['suhu'] ?>°C (Ideal:
                        <?= $analisis['ideal']['suhu_min'] ?>-
                        <?= $analisis['ideal']['suhu_max'] ?>°C)
                    </li>
                    <li>💨 Rata-rata Kelembaban Udara:
                        <?= $analisis['rata2']['udara'] ?>%
                    </li>
                    <li>🌱 Rata-rata Kelembaban Tanah:
                        <?= $analisis['rata2']['tanah'] ?>% (Ideal:
                        <?= $analisis['ideal']['tanah_min'] ?>-
                        <?= $analisis['ideal']['tanah_max'] ?>%)
                    </li>
                </ul>
                <p><strong>Informasi Kondisi Ideal:</strong> <?= $daftar_tanaman[$jenis_tanaman]['deskripsi'] ?>
                </p>
                <h3>Rekomendasi 🔍</h3>
                <ul>
                    <?php foreach ($analisis['rekomendasi'] as $reko): ?>
                        <li>
                            <?= $reko ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <div class="chart-container">
        <div class="chart-card">
            <h2>Grafik Suhu 🌡️</h2>
            <canvas id="tempChart"></canvas>
        </div>
        <div class="chart-card">
            <h2>Grafik Kelembaban Udara 💨</h2>
            <canvas id="airChart"></canvas>
        </div>
        <div class="chart-card">
            <h2>Grafik Kelembaban Tanah 🌱</h2>
            <canvas id="soilChart"></canvas>
        </div>
    </div>


    <div class="export-container" data-aos="flip-up">
        <h3>Download Riwayat Data</h3>
        <form action="export_csv.php" method="get">
            <label for="start">Dari tanggal & jam:</label>
            <input type="datetime-local" name="start" required>

            <label for="end">Sampai tanggal & jam:</label>
            <input type="datetime-local" name="end" required>

            <button type="submit">Download Excel 💾</button>
        </form>
    </div>

    <!-- // Script untuk kontrol pompa - tambahkan ke dashboard.php -->
    <script>
        $(document).ready(function () {
            // Load status pompa saat halaman dimuat
            loadPumpStatus();

            // Event toggle pompa
            $('#toggleSirami').change(function () {
                const isChecked = $(this).is(':checked');
                const newStatus = isChecked ? 1 : 0;

                $.ajax({
                    url: 'set_control.php',
                    type: 'POST',
                    data: {
                        action: 'toggle_pump',
                        status: newStatus
                    },
                    dataType: 'json',
                    success: function (response) {
                        if (response.success) {
                            $('#pumpStatus').text(newStatus ? 'ON' : 'OFF');
                            $('#pumpStatus').css('color', newStatus ? '#4CAF50' : '#f44336');

                            // Tampilkan notifikasi
                            if ("Notification" in window && Notification.permission === "granted") {
                                new Notification("🚿 Pompa Air", {
                                    body: response.message,
                                    icon: "icon.png"
                                });
                            }
                        } else {
                            alert('Gagal mengontrol pompa: ' + response.message);
                            // Kembalikan toggle ke posisi sebelumnya
                            $(this).prop('checked', !isChecked);
                        }
                    },
                    error: function () {
                        alert('Error: Tidak dapat terhubung ke server');
                        // Kembalikan toggle ke posisi sebelumnya
                        $('#toggleSirami').prop('checked', !isChecked);
                    }
                });
            });
        });

        function loadPumpStatus() {
            $.get('get_control.php', function (status) {
                const pumpOn = (status.trim() === '1');
                $('#toggleSirami').prop('checked', pumpOn);
                $('#pumpStatus').text(pumpOn ? 'ON' : 'OFF');
                $('#pumpStatus').css('color', pumpOn ? '#4CAF50' : '#f44336');
            });
        }

        // Update status pompa secara berkala
        setInterval(loadPumpStatus, 5000); // Cek status setiap 5 detik
    </script>

    <script>
        const plantName = "<?= $jenis_tanaman ?>";
        const plantData = <?= json_encode($daftar_tanaman[$jenis_tanaman] ?? []) ?>;
        const analisis = <?= json_encode($analisis ?? []) ?>;

        if (plantData && analisis) {
            const buildDataset = (label, unit, rata2, min, max, color) => ({
                labels: ['Ideal Min', 'Aktual', 'Ideal Max'],
                datasets: [{
                    label: `${label} (${unit})`,
                    data: [min, rata2, max],
                    backgroundColor: [
                        '#c2f0c2',        // Ideal Min - hijau terang
                        rata2 >= min && rata2 <= max ? color.safe : color.danger, // Aktual
                        '#c2f0c2'         // Ideal Max
                    ],
                    borderColor: ['#9ae09a', '#666', '#9ae09a'],
                    borderWidth: 1
                }]
            });

            const baseOptions = (title, unit, minY = 0, maxY = null) => ({
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: `${title} - ${plantName}`,
                        font: { size: 16 }
                    },
                    tooltip: {
                        callbacks: {
                            label: ctx => ctx.parsed.y + ` ${unit}`
                        }
                    },
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: maxY,
                        title: {
                            display: true,
                            text: `${title} (${unit})`
                        }
                    }
                }
            });

            const colors = {
                temp: { safe: '#36a2eb', danger: '#ff6384' },
                soil: { safe: '#4bc0c0', danger: '#ff6384' },
                air: { safe: '#ffcd56', danger: '#ff6384' }
            };

            // Suhu Chart
            new Chart(document.getElementById('tempChart').getContext('2d'), {
                type: 'bar',
                data: buildDataset('Suhu', '°C', analisis.rata2.suhu, plantData.suhu_min, plantData.suhu_max, colors.temp),
                options: baseOptions('Suhu', '°C')
            });

            // Kelembaban Udara Chart (tanpa ideal, cuma 1 bar)
            new Chart(document.getElementById('airChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Rata-rata Kelembaban'],
                    datasets: [{
                        label: 'Kelembaban Udara (%)',
                        data: [analisis.rata2.udara],
                        backgroundColor: [colors.air.safe],
                        borderColor: ['#e6b800'],
                        borderWidth: 1
                    }]
                },
                options: baseOptions('Kelembaban Udara', '%', 0, 100)
            });

            // Kelembaban Tanah Chart
            new Chart(document.getElementById('soilChart').getContext('2d'), {
                type: 'bar',
                data: buildDataset('Kelembaban Tanah', '%', analisis.rata2.tanah, plantData.tanah_min, plantData.tanah_max, colors.soil),
                options: baseOptions('Kelembaban Tanah', '%', 0, 100)
            });
        }
    </script>



    <script>
        const labels = <?= json_encode(array_reverse($labels)) ?>;
        const temperatureData = <?= json_encode(array_reverse($temperature_data)) ?>;
        const humidityData = <?= json_encode(array_reverse($humidity_data)) ?>;
        const soilMoistureData =
            <?= json_encode(array_reverse($soil_moisture_data)) ?>; // Menambahkan data kelembaban tanah

        // Grafik Suhu
        const temperatureChart = new Chart(document.getElementById('temperatureChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Suhu (°C)',
                    data: temperatureData,
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true
            }
        });

        // Grafik Kelembaban Udara
        const humidityChart = new Chart(document.getElementById('humidityChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Kelembaban Udara (%)',
                    data: humidityData,
                    borderColor: 'rgb(54, 162, 235)',
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true
            }
        });

        // Grafik Kelembaban Tanah
        const soilMoistureChart = new Chart(document.getElementById('soilMoistureChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Kelembaban Tanah (%)',
                    data: soilMoistureData,
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true
            }
        });
    </script>

    <script>
        setInterval(function () {
            $("#realtime-data").load("realtime_data.php");
        }, 2000); // update tiap 2 detik
    </script>

    <!-- Chart update dan notifikasi -->
    <script>
        let soilDryNotified = false; // Flag: sudah kirim notif atau belum

        function updateCharts() {
            $.getJSON("chart_data.php", function (data) {
                // Update chart suhu
                temperatureChart.data.labels = data.labels;
                temperatureChart.data.datasets[0].data = data.temperature;
                temperatureChart.update();

                // Update chart kelembaban udara
                humidityChart.data.labels = data.labels;
                humidityChart.data.datasets[0].data = data.humidity;
                humidityChart.update();

                // Update chart kelembaban tanah
                soilMoistureChart.data.labels = data.labels;
                soilMoistureChart.data.datasets[0].data = data.soil;
                soilMoistureChart.update();

                // Ambil data kelembaban tanah terbaru
                const latestSoil = data.soil[data.soil.length - 1];
                console.log("Soil moisture terbaru:", latestSoil);

                // Notifikasi hanya saat tanah kering & belum dikasih notif
                if (latestSoil < 30 && !soilDryNotified) {
                    sendNotification("🌱 Tanah Kering!",
                        "Kelembaban tanah di bawah 30%. Segera siram tanaman!");
                    soilDryNotified = true;
                }

                // Reset notif kalau tanah udah normal
                if (latestSoil >= 30 && soilDryNotified) {
                    soilDryNotified = false;
                }
            }).fail(function (jqXHR, textStatus, errorThrown) {
                console.error("Gagal ambil data:", textStatus, errorThrown);
            });
        }

        setInterval(updateCharts, 5000); // Update grafik tiap 5 detik
    </script>

    <!-- Inisialisasi Notifikasi -->
    <script>
        // Minta izin notifikasi dari pengguna
        if ("Notification" in window && Notification.permission !== "granted") {
            Notification.requestPermission().then(function (permission) {
                console.log("Permission:", permission);
            });
        }

        function sendNotification(title, message) {
            if (Notification.permission === "granted") {
                new Notification(title, {
                    body: message,
                    icon: "icon.png" // Ganti kalau kamu punya icon lain
                });
            } else {
                console.warn("Notifikasi ditolak atau belum diizinkan.");
            }
        }
    </script>

    <script src="https://unpkg.com/aos@next/dist/aos.js"></script>
    <script>
        AOS.init();
    </script>


</body>

</html>