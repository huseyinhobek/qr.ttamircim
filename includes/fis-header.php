<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fiş Yazdır</title>
    <style>
        @media print {
            @page {
                margin: 0;
                size: 80mm 297mm;  /* Fiş yazıcısı için standart ölçü */
            }
            body {
                margin: 5mm;
                font-family: Arial, sans-serif;
                font-size: 12px;
            }
            .fis-content {
                width: 70mm;
            }
            .no-print {
                display: none;
            }
        }
        /* Normal ekran görünümü için stiller */
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 10px;
        }
        .fis-content {
            max-width: 80mm;
            margin: 0 auto;
        }
    </style>
    <script>
        // Sayfa yüklendiğinde otomatik yazdır
        window.onload = function() {
            window.print();
            // Yazdırma işlemi tamamlandığında pencereyi kapat
            window.onafterprint = function() {
                window.close();
            };
        }
    </script>
</head>
<body> 