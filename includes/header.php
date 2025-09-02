<?php 
require_once 'config.php';
checkLogin();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teknik Servis Takip</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="assets/favicon/favicon.ico">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon/favicon-32x32.png">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/favicon/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/favicon/android-chrome-192x192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="assets/favicon/android-chrome-512x512.png">

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Bootstrap Bundle JS (Popper dahil) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand me-5" href="/index.php">
                <img src="/assets/images/logo.png" alt="Teknik Servis Logo" class="header-logo" style="max-height: 40px; width: auto;">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto flex-nowrap">
                    <li class="nav-item">
                        <a class="nav-link" href="/index.php">Ana Sayfa</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="teknikServisDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-tools"></i> Teknik Servis
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/modules/servis/yeni-kayit.php">Yeni Kayıt</a></li>
                            <li><a class="dropdown-item" href="/modules/servis/servis-listesi.php">Servis Listesi</a></li>
                            <li><a class="dropdown-item" href="/modules/servis/siparisler.php">Siparişler</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/modules/musteri/musteriler.php">Müşteriler</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/modules/urun/urunler.php">Ürünler</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-cash-register"></i> Kasa
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/modules/kasa/kasa.php">Kasa Hareketleri</a></li>
                            <?php if ($_SESSION['user_type'] == 'admin_personel'): ?>
                            <li><a class="dropdown-item" href="/modules/kasa/rapor.php">Kasa Raporu</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/modules/veresiye/veresiye-listesi.php">Veresiye</a>
                    </li>

 
                    <?php if ($_SESSION['user_type'] == 'admin_personel'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/modules/servis/prim-hesaplama.php">
                            <i class="fas fa-calculator"></i> Prim Hesaplama
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="profilDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/modules/personel/profil.php">Profil</a></li>
                            <?php if ($_SESSION['user_type'] == 'admin_personel'): ?>
                                <li><a class="dropdown-item" href="/modules/personel/personel-listesi.php">Personel Yönetimi</a></li>
                                <li><a class="dropdown-item" href="/modules/personel/maas-odeme.php">Maaş Ödemesi</a></li>
                                <li><a class="dropdown-item" href="/blog-yonetimi.php">Blog Yönetimi</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/logout.php">Çıkış Yap</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 