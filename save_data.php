<?php
$token = "7052456920:AAGNYUFkwNpbyAZ0iOa7dF4KhMGtBE-y2Tg";
$dbHost = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "monitoring_tanaman";

//Ambil data dengan benar
$suhu = $_POST['suhu'] ?? 0;
$kelembabanUdara = $_POST['kelembaban_udara'] ?? 0;
$kelembabanTanah = $_POST['kelembaban_tanah'] ?? 0;

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

//INSERT data ke tabel sensor_data 
$insertQuery = "INSERT INTO sensor_data (temperature, air_humidity, soil_moisture, timestamp) VALUES (?, ?, ?, NOW())";
$stmt = $conn->prepare($insertQuery);
$stmt->bind_param("ddd", $suhu, $kelembabanUdara, $kelembabanTanah);

if ($stmt->execute()) {
    echo "Data berhasil disimpan ke database.\n";
} else {
    echo "Error menyimpan data: " . $stmt->error . "\n";
}

// Tutup statement
$stmt->close();

// Ambil atau buat status sensor
$statusRes = $conn->query("SELECT is_dry FROM sensor_status WHERE id = 1");
if ($statusRes->num_rows == 0) {
    // Buat record status jika belum ada
    $conn->query("INSERT INTO sensor_status (id, is_dry) VALUES (1, 0)");
    $isDry = 0;
} else {
    $status = $statusRes->fetch_assoc();
    $isDry = $status['is_dry'];
}

// Cek apakah kelembaban tanah rendah
if ($kelembabanTanah < 30) {
    if (!$isDry) {
        // Tanah kering & belum pernah diberi notifikasi -> kirim notifikasi
        $message = "⚠️ PERINGATAN!\n🌱 Kelembaban Tanah Rendah: $kelembabanTanah %\n\n🌡️ Suhu: $suhu °C\n💧 Kelembaban Udara: $kelembabanUdara %";

        $result = $conn->query("SELECT chat_id FROM users");
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                sendTelegramMessage($row['chat_id'], $message, $token);
            }
            echo "Notifikasi dikirim ke Telegram.\n";
        } else {
            echo "Tidak ada user untuk dikirim notifikasi.\n";
        }

        // Update status menjadi kering
        $conn->query("UPDATE sensor_status SET is_dry = 1 WHERE id = 1");
    } else {
        echo "Tanah masih kering, notifikasi sudah dikirim sebelumnya.\n";
    }
} else {
    // Tanah kembali normal, reset status agar bisa kirim notifikasi lagi nanti
    if ($isDry) {
        $conn->query("UPDATE sensor_status SET is_dry = 0 WHERE id = 1");
        echo "Status tanah kembali normal, siap kirim notifikasi baru bila kering lagi.\n";
    } else {
        echo "Tanah lembap, tidak perlu kirim notifikasi.\n";
    }
}

$conn->close();

function sendTelegramMessage($chat_id, $message, $token)
{
    $url = "https://api.telegram.org/bot$token/sendMessage";

    $data = [
        'chat_id' => $chat_id,
        'text' => $message,
        'reply_markup' => json_encode([
            'inline_keyboard' => [
                [
                    [
                        'text' => '🔍 Lihat Monitoring',
                        'url' => 'http://192.168.147.4/IoT(terbaru)/dashboard.php'
                    ]
                ]
            ]
        ])
    ];

    $options = [
        'http' => [
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'method' => 'POST',
            'content' => http_build_query($data)
        ]
    ];

    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);

    if ($result === FALSE) {
        echo "Gagal mengirim notifikasi Telegram.\n";
    }
}
?>