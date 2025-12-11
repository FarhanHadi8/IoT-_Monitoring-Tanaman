<?php
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

// Koneksi ke database
$koneksi = new mysqli("localhost", "root", "", "monitoring_tanaman");
if ($koneksi->connect_error) {
    die("Koneksi gagal: " . $koneksi->connect_error);
}

// Ambil waktu mulai dan akhir dari form GET, ubah T jadi spasi
$start = isset($_GET['start']) ? str_replace('T', ' ', $_GET['start']) : date('Y-m-d') . " 00:00:00";
$end = isset($_GET['end']) ? str_replace('T', ' ', $_GET['end']) : date('Y-m-d') . " 23:59:59";

// Query data per 1 menit (60 detik)
$query = "
    SELECT 
        FROM_UNIXTIME(FLOOR(UNIX_TIMESTAMP(timestamp) / 60) * 60) AS waktu_1m,
        ROUND(AVG(temperature), 2) AS suhu_rata,
        ROUND(AVG(air_humidity), 2) AS kelembaban_udara_rata,
        ROUND(AVG(soil_moisture), 2) AS kelembaban_tanah_rata
    FROM sensor_data
    WHERE timestamp BETWEEN '$start' AND '$end'
    GROUP BY waktu_1m
    ORDER BY waktu_1m ASC
";

$result = $koneksi->query($query);

// Buat spreadsheet baru
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Header kolom
$headers = ['No', 'Suhu Rata-rata (°C)', 'Kelembaban Udara Rata-rata (%)', 'Kelembaban Tanah Rata-rata (%)', 'Waktu'];
$sheet->fromArray($headers, null, 'A1');

// Style header
$sheet->getStyle('A1:E1')->applyFromArray([
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F81BD']],
    'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
]);

// Isi data + hitung total buat rata-rata keseluruhan
$rowNum = 2;
$no = 1;
$totalSuhu = 0;
$totalUdara = 0;
$totalTanah = 0;
$count = 0;

while ($row = $result->fetch_assoc()) {
    $sheet->setCellValue("A{$rowNum}", $no);
    $sheet->setCellValue("B{$rowNum}", $row['suhu_rata']);
    $sheet->setCellValue("C{$rowNum}", $row['kelembaban_udara_rata']);
    $sheet->setCellValue("D{$rowNum}", $row['kelembaban_tanah_rata']);
    $sheet->setCellValue("E{$rowNum}", $row['waktu_1m']);

    // Zebra stripe
    $fillColor = ($rowNum % 2 == 0) ? 'F9F9F9' : 'FFFFFF';
    $sheet->getStyle("A{$rowNum}:E{$rowNum}")->applyFromArray([
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fillColor]]
    ]);

    // Highlight suhu tinggi
    if ($row['suhu_rata'] > 30) {
        $sheet->getStyle("B{$rowNum}")->applyFromArray([
            'font' => ['color' => ['rgb' => 'FF0000'], 'bold' => true]
        ]);
    }

    $totalSuhu += $row['suhu_rata'];
    $totalUdara += $row['kelembaban_udara_rata'];
    $totalTanah += $row['kelembaban_tanah_rata'];
    $count++;
    $rowNum++;
    $no++;
}

// Baris rata-rata keseluruhan
if ($count > 0) {
    $avgSuhu = round($totalSuhu / $count, 2);
    $avgUdara = round($totalUdara / $count, 2);
    $avgTanah = round($totalTanah / $count, 2);

    $sheet->setCellValue("A{$rowNum}", 'Rata-rata');
    $sheet->setCellValue("B{$rowNum}", $avgSuhu);
    $sheet->setCellValue("C{$rowNum}", $avgUdara);
    $sheet->setCellValue("D{$rowNum}", $avgTanah);
    $sheet->setCellValue("E{$rowNum}", '-');

    // Bold & highlight
    $sheet->getStyle("A{$rowNum}:E{$rowNum}")->applyFromArray([
        'font' => ['bold' => true],
        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']]
    ]);
}

// Tambahkan border
$sheet->getStyle("A1:E{$rowNum}")->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'AAAAAA']
        ]
    ]
]);

// Auto resize kolom
foreach (range('A', 'E') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Set nama file
$filename = 'riwayat_sensor_1menit_' . date('Ymd_His') . '.xlsx';

// Output file ke browser
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
