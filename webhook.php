<?php
$token = "7052456920:AAGNYUFkwNpbyAZ0iOa7dF4KhMGtBE-y2Tg";
$input = file_get_contents("php://input");
$update = json_decode($input, true);

$conn = new mysqli("localhost", "root", "", "monitoring_tanaman");

// Ambil informasi chat
$chat_id = $update["message"]["chat"]["id"] ?? $update["callback_query"]["message"]["chat"]["id"] ?? null;
$text = $update["message"]["text"] ?? $update["callback_query"]["data"] ?? null;
$first_name = $update["message"]["from"]["first_name"] ?? "Pengguna";

// Fungsi kirim pesan
function sendMessage($chat_id, $text, $buttons = null) {
    global $token;
    $url = "https://api.telegram.org/bot$token/sendMessage";
    
    $data = [
        'chat_id' => $chat_id,
        'text' => $text,
        'parse_mode' => 'HTML'
    ];

    if ($buttons) {
        $data['reply_markup'] = json_encode(['inline_keyboard' => $buttons]);
    }

    $options = [
        'http' => [
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data)
        ]
    ];
    
    file_get_contents($url, false, stream_context_create($options));
}

// Jika pesan adalah /start
if ($text === "/start") {
    // Simpan chat_id jika belum
    $conn->query("INSERT IGNORE INTO users (chat_id) VALUES ($chat_id)");

    $welcome = "Halo $first_name! 👋\nKamu akan menerima notifikasi otomatis dari sensor.\n\nGunakan tombol di bawah untuk cek status terkini 👇";
    sendMessage($chat_id, $welcome, [
        [['text' => '📊 Status Terkini', 'callback_data' => 'status']],
        [['text' => '🔍 Buka Dashboard', 'url' => 'http://192.168.1.8/IoT/dashboard.php']]
    ]);
}

// Jika klik tombol 'status'
if ($text === "status") {
    $result = $conn->query("SELECT * FROM sensor_data ORDER BY timestamp DESC LIMIT 1");
    
    if ($row = $result->fetch_assoc()) {
        $msg = "<b>📊 Status Sensor Terkini:</b>\n\n";
        $msg .= "🌡️ Suhu: <b>" . $row['temperature'] . " °C</b>\n";
        $msg .= "💧 Kelembaban Udara: <b>" . $row['air_humidity'] . " %</b>\n";
        $msg .= "🌱 Kelembaban Tanah: <b>" . $row['soil_moisture'] . " %</b>\n";
        $msg .= "🕒 Update: <i>" . $row['timestamp'] . "</i>";
    } else {
        $msg = "Belum ada data sensor yang tersimpan.";
    }

    sendMessage($chat_id, $msg);
}
?>