<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type");

$host = "localhost"; // Hostinger'deki MySQL sunucun
$user = "u928588850_route"; // MySQL kullanıcı adı
$pass = "RoutePassword-1"; // MySQL şifren
$dbname = "u928588850_teknikservis"; // Veritabanı adı

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "Bağlantı hatası: " . $conn->connect_error]));
}

// API parametresini al
$tablo = isset($_GET['tablo']) ? $_GET['tablo'] : "";

$allowed_tables = ['cari_hareketler', 'iscilik_turleri', 'kasa_hareketleri', 'musteriler', 'personel', 'satis_detay'. 'satis_kayitlari', 'servis_kayitlari', 'stok_hareketleri', 'urunler', 'veresiye', 'veresiye_tahsilat'];

if (!in_array($tablo, $allowed_tables)) {
    die(json_encode(["error" => "Geçersiz tablo adı"]));
}

$sql = "SELECT * FROM $tablo";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $veriler = [];
    while ($row = $result->fetch_assoc()) {
        $veriler[] = $row;
    }
    echo json_encode($veriler);
} else {
    echo json_encode(["message" => "Kayıt bulunamadı."]);
}

$conn->close();
?>











