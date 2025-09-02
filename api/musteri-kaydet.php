<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// 📌 Hostinger MySQL bağlantı bilgileri
$host = "localhost"; // Hostinger'deki MySQL sunucun
$user = "u928588850_route"; // MySQL kullanıcı adı
$pass = "RoutePassword-1"; // MySQL şifren
$dbname = "u928588850_teknikservis"; // Veritabanı adı

// 📌 Veritabanı bağlantısını oluştur
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "❌ Veritabanına bağlanılamadı: " . $conn->connect_error]));
}

// 📌 Gelen JSON verisini al ve PHP array'e çevir
$data = json_decode(file_get_contents("php://input"), true);

// 📌 Eksik veri kontrolü
if (!isset($data["ad_soyad"], $data["telefon"])) {
    die(json_encode(["error" => "❌ Eksik veri gönderildi"]));
}

// 📌 Değişkenlere aktar
$ad_soyad = $conn->real_escape_string($data["ad_soyad"]);
$telefon = $conn->real_escape_string($data["telefon"]);
$email = isset($data["email"]) ? $conn->real_escape_string($data["email"]) : "";
$adres = isset($data["adres"]) ? $conn->real_escape_string($data["adres"]) : "";
$kayit_tarihi = date("Y-m-d H:i:s");

// 📌 Müşteri zaten kayıtlı mı? (Aynı telefon numarasıyla tekrar kayıt olmasını engelle)
$check_sql = "SELECT id FROM musteriler WHERE telefon = '$telefon'";
$check_result = $conn->query($check_sql);
if ($check_result->num_rows > 0) {
    die(json_encode(["error" => "❌ Bu telefon numarası ile kayıtlı müşteri zaten var."]));
}

// 📌 Müşteriyi veritabanına ekle
$sql = "INSERT INTO musteriler (ad_soyad, telefon, email, adres, kayit_tarihi) 
        VALUES ('$ad_soyad', '$telefon', '$email', '$adres', '$kayit_tarihi')";

if ($conn->query($sql) === TRUE) {
    echo json_encode(["success" => "✅ Müşteri başarıyla eklendi", "id" => $conn->insert_id]);
} else {
    echo json_encode(["error" => "❌ Müşteri eklenirken hata oluştu: " . $conn->error]);
}

$conn->close();
?>
