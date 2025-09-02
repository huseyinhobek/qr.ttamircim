<?php
require_once '../../includes/config.php';
checkLogin();

if (!isset($_GET['id'])) {
    exit(json_encode(['error' => 'ID parametresi gerekli']));
}

$id = intval($_GET['id']);

// Servis kaydını getir
$stmt = $conn->prepare("SELECT s.*, m.ad_soyad, m.telefon 
                       FROM servis_kayitlari s 
                       JOIN musteriler m ON s.musteri_id = m.id 
                       WHERE s.id = ?");
$stmt->execute([$id]);
$servis = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$servis) {
    exit(json_encode(['error' => 'Kayıt bulunamadı']));
}

// Telefon numarasını formatla (başında + olmadan sadece rakamlar)
$telefon = preg_replace('/[^0-9]/', '', $servis['telefon']);
if (strlen($telefon) == 10) {
    $telefon = '90' . $telefon;
}

// Mesaj içeriği
$mesaj = "Sayın {$servis['ad_soyad']},\n\n";
$mesaj .= "TT{$servis['tt_no']} numaralı servis kaydınız için bilgilendirme:\n\n";
$mesaj .= "Cihaz: {$servis['marka']} {$servis['model']}\n";
$mesaj .= "Durum: {$servis['durum']}\n";
if ($servis['tahmini_ucret']) {
    $mesaj .= "Tahmini Ücret: " . number_format($servis['tahmini_ucret'], 2) . " ₺\n";
}

// WhatsApp API URL'i oluştur
$whatsapp_url = "https://api.whatsapp.com/send?phone=" . $telefon . "&text=" . urlencode($mesaj);

echo json_encode([
    'success' => true,
    'url' => $whatsapp_url
]);