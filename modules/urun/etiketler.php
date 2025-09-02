<?php
require_once '../../includes/config.php';

$ids = isset($_POST['ids']) ? $_POST['ids'] : [];
$where = empty($ids) ? '' : 'WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')';
$sql = "SELECT * FROM urunler $where ORDER BY id DESC";
$stmt = $conn->query($sql);
$urunler = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Etiket Yazdır</title>
    <style>
        @page {
            width: 59mm;
            height: 30mm;
            margin: 0;
        }
        body {
            margin: 0;
            padding: 0;
            width: 59mm;
            height: 30mm;
            font-family: Arial, sans-serif;
        }
        .etiket {
            width: 59mm;
            height: 30mm;
            page-break-after: always;
            padding: 0mm;
            box-sizing: border-box;
            background-color: #ffebee; /* Açık kırmızı - etiket sınırları */
            border: 1px dashed #f44336; /* Kırmızı kesikli çizgi - etiket kenarları */
            position: relative;
            overflow: hidden;
        }
        .etiket-icerik {
            position: absolute;
            transform-origin: top left;
            width: 59mm;
            height: 30mm;

            text-align: center;
            font-size: 8pt;
            line-height: 1.2;
            background-color: #e3f2fd; /* Açık mavi - içerik alanı */
            border: 1px dashed #2196f3; /* Mavi kesikli çizgi - içerik sınırları */
            padding: 1mm;
            box-sizing: border-box;
        }
        .urun-adi {
            font-weight: bold;
            margin-bottom: 0mm;
            font-size: 7pt;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            background-color: #f1f8e9; /* Açık yeşil - ürün adı alanı */
            padding: 0.5mm;
        }
        .marka-model {
            margin-bottom: 0mm;
            font-size: 8pt;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            background-color: #fff3e0; /* Açık turuncu - marka/model alanı */
            padding: 0.5mm;
        }
        .barcode {
            width: 100%;
            height: 13mm;
            margin: 0,5mm 0;
            background-color: #f3e5f5; /* Açık mor - barkod alanı */
            padding: 0.5mm;
        }
        .no-print {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: #f8f9fa;
            padding: 15px;
            border-bottom: 1px solid #dee2e6;
            z-index: 1000;
        }
        .print-options {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
        }
        .print-options label {
            margin: 0;
        }
        .print-options input {
            width: 80px;
            padding: 5px;
        }
        .content-wrapper {
            margin-top: 100px;
        }
        @media print {
            /* Yazdırma sırasında arka plan renklerini ve kenarlıkları kaldır */
            .etiket, .etiket-icerik, .urun-adi, .marka-model, .barcode {
                background-color: transparent !important;
                border: none !important;
            }
            .no-print { display: none; }
            .content-wrapper { margin-top: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h4 style="margin: 0;">Etiket Yazdırma</h4>
            <div>
                <button onclick="window.print()" class="btn btn-primary">Yazdır</button>
                <button onclick="window.close()" class="btn btn-secondary">Kapat</button>
            </div>
        </div>
        <div class="print-options">
            <table class="table table-sm" style="max-width: 600px;">
                <thead>
                    <tr>
                        <th>Ürün</th>
                        <th>Stok</th>
                        <th>Yazdırılacak Adet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($urunler as $urun): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($urun['ad']); ?></td>
                        <td><?php echo $urun['stok_adedi']; ?></td>
                        <td>
                            <input type="number" 
                                   class="form-control form-control-sm adet-input" 
                                   data-urun-id="<?php echo $urun['id']; ?>"
                                   value="<?php echo $urun['stok_adedi']; ?>" 
                                   min="1" 
                                   style="width: 80px;">
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="content-wrapper">
        <?php foreach ($urunler as $urun): ?>
        <div class="etiket-grup" data-urun-id="<?php echo $urun['id']; ?>">
            <?php for ($i = 0; $i < $urun['stok_adedi']; $i++): ?>
            <div class="etiket">
                <div class="etiket-icerik">
                    <div style="display: flex; align-items: center; margin-bottom: 1mm;">
                        <img src="../../assets/images/tt.png" style="height: 8mm; width: auto; margin-right: 1mm;">
                        <div style="flex: 1;">
                            <div class="urun-adi"><?php echo htmlspecialchars($urun['ad']); ?></div>
                            <div class="marka-model"><?php 
                                $marka_model = trim(htmlspecialchars($urun['marka'] . ' ' . $urun['model']));
                                echo $marka_model ? $marka_model : '&nbsp;';
                            ?></div>
                        </div>
                    </div>
                    <div style="text-align: center; margin-bottom: 1mm; font-weight: bold; font-size: 8pt;">
                        <?php echo number_format($urun['satis_fiyati'], 2); ?> ₺
                    </div>
                    <svg class="barcode"
                         jsbarcode-format="CODE128"
                         jsbarcode-value="<?php echo htmlspecialchars($urun['barkod'] ?: $urun['stok_no']); ?>"
                         jsbarcode-textmargin="0"
                         jsbarcode-height="30"
                         jsbarcode-width="1"
                         jsbarcode-fontSize="8"
                         jsbarcode-margin="5">
                    </svg>
                </div>
            </div>
            <?php endfor; ?>
        </div>
        <?php endforeach; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <script>
        window.addEventListener('load', function() {
            JsBarcode(".barcode").init();
            
            // Adet değişikliğini dinle
            document.querySelectorAll('.adet-input').forEach(input => {
                input.addEventListener('change', function() {
                    const urunId = this.dataset.urunId;
                    const yeniAdet = parseInt(this.value);
                    const etiketGrup = document.querySelector(`.etiket-grup[data-urun-id="${urunId}"]`);
                    const ornekEtiket = etiketGrup.querySelector('.etiket');
                    
                    // Mevcut etiketleri temizle
                    etiketGrup.innerHTML = '';
                    
                    // Yeni adet kadar etiket oluştur
                    for (let i = 0; i < yeniAdet; i++) {
                        etiketGrup.appendChild(ornekEtiket.cloneNode(true));
                    }
                    
                    // Barkodları yeniden oluştur
                    JsBarcode(".barcode").init();
                });
            });
        });
    </script>
</body>
</html>