<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

$host = "localhost"; // Hostinger'deki MySQL sunucun
$user = "u928588850_route"; // MySQL kullanıcı adı
$pass = "RoutePassword-1"; // MySQL şifren
$dbname = "u928588850_teknikservis"; // Veritabanı adı

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "Veritabanına bağlanılamadı: " . $conn->connect_error]));
}

// JSON verisini al ve PHP array'e çevir
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["marka"], $data["model"], $data["ariza"], $data["tahmini_ucret"])) {
    die(json_encode(["error" => "Eksik veri gönderildi"]));
}

// Değişkenlere aktar
$marka = $conn->real_escape_string($data["marka"]);
$model = $conn->real_escape_string($data["model"]);
$ariza = $conn->real_escape_string($data["ariza"]);
$tahmini_ucret = $conn->real_escape_string($data["tahmini_ucret"]);
$notlar = isset($data["notlar"]) ? $conn->real_escape_string($data["notlar"]) : "";
$durum = "BEKLEMEDE";
$kayit_tarihi = date("Y-m-d H:i:s");

// SQL sorgusunu hazırla ve çalıştır
$sql = "INSERT INTO servis_kayitlari (marka, model, ariza, tahmini_ucret, notlar, durum, kayit_tarihi) 
        VALUES ('$marka', '$model', '$ariza', '$tahmini_ucret', '$notlar', '$durum', '$kayit_tarihi')";

if ($conn->query($sql) === TRUE) {
    echo json_encode(["success" => "Servis kaydı başarıyla eklendi", "id" => $conn->insert_id]);
} else {
    echo json_encode(["error" => "Servis kaydı eklenirken hata oluştu: " . $conn->error]);
}

$conn->close();
?>
