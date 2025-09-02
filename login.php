<?php
require_once 'includes/config.php';

// Hata ayıklama için
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Zaten giriş yapmışsa ana sayfaya yönlendir
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$debug_info = ''; // Debug bilgileri için değişken

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    try {
        // firma_personelleri tablosundan kullanıcıyı ara
        $stmt = $conn->prepare("SELECT * FROM firma_personelleri WHERE kullanici_adi = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            $error = 'Kullanıcı bulunamadı';
        } else {
            // Debug bilgilerini değişkene ata
            $debug_info = "<pre>";
            $debug_info .= "Girilen şifre: " . $password . "\n";
            $debug_info .= "Veritabanındaki hash: " . $user['sifre'] . "\n";
            $debug_info .= "password_verify sonucu: " . (password_verify($password, $user['sifre']) ? 'true' : 'false') . "\n";
            $debug_info .= "</pre>";
            
            if (password_verify($password, $user['sifre'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['ad_soyad'];
                $_SESSION['user_type'] = $user['yetki'];
                $_SESSION['firma_id'] = $user['firma_id']; // Firma ID'sini session'a ekle
                
                header('Location: index.php');
                exit();
            } else {
                $error = 'Şifre hatalı';
            }
        }
    } catch(PDOException $e) {
        $error = 'Bir hata oluştu: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş Yap - Teknik Servis Takip</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #1a1a1a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            position: relative;
            overflow: hidden;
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

        @keyframes backgroundMove {
            0% {
                transform: translate(-50%, -50%) rotate(0deg);
            }
            100% {
                transform: translate(-50%, -50%) rotate(360deg);
            }
        }

        .container {
            position: relative;
            z-index: 1;
            width: 100%;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .row {
            width: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
        }

        .col-md-12 {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 0;
        }

        .login-container {
            background: rgba(33, 37, 41, 0.95);
            border-radius: 15px;
            box-shadow: 0 0 30px rgba(0, 123, 255, 0.2);
            padding: 2rem;
            width: 100%;
            max-width: 400px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: fadeInUp 0.8s ease-out;
            margin: 20px;
        }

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

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
            color: #fff;
        }

        .login-header .logo {
            width: 300px;
            height: auto;
            margin-bottom: 1rem;
            animation: fadeInDown 1s ease-out;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-header i {
            font-size: 3rem;
            color: #007bff;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }

        .form-control {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #fff;
            transition: all 0.3s ease;
            height: 45px;
        }

        .form-control:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #007bff;
            box-shadow: 0 0 10px rgba(0, 123, 255, 0.3);
            color: #fff;
        }

        .form-label {
            color: #fff;
            font-weight: 500;
        }

        .input-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .input-group-text {
            background: transparent;
            border-color: rgba(255, 255, 255, 0.1);
            color: #007bff;
            width: 45px;
            justify-content: center;
        }

        .btn-login {
            background: linear-gradient(45deg, #007bff, #00bfff);
            border: none;
            font-weight: 600;
            padding: 0.8rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            height: 50px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 123, 255, 0.4);
        }

        .btn-login::after {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
            transform: rotate(45deg);
            animation: buttonGlow 2s linear infinite;
        }

        @keyframes buttonGlow {
            0% {
                transform: rotate(45deg) translateX(-100%);
            }
            100% {
                transform: rotate(45deg) translateX(100%);
            }
        }

        .alert {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.3);
            color: #ff6b6b;
            animation: shake 0.5s ease-in-out;
            margin-bottom: 1.5rem;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }

        ::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }

        .text-muted {
            color: rgba(255, 255, 255, 0.6) !important;
        }

        h2 {
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="animated-bg"></div>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="login-container">
                    <div class="login-header">
                        <img src="/assets/images/ttamircim.png" alt="TTamircim Logo" class="logo">
                        <p class="text-muted">Sisteme giriş yapın</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="login-form">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" name="username" class="form-control" placeholder="Kullanıcı Adı" required>
                        </div>

                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" name="password" class="form-control" placeholder="Şifre" required>
                        </div>

                        <button type="submit" class="btn btn-login w-100">
                            <i class="fas fa-sign-in-alt me-2"></i>
                            Giriş Yap
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form gönderildiğinde loading efekti
        document.querySelector('form').addEventListener('submit', function(e) {
            const btn = this.querySelector('.btn-login');
            btn.innerHTML = '<i class="fas fa-circle-notch fa-spin me-2"></i> Giriş Yapılıyor...';
            btn.disabled = true;
        });

        // Input alanlarına focus efekti
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
                this.parentElement.style.transition = 'all 0.3s ease';
            });

            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html> 