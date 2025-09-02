<?php
require_once 'includes/config.php';
require_once 'includes/currency.php';
checkLogin();

// Arama motoru meta etiketleri
echo '<meta name="robots" content="noindex, nofollow, noarchive">';
echo '<meta name="googlebot" content="noindex, nofollow, noarchive">';

// Dolar kurunu al
$dolar_kuru = getTCMBDolarKuru();
?>
<!-- config.php ve meta kısmı aynı kalabilir -->

<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Müşteri Bilgilendirme</title>

  <!-- Google Font: Orbitron -->
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;600&display=swap" rel="stylesheet">

  <!-- FontAwesome & Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      margin: 0;
      padding: 0;
      font-family: 'Orbitron', sans-serif;
      background: linear-gradient(to right, #0f2027, #203a43, #2c5364);
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      color: #fff;
    }

    .logo img {
      max-height: 90px;
      margin-bottom: 30px;
      filter: drop-shadow(0 0 5px rgba(255, 255, 255, 0.3));
    }

    .card-container {
      background-color: rgba(255, 255, 255, 0.05);
      padding: 40px 30px;
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
      max-width: 500px;
      width: 90%;
      backdrop-filter: blur(8px);
    }

    .info-item {
      font-size: 1.7rem;
      margin: 20px 0;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 15px;
      flex-wrap: wrap;
    }

    .info-item i {
      font-size: 2rem;
      color: #00d1ff;
    }

    @media (max-width: 768px) {
      .info-item {
        font-size: 1.4rem;
      }
      .info-item i {
        font-size: 1.6rem;
      }
    }
  </style>
</head>
<body>

  <div class="logo">
    <img src="assets/images/logo.png" alt="Telefon Tamircim">
  </div>

  <div class="card-container">
    <div class="info-item">
      <i class="fas fa-clock"></i> <span id="saat">--:--:--</span>
    </div>
    <div class="info-item">
      <i class="fas fa-calendar-day"></i> <span id="tarih">Yükleniyor...</span>
    </div>
    <div class="info-item">
      <i class="fas fa-map-marker-alt"></i> Kahramankazan, Ankara
    </div>
    <div class="info-item">
      <i class="fas fa-cloud-sun"></i> 32°C Güneşli
    </div>
  </div>

  <script>
    function saatTarihGuncelle() {
      const now = new Date();
      const saat = now.toLocaleTimeString('tr-TR');
      const tarih = now.toLocaleDateString('tr-TR', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
      });

      document.getElementById('saat').textContent = saat;
      document.getElementById('tarih').textContent = tarih;
    }

    setInterval(saatTarihGuncelle, 1000);
    saatTarihGuncelle();
  </script>

</body>
</html>
