<?php
require_once 'includes/config.php';
require_once 'includes/currency.php';
require_once 'modules/kasa/kategoriler.php';
checkLogin();

// Arama motoru meta etiketleri
echo '<meta name="robots" content="noindex, nofollow, noarchive">';
echo '<meta name="googlebot" content="noindex, nofollow, noarchive">';

// Dolar kurunu al
$dolar_kuru = getTCMBDolarKuru();

// Servisteki cihaz sayısı
$sql = "SELECT 
    COUNT(*) as toplam_cihaz,
    SUM(CASE WHEN durum = 'BEKLEMEDE' THEN 1 ELSE 0 END) as bekleyen,
    SUM(CASE WHEN durum = 'ISLEMDE' THEN 1 ELSE 0 END) as islemde,
    SUM(CASE WHEN durum = 'TAMAMLANDI' THEN 1 ELSE 0 END) as tamamlanan
    FROM servis_kayitlari 
    WHERE durum NOT IN ('TESLIM_EDILDI', 'IADE_EDILDI')";
$stmt = $conn->query($sql);
$servis_ozet = $stmt->fetch(PDO::FETCH_ASSOC);

// Kasa durumu (Bugün)
$sql = "SELECT 
    SUM(CASE WHEN tip = 'GELIR' THEN tutar ELSE 0 END) as gelir,
    SUM(CASE WHEN tip = 'GIDER' THEN tutar ELSE 0 END) as gider
    FROM kasa_hareketleri 
    WHERE DATE(tarih) = CURDATE()";
$stmt = $conn->query($sql);
$gunluk_kasa = $stmt->fetch(PDO::FETCH_ASSOC);

// Günlük kasa kartında null kontrolü ekleniyor
$net_gelir = ($gunluk_kasa['gelir'] ?? 0) - ($gunluk_kasa['gider'] ?? 0);

// Vadesi yaklaşan veresiyeler (7 gün içinde)
$sql = "SELECT v.*, m.ad_soyad, m.telefon 
        FROM veresiye v
        JOIN musteriler m ON v.musteri_id = m.id
        WHERE v.odendi = 0 
        AND v.vade_tarihi BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
        ORDER BY v.vade_tarihi ASC";
$stmt = $conn->query($sql);
$yaklasan_veresiyeler = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Stok durumu kritik olan ürünler
$sql = "SELECT * FROM urunler WHERE stok_adedi <= 5 ORDER BY stok_adedi ASC";
$stmt = $conn->query($sql);
$kritik_stoklar = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Son servis kayıtları
$sql = "SELECT s.*, m.ad_soyad, m.telefon 
        FROM servis_kayitlari s
        JOIN musteriler m ON s.musteri_id = m.id
        ORDER BY s.kayit_tarihi DESC 
        LIMIT 5";
$stmt = $conn->query($sql);
$son_servisler = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Son kasa hareketleri
$sql = "SELECT * FROM kasa_hareketleri 
        ORDER BY tarih DESC 
        LIMIT 6";
$stmt = $conn->query($sql);
$son_hareketler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teknik Servis Takip</title>
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="googlebot" content="noindex, nofollow, noarchive">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Genel koyu tema ayarları */
        body, .modal-content, .dropdown-menu, .form-control, .form-select {
            background-color: #1a1a1a !important;
            color: #fff;
        }

        /* Card stilleri güncelleme */
        .card {
            background: rgba(13, 17, 23, 0.95) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        .card-body {
            background: transparent !important;
            color: #fff;
        }

        .card-header {
            background: rgba(0, 0, 0, 0.4) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        /* Modal stilleri güncelleme */
        .modal-content {
            background: rgba(13, 17, 23, 0.98) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .modal-header, .modal-footer {
            background: rgba(0, 0, 0, 0.4) !important;
            border-color: rgba(255, 255, 255, 0.1);
        }

        .modal-body {
            background: transparent !important;
            color: #fff;
        }

        /* Form elemanları güncelleme */
        .input-group-text {
            background: rgba(0, 0, 0, 0.4) !important;
            border-color: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .form-control, .form-select {
            background: rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .form-control:focus, .form-select:focus {
            background: rgba(0, 0, 0, 0.3) !important;
            border-color: rgba(0, 123, 255, 0.5);
            box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.25);
            color: #fff;
        }

        /* Dropdown menü güncelleme */
        .dropdown-menu {
            background: rgba(13, 17, 23, 0.98) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.5);
        }

        .dropdown-item {
            color: rgba(255, 255, 255, 0.9);
        }

        .dropdown-item:hover {
            background: rgba(0, 123, 255, 0.1) !important;
            color: #fff;
        }

        /* Alert stilleri güncelleme */
        .alert {
            background: rgba(13, 17, 23, 0.95) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .alert-info {
            background: rgba(13, 202, 240, 0.1) !important;
            border-color: rgba(13, 202, 240, 0.2);
        }

        .alert-success {
            background: rgba(40, 167, 69, 0.1) !important;
            border-color: rgba(40, 167, 69, 0.2);
        }

        .alert-warning {
            background: rgba(255, 193, 7, 0.1) !important;
            border-color: rgba(255, 193, 7, 0.2);
        }

        .alert-danger {
            background: rgba(220, 53, 69, 0.1) !important;
            border-color: rgba(220, 53, 69, 0.2);
        }

        /* Tooltip güncelleme */
        .tooltip .tooltip-inner {
            background: rgba(13, 17, 23, 0.98) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.5);
        }

        /* Placeholder renk güncelleme */
        ::placeholder {
            color: rgba(255, 255, 255, 0.4) !important;
        }

        /* Seçim rengi güncelleme */
        ::selection {
            background: rgba(0, 123, 255, 0.3);
            color: #fff;
        }

        /* Boş durum mesajları güncelleme */
        .empty-message {
            background: rgba(0, 0, 0, 0.2) !important;
            color: rgba(255, 255, 255, 0.6);
            padding: 2rem;
            text-align: center;
            border-radius: 10px;
        }

        /* Tablo container güncelleme */
        .table-container {
            height: 400px !important;
            overflow-y: auto;
            border-radius: 15px;
            border: 1px solid rgba(255, 255, 255, 0.05);
            background: rgba(0, 0, 0, 0.3) !important;
            padding: 0;
        }

        /* Liste grup güncelleme */
        .list-group-item {
            background: rgba(13, 17, 23, 0.95) !important;
            border-color: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        /* Accordion güncelleme */
        .accordion-item {
            background: rgba(13, 17, 23, 0.95) !important;
            border-color: rgba(255, 255, 255, 0.1);
        }

        .accordion-button {
            background: rgba(0, 0, 0, 0.4) !important;
            color: #fff;
        }

        .accordion-button:not(.collapsed) {
            background: rgba(0, 123, 255, 0.1) !important;
            color: #fff;
        }

        /* Pagination güncelleme */
        .pagination .page-link {
            background: rgba(13, 17, 23, 0.95) !important;
            border-color: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        .pagination .page-item.active .page-link {
            background: rgba(0, 123, 255, 0.3) !important;
            border-color: rgba(0, 123, 255, 0.5);
        }

        body {
            background: #1a1a1a;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #fff;
        }

        /* Animasyonlu arka plan */
        .animated-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            background: linear-gradient(45deg, #1a1a1a, #2d2d2d);
        }

        .animated-bg::before {
            content: '';
            position: absolute;
            width: 150%;
            height: 150%;
            background: radial-gradient(circle, transparent 20%, #1a1a1a 80%),
                        linear-gradient(45deg, #007bff22 25%, transparent 25%, transparent 75%, #007bff22 75%),
                        linear-gradient(45deg, #007bff22 25%, transparent 25%, transparent 75%, #007bff22 75%);
            background-size: 100% 100%, 60px 60px, 60px 60px;
            background-position: 0 0, 30px 30px, 0 0;
            animation: backgroundMove 20s linear infinite;
            opacity: 0.1;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .container-fluid {
            position: relative;
            z-index: 1;
        }

        /* Kartlar için stil */
        .card {
            background: rgba(33, 37, 41, 0.95);
            border-radius: 15px;
            box-shadow: 0 0 30px rgba(0, 123, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            margin-bottom: 1.5rem;
            animation: fadeInUp 0.8s ease-out;
            color: #fff;
        }

        .card-header {
            background: rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: 15px 15px 0 0;
        }

        .card-body {
            padding: 1.5rem;
        }

        /* Butonlar için stil */
        .btn {
            border-radius: 10px;
            padding: 0.8rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.4);
        }

        /* Tablolar için stil */
        .table {
            color: #fff;
        }

        .table > :not(caption) > * > * {
            background: transparent;
            border-bottom-color: rgba(255, 255, 255, 0.1);
        }

        .table tbody tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        /* Badge'ler için stil */
        .badge {
            padding: 0.5em 1em;
            border-radius: 8px;
            font-weight: 500;
        }

        /* Animasyonlar */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Özel kart stilleri */
        .bg-primary {
            background: linear-gradient(45deg, #007bff, #00bfff) !important;
        }

        .bg-success {
            background: linear-gradient(45deg, #28a745, #20c997) !important;
        }

        .bg-warning {
            background: linear-gradient(45deg, #ffc107, #ff9800) !important;
        }

        .text-white {
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        /* Tablo başlıkları için özel stil */
        thead {
            background: rgba(0, 0, 0, 0.2);
        }

        /* Özet kartları için hover efekti */
        .summary-card {
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .summary-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 123, 255, 0.3);
        }

        .summary-card::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            transition: all 0.3s ease;
            opacity: 0;
        }

        .summary-card:hover::after {
            opacity: 1;
            animation: cardGlow 1.5s linear;
        }

        @keyframes cardGlow {
            0% { transform: rotate(45deg) translateX(-100%); }
            100% { transform: rotate(45deg) translateX(100%); }
        }

        /* Tablo başlıkları için yeni stil */
        .table-dark-themed {
            color: #fff;
            background: transparent;
        }

        .table-dark-themed thead {
            background: rgba(0, 0, 0, 0.6) !important;
        }

        .table-dark-themed thead th {
            color: #fff;
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 1rem !important;
            border: none !important;
            background: transparent;
        }

        .table-dark-themed tbody tr {
            background: rgba(0, 0, 0, 0.4) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            transition: all 0.3s ease;
        }

        .table-dark-themed tbody tr:nth-child(odd) {
            background: rgba(0, 0, 0, 0.5) !important;
        }

        .table-dark-themed tbody tr:hover {
            background: rgba(0, 123, 255, 0.15) !important;
            transform: scale(1.01);
            box-shadow: 0 0 20px rgba(0, 123, 255, 0.1);
        }

        .table-dark-themed td {
            padding: 1rem !important;
            color: rgba(255, 255, 255, 0.9);
            border: none !important;
            vertical-align: middle;
        }

        .table-dark-themed td small {
            color: rgba(255, 255, 255, 0.6);
            font-size: 0.85rem;
            display: block;
            margin-top: 0.25rem;
        }

        /* Tablo içi badge stilleri */
        .table-dark-themed .badge {
            background: rgba(0, 0, 0, 0.3) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .table-dark-themed .badge.bg-warning {
            color: #ffd700;
            border-color: rgba(255, 215, 0, 0.3);
        }

        .table-dark-themed .badge.bg-info {
            color: #00bfff;
            border-color: rgba(0, 191, 255, 0.3);
        }

        .table-dark-themed .badge.bg-success {
            color: #00ff9d;
            border-color: rgba(0, 255, 157, 0.3);
        }

        .table-dark-themed .badge.bg-secondary {
            color: #adb5bd;
            border-color: rgba(173, 181, 189, 0.3);
        }

        /* Tablo içindeki metin renkleri */
        .table-dark-themed .text-success {
            color: #00ff9d !important;
        }

        .table-dark-themed .text-danger {
            color: #ff4d4d !important;
        }

        .table-dark-themed .text-muted {
            color: rgba(255, 255, 255, 0.5) !important;
        }

        /* Tablo scrollbar stilleri */
        .table-container::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        .table-container::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 4px;
        }

        .table-container::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
            border: 2px solid rgba(0, 0, 0, 0.3);
        }

        .table-container::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Tablo boş durum mesajı */
        .table-empty-state {
            background: rgba(0, 0, 0, 0.4) !important;
            color: rgba(255, 255, 255, 0.6);
            padding: 3rem 1rem;
            text-align: center;
            border-radius: 0;
        }

        .table-empty-state i {
            font-size: 3rem;
            color: rgba(255, 255, 255, 0.2);
            margin-bottom: 1rem;
        }

        .table-empty-state p {
            color: rgba(255, 255, 255, 0.6);
            margin: 0;
            font-size: 0.9rem;
        }

        /* Tablo container stil güncellemesi */
        .table-container {
            background: rgba(0, 0, 0, 0.3) !important;
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 15px;
            padding: 0;
            overflow: hidden;
        }

        /* Kart arka planları için güncelleme */
        .card {
            background: rgba(33, 37, 41, 0.95);
            border-radius: 15px;
            box-shadow: 0 0 30px rgba(0, 123, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            margin-bottom: 1.5rem;
            animation: fadeInUp 0.8s ease-out;
            color: #fff;
        }

        .card-header {
            background: rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: 15px 15px 0 0;
        }

        .card .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        .alert-info {
            background: rgba(13, 202, 240, 0.15);
            border-color: rgba(13, 202, 240, 0.3);
            color: #fff;
        }

        /* Dolar kuru kartı için özel stiller */
        .currency-card {
            background: linear-gradient(45deg, #2c3e50, #3498db) !important;
            cursor: default !important;
            transform: none !important;
        }

        .currency-card:hover {
            transform: none !important;
            box-shadow: 0 0 30px rgba(0, 123, 255, 0.2) !important;
        }

        .currency-card .form-control,
        .currency-card .form-select {
            background: rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff !important;
        }

        .currency-card .form-control:focus,
        .currency-card .form-select:focus {
            background: rgba(0, 0, 0, 0.3) !important;
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 0 0 0.25rem rgba(255, 255, 255, 0.1);
        }

        .currency-card .input-group-text {
            background: rgba(0, 0, 0, 0.3) !important;
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
        }

        /* Servis detay modalı için özel stiller */
        #servisDetayModal .modal-content {
            background: rgba(13, 17, 23, 0.98) !important;
            color: #fff !important;
        }

        #servisDetayModal .modal-header {
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        #servisDetayModal .modal-footer {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        #servisDetayModal .form-label {
            color: rgba(255, 255, 255, 0.9) !important;
        }

        #servisDetayModal .form-control,
        #servisDetayModal .form-select {
            background: rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff !important;
        }

        #servisDetayModal .form-control:focus,
        #servisDetayModal .form-select:focus {
            background: rgba(0, 0, 0, 0.3) !important;
            border-color: rgba(0, 123, 255, 0.5);
        }

        #servisDetayModal .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        #servisDetayModal .table {
            color: #fff !important;
        }

        #servisDetayModal .table td,
        #servisDetayModal .table th {
            color: rgba(255, 255, 255, 0.9) !important;
            border-color: rgba(255, 255, 255, 0.1);
        }

        #servisDetayModal small {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        /* Kart yükseklik eşitleme */
        .equal-height-cards {
            display: flex;
            flex-direction: column;
        }

        .equal-height-cards .card {
            flex: 1;
            margin-bottom: 0;
        }

        .equal-height-cards .card-body {
            display: flex;
            flex-direction: column;
        }

        .equal-height-cards .table-container {
            flex: 1;
            overflow-y: auto;
        }

        /* Mobil uyumluluk için stil güncellemeleri */
        @media (max-width: 768px) {
            .btn {
                padding: 0.5rem;
                font-size: 0.875rem;
            }
            
            .btn i {
                font-size: 1rem;
            }
            
            .card {
                margin-bottom: 1rem;
            }
            
            .table-container {
                margin: 0 -1rem;
            }
            
            .modal-dialog {
                margin: 0.5rem;
                max-width: calc(100% - 1rem);
            }
            
            .summary-card {
                height: auto !important;
            }
            
            .display-6 {
                font-size: 1.5rem;
            }
        }

        /* Buton iyileştirmeleri */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .btn:active {
            transform: scale(0.95);
        }

        /* Modal iyileştirmeleri */
        .modal-content {
            border-radius: 1rem;
            border: none;
            box-shadow: 0 0 2rem rgba(0,0,0,0.3);
        }

        .modal-header {
            border-radius: 1rem 1rem 0 0;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .modal-footer {
            border-radius: 0 0 1rem 1rem;
            border-top: 1px solid rgba(255,255,255,0.1);
        }
    </style>
</head>
<body>
    <div class="animated-bg"></div>
    <?php require_once 'includes/header.php'; ?>

    <script>
    // Sayfa yüklendiğinde
    document.addEventListener('DOMContentLoaded', function() {
        // Kasa işlemi butonu için event listener
        document.getElementById('kasaIslemBtn').addEventListener('click', function() {
            new bootstrap.Modal(document.getElementById('kasaIslemModal')).show();
            // Modal açıldığında kategorileri filtrele
            kasaTipDegisti(document.querySelector('#kasaIslemForm [name="tip"]'));
        });
    });

    // Kasa işlemi tipine göre kategorileri filtrele
    function kasaTipDegisti(select) {
        const tip = select.value;
        const kategoriSelect = document.querySelector('#kasaIslemForm [name="kategori"]');
        const options = kategoriSelect.querySelectorAll('option');
        
        options.forEach(option => {
            const kategoriTip = option.dataset.tip;
            if (tip === 'GELIR') {
                // Gelir seçiliyse sadece GELIR ve HEPSI tipindeki kategorileri göster
                option.style.display = (kategoriTip === 'GELIR' || kategoriTip === 'HEPSI') ? '' : 'none';
            } else {
                // Gider seçiliyse sadece GIDER ve HEPSI tipindeki kategorileri göster
                option.style.display = (kategoriTip === 'GIDER' || kategoriTip === 'HEPSI') ? '' : 'none';
            }
        });
        
        // İlk görünür opsiyonu seç
        const ilkGorunurOpsiyon = Array.from(options).find(opt => 
            opt.style.display !== 'none'
        );
        if (ilkGorunurOpsiyon) {
            ilkGorunurOpsiyon.selected = true;
        }
    }

    // Modal açıldığında kategorileri filtrele
    document.addEventListener('DOMContentLoaded', function() {
        const modal = document.getElementById('kasaIslemModal');
        modal.addEventListener('shown.bs.modal', function() {
            kasaTipDegisti(document.querySelector('#kasaIslemForm [name="tip"]'));
        });
    });

    // Global kameraAc fonksiyonu
    function anaKameraAc() {
        console.log("Ana kamera fonksiyonu çağrıldı");
        
        // Kamera API desteğini kontrol et
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert("Tarayıcınız kamera erişimini desteklemiyor!");
            return;
        }
        
        // Hızlı satış modalı halihazırda açık mı kontrol et
        const hizliSatisModal = document.getElementById('hizliSatisModal');
        const modalInstance = bootstrap.Modal.getInstance(hizliSatisModal);
        
        if (!modalInstance) {
            // Modal açık değilse önce modalı aç
            fetch('/modules/urun/hizli-satis.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error("Hızlı satış modülü yüklenemedi: " + response.status);
                    }
                    return response.text();
                })
                .then(html => {
                    document.querySelector('#hizliSatisModal .modal-body').innerHTML = html;
                    new bootstrap.Modal(hizliSatisModal).show();
                    
                    // Modal açıldıktan sonra kamera butonunu tıkla
                    setTimeout(() => {
                        const kameraBtn = document.getElementById('kameraAcBtn');
                        if (kameraBtn) {
                            console.log("Kamera butonu bulundu, tıklanıyor");
                            kameraBtn.click();
                        } else {
                            console.error("Kamera butonu bulunamadı");
                            alert("Kamera butonu bulunamadı. Sayfayı yenileyip tekrar deneyin.");
                        }
                    }, 800); // Modalın tam olarak yüklenmesi için biraz daha bekle
                })
                .catch(err => {
                    console.error("Hızlı satış modalı açma hatası:", err);
                    alert("Hızlı satış modalı açılamadı: " + err.message);
                });
        } else {
            // Modal zaten açıksa direkt kamera butonunu tıkla
            const kameraBtn = document.getElementById('kameraAcBtn');
            if (kameraBtn) {
                console.log("Modal zaten açık, kamera butonu tıklanıyor");
                kameraBtn.click();
            } else {
                console.error("Kamera butonu bulunamadı (modal açıkken)");
                alert("Kamera butonu bulunamadı. Sayfayı yenileyip tekrar deneyin.");
            }
        }
    }

    // Müşteri paneli açma fonksiyonu
    function musteriPaneliAc() {
        window.open('/musteri-panel.php', '_blank');
    }
    </script>

    <div class="container-fluid py-4">
        <!-- Hızlı İşlem Butonları -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex flex-wrap gap-2">
                    <button class="btn btn-primary flex-grow-1 flex-md-grow-0" onclick="hizliSatis()">
                        <i class="fas fa-shopping-cart"></i> 
                        <span class="d-none d-sm-inline">Hızlı Satış</span>
                    </button>
                    <button class="btn btn-success flex-grow-1 flex-md-grow-0" onclick="yeniServis()">
                        <i class="fas fa-tools"></i> 
                        <span class="d-none d-sm-inline">Yeni Servis Kaydı</span>
                    </button>
                    <button class="btn btn-info flex-grow-1 flex-md-grow-0" id="kasaIslemBtn">
                        <i class="fas fa-cash-register"></i> 
                        <span class="d-none d-sm-inline">Kasa İşlemi</span>
                    </button>
                    <button class="btn btn-warning flex-grow-1 flex-md-grow-0" onclick="anaKameraAc()">
                        <i class="fas fa-camera"></i> 
                        <span class="d-none d-sm-inline">Barkod Tara</span>
                    </button>
                    <button class="btn btn-info flex-grow-1 flex-md-grow-0" onclick="musteriPaneliAc()">
                        <i class="fas fa-users"></i> 
                        <span class="d-none d-sm-inline">Müşteri Paneli</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Özet Kartları -->
        <div class="row mb-4">
            <!-- Servis Durumu -->
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="card h-100 bg-primary text-white summary-card" onclick="window.location.href='/modules/servis/servis-listesi.php'">
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title">Servisteki Cihazlar</h6>
                        <p class="display-6 mb-3"><?php echo $servis_ozet['toplam_cihaz']; ?></p>
                        <div class="mt-auto text-center">
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <span class="badge bg-warning"><?php echo $servis_ozet['bekleyen']; ?> Beklemede</span>
                                <span class="badge bg-info"><?php echo $servis_ozet['islemde']; ?> İşlemde</span>
                                <span class="badge bg-success"><?php echo $servis_ozet['tamamlanan']; ?> Tamamlandı</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Günlük Kasa -->
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="card h-100 bg-success text-white summary-card" onclick="window.location.href='/modules/kasa/kasa.php'">
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title">Günlük Kasa</h6>
                        <p class="display-6 mb-3"><?php echo number_format($net_gelir, 2); ?> ₺</p>
                        <div class="mt-auto text-center">
                            <div class="d-flex flex-wrap justify-content-center gap-2">
                                <span class="badge bg-light text-success">+<?php echo number_format($gunluk_kasa['gelir'] ?? 0, 2); ?> ₺</span>
                                <span class="badge bg-danger">-<?php echo number_format($gunluk_kasa['gider'] ?? 0, 2); ?> ₺</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Dolar Kuru Kartı -->
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="card h-100 currency-card text-white summary-card">
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title">
                            <i class="fas fa-dollar-sign"></i> Güncel Dolar Kuru
                        </h6>
                        <?php if($dolar_kuru): ?>
                            <p class="h3 mb-3"><?php echo $dolar_kuru; ?> ₺</p>
                            <div class="mt-auto">
                                <div class="input-group input-group-sm mb-2">
                                    <span class="input-group-text">$</span>
                                    <input type="number" class="form-control" id="dolarMiktar" placeholder="Dolar miktarı" step="0.01">
                                </div>
                                <select class="form-select form-select-sm mb-2" id="iscilikTuru">
                                    <option value="">İşçilik Türü Seçin</option>
                                    <?php
                                    $sql = "SELECT * FROM iscilik_turleri ORDER BY tur_adi";
                                    $result = $conn->query($sql);
                                    if($result && $result->rowCount() > 0) {
                                        while($row = $result->fetch(PDO::FETCH_ASSOC)) {
                                            echo "<option value='".$row['fiyat']."'>".$row['tur_adi']."</option>";
                                        }
                                    }
                                    ?>
                                </select>
                                <div class="alert alert-info py-2 mb-0 small">
                                    <span id="toplamFiyat">Toplam: 0.00 ₺</span>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning mb-0">
                                Dolar kuru alınamadı. Lütfen daha sonra tekrar deneyin.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Vadesi Yaklaşan -->
            <div class="col-md-3 mb-3 mb-md-0">
                <div class="card h-100 bg-warning text-dark summary-card" onclick="window.location.href='/modules/veresiye/veresiye-listesi.php'">
                    <div class="card-body d-flex flex-column">
                        <h6 class="card-title">Vadesi Yaklaşan</h6>
                        <p class="display-6 mb-3"><?php echo count($yaklasan_veresiyeler); ?></p>
                        <div class="mt-auto text-center">
                            <div class="badge bg-dark text-warning">
                                Detayları Görüntüle <i class="fas fa-arrow-right ms-1"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Servis Kayıtları -->
            <div class="col-md-6 mb-4 equal-height-cards">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Servis Kayıtları</h5>
                        <a href="/modules/servis/servis-listesi.php" class="btn btn-sm btn-primary">
                            Tümünü Gör <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <?php
                        // Teslim edilmemiş tüm servis kayıtlarını getir
                        $stmt = $conn->query("SELECT s.*, 
                            COALESCE(m.ad_soyad, 'Müşteri bilgisi yok') as ad_soyad,
                            COALESCE(m.telefon, '-') as telefon
                            FROM servis_kayitlari s
                            LEFT JOIN musteriler m ON s.musteri_id = m.id
                            WHERE s.durum NOT IN ('TESLIM_EDILDI', 'IADE_EDILDI')
                            ORDER BY s.kayit_tarihi DESC");
                        $servisler = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        
                        <?php if ($servisler): ?>
                        <div class="table-container">
                            <table class="table table-dark-themed" id="servisKayitlariTable">
                                <thead>
                                    <tr>
                                        <th>Müşteri</th>
                                        <th>Cihaz</th>
                                        <th>Durum</th>
                                        <th>Tarih</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($servisler as $servis): ?>
                                    <tr onclick="servisDetay('<?php echo $servis['id']; ?>')" 
                                        data-bs-toggle="tooltip" 
                                        title="Detay için tıklayın">
                                        <td>
                                            <div class="customer-info">
                                                <span class="customer-name"><?php echo h($servis['ad_soyad']); ?></span>
                                                <span class="customer-phone"><?php echo h($servis['telefon']); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="device-info">
                                                <span class="device-model"><?php echo h($servis['marka'] . ' ' . $servis['model']); ?></span>
                                                <span class="device-problem"><?php echo h($servis['ariza']); ?></span>
                                            </div>
                                        </td>
                                        <td class="status-cell">
                                            <?php 
                                            $durum_renk = [
                                                'BEKLEMEDE' => 'warning',
                                                'ISLEMDE' => 'info',
                                                'TAMAMLANDI' => 'success',
                                                'TESLIM_EDILDI' => 'secondary'
                                            ];
                                            $renk = $durum_renk[$servis['durum']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?php echo $renk; ?>">
                                                <?php echo strtr($servis['durum'], ['_' => ' ']); ?>
                                            </span>
                                        </td>
                                        <td class="date-cell">
                                            <?php echo date('d.m.Y H:i', strtotime($servis['kayit_tarihi'])); ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                            <div class="p-4 text-center text-muted">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <p class="mb-0">Henüz servis kaydı bulunmuyor.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Günlük Kasa Hareketleri -->
            <div class="col-md-6 mb-4 equal-height-cards">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Günlük Kasa Hareketleri</h5>
                        <a href="/modules/kasa/kasa-hareketleri.php" class="btn btn-sm btn-primary">
                            Tümünü Gör <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <?php
                        // Bugünün kasa hareketlerini getir
                        $stmt = $conn->query("SELECT * FROM kasa_hareketleri 
                            WHERE DATE(tarih) = CURDATE()
                            ORDER BY tarih DESC");
                        $gunluk_hareketler = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        // Servis referanslarını getir
                        $servis_ids = [];
                        foreach ($gunluk_hareketler as $hareket) {
                            if ($hareket['referans_tip'] == 'SERVIS' && !empty($hareket['referans_id'])) {
                                $servis_ids[] = $hareket['referans_id'];
                            }
                        }
                        
                        $servis_detaylari = [];
                        if (!empty($servis_ids)) {
                            $servis_ids_str = implode(',', $servis_ids);
                            $servis_sql = "SELECT s.id, s.tt_no, s.marka, s.model, s.ariza, m.ad_soyad as musteri_adi 
                                           FROM servis_kayitlari s
                                           LEFT JOIN musteriler m ON s.musteri_id = m.id
                                           WHERE s.id IN ($servis_ids_str)";
                            
                            $servis_stmt = $conn->query($servis_sql);
                            $servis_kayitlari = $servis_stmt->fetchAll(PDO::FETCH_ASSOC);
                            
                            foreach ($servis_kayitlari as $servis) {
                                $servis_detaylari[$servis['id']] = $servis;
                            }
                        }
                        
                        // Günlük toplam gelir ve gider hesapla
                        $gunluk_gelir = 0;
                        $gunluk_gider = 0;
                        foreach ($gunluk_hareketler as $hareket) {
                            if ($hareket['tip'] == 'GELIR') {
                                $gunluk_gelir += $hareket['tutar'];
                            } else {
                                $gunluk_gider += $hareket['tutar'];
                            }
                        }
                        ?>
                        
                        <?php if ($gunluk_hareketler): ?>
                        <div class="alert alert-info m-3">
                            <div class="row text-center">
                                <div class="col">
                                    <strong>Gelir:</strong> 
                                    <span class="text-success">+<?php echo number_format($gunluk_gelir, 2); ?> ₺</span>
                                </div>
                                <div class="col">
                                    <strong>Gider:</strong> 
                                    <span class="text-danger">-<?php echo number_format($gunluk_gider, 2); ?> ₺</span>
                                </div>
                                <div class="col">
                                    <strong>Bakiye:</strong> 
                                    <span class="<?php echo ($gunluk_gelir - $gunluk_gider) >= 0 ? 'text-success' : 'text-danger'; ?>">
                                        <?php echo number_format($gunluk_gelir - $gunluk_gider, 2); ?> ₺
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="table-container">
                            <table class="table table-dark-themed">
                                <thead>
                                    <tr>
                                        <th>Saat</th>
                                        <th>Açıklama</th>
                                        <th>Tutar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($gunluk_hareketler as $hareket): ?>
                                    <tr onclick="kasaDetay('<?php echo $hareket['id']; ?>')"
                                        data-bs-toggle="tooltip" 
                                        title="Detay için tıklayın">
                                        <td><?php echo date('H:i', strtotime($hareket['tarih'])); ?></td>
                                        <td>
                                            <?php 
                                            // Servis ödemeleri için detaylı açıklama göster
                                            if ($hareket['referans_tip'] == 'SERVIS' && !empty($hareket['referans_id']) && isset($servis_detaylari[$hareket['referans_id']])) {
                                                $servis = $servis_detaylari[$hareket['referans_id']];
                                                echo sprintf(
                                                    '<strong>%s</strong> - %s %s - %s %s',
                                                    $servis['tt_no'],
                                                    $servis['musteri_adi'],
                                                    $servis['marka'],
                                                    $servis['model'],
                                                    $servis['ariza']
                                                );
                                            } else {
                                                // Manuel eklenen işlemler için açıklamayı göster
                                                echo !empty($hareket['aciklama']) ? h($hareket['aciklama']) : '-';
                                            }
                                            ?>
                                        </td>
                                        <td class="text-<?php echo $hareket['tip'] == 'GELIR' ? 'success' : 'danger'; ?>">
                                            <?php echo $hareket['tip'] == 'GELIR' ? '+' : '-'; ?>
                                            <?php echo number_format($hareket['tutar'], 2); ?> ₺
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                            <div class="p-4 text-center text-muted">
                                <i class="fas fa-cash-register fa-3x mb-3"></i>
                                <p class="mb-0">Bugün için kasa hareketi bulunmuyor.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hızlı Satış Modal -->
    <div class="modal fade" id="hizliSatisModal" tabindex="-1" aria-labelledby="hizliSatisModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="hizliSatisModalLabel">Hızlı Satış</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
                </div>
                <div class="modal-body">
                    <!-- Modal içeriği AJAX ile yüklenecek -->
                </div>
            </div>
        </div>
    </div>

    <!-- Kasa İşlemi Modal -->
    <div class="modal fade" id="kasaIslemModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Kasa İşlemi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="kasaIslemForm">
                        <div class="mb-3">
                            <label class="form-label">İşlem Tipi *</label>
                            <select name="tip" class="form-select" required onchange="kasaTipDegisti(this)">
                                <option value="GELIR">Gelir (+)</option>
                                <option value="GIDER">Gider (-)</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori *</label>
                            <select name="kategori" class="form-select" required>
                                <?php foreach (KASA_KATEGORI as $key => $value): ?>
                                <option value="<?php echo $key; ?>" data-tip="<?php echo $value['tip']; ?>">
                                    <?php echo $value['ad']; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tutar *</label>
                            <input type="number" name="tutar" class="form-control" required step="0.01" min="0">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Açıklama *</label>
                            <textarea name="aciklama" class="form-control" required rows="2"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                    <button type="button" class="btn btn-primary" onclick="kasaIslemKaydet()">Kaydet</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Servis Detay Modal -->
    <div class="modal fade" id="servisDetayModal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Servis Detayı</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Ajax ile doldurulacak -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                    <button type="button" class="btn btn-success" onclick="servisFisiYazdir()">
                        <i class="fas fa-print"></i> Fiş Yazdır
                    </button>
                    <button type="button" class="btn btn-primary" onclick="whatsappMesaj()">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Kasa Detay Modal -->
    <div class="modal fade" id="kasaDetayModal">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Kasa Hareketi Detayı</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- Ajax ile doldurulacak -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                </div>
            </div>
        </div>
    </div>

    <!-- QuaggaJS kütüphanesi -->
    <script src="https://cdn.jsdelivr.net/npm/quagga@0.12.1/dist/quagga.min.js"></script>

    <!-- Hızlı satış JavaScript dosyası -->
    <script src="modules/urun/hizli-satis.js"></script>

    <!-- Kamera alanı -->
    <div id="kamera-alani" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999;">
        <div id="kamera-container" style="position: relative; width: 100%; height: 100%;">
            <video id="kamera-video" style="width: 100%; height: 100%; object-fit: cover;" autoplay playsinline></video>
            <button type="button" class="btn btn-danger" style="position: absolute; top: 20px; right: 20px;" onclick="kameraKapat()">
                <i class="fas fa-times"></i> Kapat
            </button>
            <div style="position: absolute; bottom: 20px; left: 0; width: 100%; text-align: center; color: white;">
                Barkodu kameraya gösterin
            </div>
        </div>
    </div>

    <script>
    function hizliSatis() {
        const modal = document.getElementById('hizliSatisModal');
        if (!modal) {
            console.error('Hızlı satış modalı bulunamadı');
            return;
        }

        const modalBody = modal.querySelector('.modal-body');
        modalBody.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <div class="mt-2">Yükleniyor...</div>
            </div>`;

        // Modal'ı göster
        const modalInstance = new bootstrap.Modal(modal);
        modalInstance.show();

        // İçeriği yükle
        fetch('/modules/urun/hizli-satis.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP hata! Durum: ${response.status}`);
                }
                return response.text();
            })
            .then(html => {
                modalBody.innerHTML = html;
            })
            .catch(error => {
                console.error('Hızlı satış yükleme hatası:', error);
                modalBody.innerHTML = `
                    <div class="alert alert-danger m-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Hızlı satış yüklenirken bir hata oluştu: ${error.message}
                    </div>`;
            });
    }

    function yeniServis() {
        window.location.href = '/modules/servis/yeni-kayit.php';
    }

    function kasaIslemKaydet() {
        const form = document.getElementById('kasaIslemForm');
        const formData = new FormData(form);
        
        fetch('/modules/kasa/hareket-kaydet.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('İşlem başarıyla kaydedildi');
                location.reload();
            } else {
                alert('Hata: ' + data.error);
            }
        });
    }

    function hesaplaToplamFiyat() {
        let dolarMiktar = parseFloat(document.getElementById('dolarMiktar').value) || 0;
        let iscilikFiyat = parseFloat(document.getElementById('iscilikTuru').value) || 0;
        let dolarKuru = <?php echo $dolar_kuru ?: 0; ?>;
        
        if(dolarKuru > 0) {
            let toplamFiyat = (dolarMiktar * dolarKuru) + iscilikFiyat;
            document.getElementById('toplamFiyat').innerHTML = 'Toplam: ' + toplamFiyat.toFixed(2) + ' ₺';
        } else {
            document.getElementById('toplamFiyat').innerHTML = 'Dolar kuru alınamadı!';
        }
    }

    // Input değişikliklerini dinle
    document.getElementById('dolarMiktar').addEventListener('input', hesaplaToplamFiyat);
    document.getElementById('iscilikTuru').addEventListener('change', hesaplaToplamFiyat);

    // Servis detayını getir
    function servisDetay(id) {
        fetch('/modules/servis/servis-detay.php?id=' + id)
            .then(response => response.text())
            .then(html => {
                document.querySelector('#servisDetayModal .modal-body').innerHTML = html;
                
                // Form submit olayını dinle
                const form = document.querySelector('#servisDetayForm');
                if (form) {
                    form.addEventListener('submit', async function(e) {
                        e.preventDefault();
                        
                        try {
                            const formData = new FormData(this);
                            const response = await fetch('/modules/servis/servis-detay.php?id=' + id, {
                                method: 'POST',
                                body: formData
                            });
                            
                            if (!response.ok) {
                                throw new Error('Sunucu hatası: ' + response.status);
                            }
                            
                            const data = await response.json();
                            if (data.success) {
                                alert(data.message);
                                // Modal'ı kapat
                                bootstrap.Modal.getInstance(document.getElementById('servisDetayModal')).hide();
                                // Sayfayı yenile
                                window.location.reload();
                            } else {
                                alert('Hata: ' + (data.error || 'Bilinmeyen bir hata oluştu'));
                            }
                        } catch (error) {
                            console.error(error);
                            alert('Bir hata oluştu: ' + error.message);
                        }
                    });
                }
                
                // Modal'ı göster
                new bootstrap.Modal(document.getElementById('servisDetayModal')).show();
                
                // Global değişkene servis ID'sini ata
                window.aktifServisId = id;
            })
            .catch(error => {
                console.error('Servis detayı yüklenirken hata:', error);
                alert('Servis detayı yüklenirken bir hata oluştu');
            });
    }

    // Kasa detayını getir
    function kasaDetay(id) {
        var yazdir = window.open('/modules/kasa/fis.php?id=' + id, '_blank');
    }

    // Servis fişi yazdır
    function servisFisiYazdir() {
        if(window.aktifServisId) {
            window.open('/modules/servis/servis-fis.php?id=' + window.aktifServisId, '_blank');
        }
    }

    // WhatsApp mesajı gönder
    function whatsappMesaj() {
        if(window.aktifServisId) {
            fetch('/modules/servis/whatsapp-mesaj.php?id=' + window.aktifServisId)
                .then(response => response.json())
                .then(data => {
                    if(data.url) {
                        window.open(data.url, '_blank');
                    } else {
                        alert('WhatsApp mesajı oluşturulamadı!');
                    }
                });
        }
    }

    // Tooltipleri aktifleştir
    document.addEventListener('DOMContentLoaded', function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });

    // Global yazdır fonksiyonu
    function yazdir(id) {
        window.open('/modules/kasa/fis.php?id=' + id, '_blank');
    }

    // Müşteri detay modalını aç
    function musteriDetayModalAc(musteriId, servisId) {
        // Eğer servis detay modalı açıksa kapat
        const servisDetayModal = bootstrap.Modal.getInstance(document.getElementById('servisDetayModal'));
        if (servisDetayModal) {
            servisDetayModal.hide();
        }
        
        // Müşteri detay modalını aç
        fetch(`/modules/musteri/musteri-detay.php?id=${musteriId}`)
            .then(response => response.text())
            .then(html => {
                // Modal oluştur
                let modal = document.createElement('div');
                modal.className = 'modal fade';
                modal.id = 'musteriDetayModal';
                modal.innerHTML = `
                    <div class="modal-dialog modal-xl">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Müşteri Detayı</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                ${html}
                            </div>
                        </div>
                    </div>
                `;
                
                // Modalı sayfaya ekle
                document.body.appendChild(modal);
                
                // Modalı göster
                new bootstrap.Modal(modal).show();
                
                // Modal kapandığında DOM'dan kaldır ve servis detay modalını tekrar aç
                modal.addEventListener('hidden.bs.modal', function() {
                    document.body.removeChild(modal);
                    // Eğer servis ID varsa, servis detay modalını tekrar aç
                    if (servisId) {
                        servisDetay(servisId);
                    }
                });
            });
    }

    // Modal kapatıldığında içeriği temizle
    document.getElementById('hizliSatisModal').addEventListener('hidden.bs.modal', function() {
        this.querySelector('.modal-body').innerHTML = '';
    });
    </script>

    <?php require_once 'includes/footer.php'; ?>
</body>
</html> 