<?php
require_once '../../includes/config.php';
require_once '../../includes/currency.php';
checkLogin();

// Sadece yöneticiler erişebilir
if ($_SESSION['user_type'] != 'admin_personel') {
    exit('Yetkisiz erişim');
}

// Personel listesini getir
$stmt = $conn->query("SELECT id, ad_soyad, prim_orani FROM personel WHERE yetki IN ('personel', 'admin_personel') ORDER BY ad_soyad");
$personeller = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tarih filtresi
$baslangic = $_GET['baslangic'] ?? date('Y-m-01'); // Ayın başı
$bitis = $_GET['bitis'] ?? date('Y-m-t'); // Ayın sonu

// Prim durumu filtresi
$prim_durumu = $_GET['prim_durumu'] ?? 'ODENMEDI';

// Servis kayıtlarını getir
$sql = "SELECT s.*, 
        COALESCE(s.ucret, s.tahmini_ucret) as gercek_ucret, 
        m.ad_soyad as musteri_adi, 
        COALESCE(sip.maliyet_usd, 0) as maliyet_usd
        FROM servis_kayitlari s
        LEFT JOIN musteriler m ON s.musteri_id = m.id
        LEFT JOIN siparisler sip ON s.id = sip.servis_id
        WHERE s.kayit_tarihi BETWEEN ? AND ?
        AND s.durum NOT IN ('IADE_EDILECEK', 'IADE_EDILDI')";  // İade durumlarını hariç tut

$params = [$baslangic . ' 00:00:00', $bitis . ' 23:59:59'];

if ($prim_durumu == 'ODENMEDI') {
    $sql .= " AND (s.prim_odendi = 0 OR s.prim_odendi IS NULL)";
} elseif ($prim_durumu == 'ODENDI') {
    $sql .= " AND s.prim_odendi = 1";
}

$sql .= " ORDER BY s.kayit_tarihi DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$kayitlar = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prim ödemesi işlemi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'prim_ode') {
    try {
        $conn->beginTransaction();

        // Seçili kayıtları al
        $kayit_ids = isset($_POST['kayit_ids']) ? (array)$_POST['kayit_ids'] : [];
        $personel_id = $_POST['personel_id'];
        $baslangic = $_POST['baslangic'];
        $bitis = $_POST['bitis'];
        $toplam_prim = floatval($_POST['toplam_prim']);

        if (empty($kayit_ids)) {
            throw new Exception("Ödeme yapılacak kayıt seçilmedi!");
        }

        // Seçili kayıtları güncelle
        $sql = "UPDATE servis_kayitlari SET 
                prim_odendi = 1,
                prim_odeme_tarihi = NOW()
                WHERE id IN (" . implode(',', array_map('intval', $kayit_ids)) . ")";
        $conn->query($sql);

        // Kasa hareketi ekle
        $sql = "INSERT INTO kasa_hareketleri (
            tip, kategori, tutar, aciklama, tarih, personel_id, referans_tip, referans_id
        ) VALUES (
            'GIDER', 
            'PRIM', 
            :tutar, 
            :aciklama,
            NOW(),
            :personel_id,
            'PRIM',
            :personel_id
        )";

        // Personel adını al
        $stmt = $conn->prepare("SELECT ad_soyad FROM personel WHERE id = ?");
        $stmt->execute([$personel_id]);
        $personel = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $aciklama = sprintf(
            "%s - %s tarihleri arası prim ödemesi (%s)", 
            date('d.m.Y', strtotime($baslangic)),
            date('d.m.Y', strtotime($bitis)),
            $personel['ad_soyad']
        );

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':tutar' => $toplam_prim,
            ':aciklama' => $aciklama,
            ':personel_id' => $personel_id
        ]);

        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Prim ödemesi başarıyla gerçekleştirildi.'
        ]);
        exit;

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
        exit;
    }
}

require_once '../../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Prim Hesaplama</h5>
                </div>
                <div class="card-body">
                    <!-- Personel Seçimi -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <label class="form-label"><strong>Personel Seçimi</strong></label>
                            <select id="personelSecimi" class="form-select">
                                <option value="">Personel Seçiniz</option>
                                <?php foreach ($personeller as $personel): ?>
                                <option value="<?php echo $personel['id']; ?>" data-prim-orani="<?php echo $personel['prim_orani']; ?>">
                                    <?php echo h($personel['ad_soyad']); ?> (Prim: %<?php echo $personel['prim_orani']; ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Filtreler -->
                    <form method="get" class="row g-3 mb-4">
                        <div class="col-md-3">
                            <label class="form-label">Başlangıç Tarihi</label>
                            <input type="date" name="baslangic" class="form-control" value="<?php echo $baslangic; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Bitiş Tarihi</label>
                            <input type="date" name="bitis" class="form-control" value="<?php echo $bitis; ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Prim Durumu</label>
                            <select name="prim_durumu" class="form-select">
                                <option value="ODENMEDI" <?php echo $prim_durumu == 'ODENMEDI' ? 'selected' : ''; ?>>Ödenmedi</option>
                                <option value="ODENDI" <?php echo $prim_durumu == 'ODENDI' ? 'selected' : ''; ?>>Ödendi</option>
                                <option value="TUMU" <?php echo $prim_durumu == 'TUMU' ? 'selected' : ''; ?>>Tümü</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">Filtrele</button>
                        </div>
                    </form>

                    <?php if (!empty($kayitlar)): ?>
                    <form method="post" id="primOdemeForm">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th><input type="checkbox" id="tumunuSec"></th>
                                        <th>Tarih</th>
                                        <th>Müşteri</th>
                                        <th>Cihaz</th>
                                        <th>Arıza</th>
                                        <th>Malzeme ($)</th>
                                        <th>Tahmini Ücret</th>
                                        <th>Durum</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($kayitlar as $kayit): ?>
                                    <tr>
                                        <td>
                                            <?php if ($kayit['prim_odendi'] != 1): ?>
                                            <input type="checkbox" name="kayit_ids[]" value="<?php echo $kayit['id']; ?>" class="kayit-checkbox">
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d.m.Y', strtotime($kayit['kayit_tarihi'])); ?></td>
                                        <td><?php echo h($kayit['musteri_adi']); ?></td>
                                        <td><?php echo h($kayit['marka'] . ' ' . $kayit['model']); ?></td>
                                        <td><?php echo h($kayit['ariza']); ?></td>
                                        <td>
                                            <input type="number" class="form-control form-control-sm malzeme-usd" 
                                                   value="<?php echo h($kayit['maliyet_usd']); ?>" 
                                                   data-kayit-id="<?php echo $kayit['id']; ?>"
                                                   step="0.01" min="0"
                                                   <?php echo $kayit['prim_odendi'] == 1 ? 'disabled' : ''; ?>>
                                        </td>
                                        <td><?php echo number_format($kayit['tahmini_ucret'], 2); ?> ₺</td>
                                        <td>
                                            <?php if ($kayit['prim_odendi'] == 1): ?>
                                                <span class="badge bg-success">Ödendi</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Ödenmedi</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="text-end mt-3">
                            <button type="button" id="primHesaplaBtn" class="btn btn-primary" disabled>
                                Seçili Primleri Hesapla
                            </button>
                            <button type="submit" name="prim_ode" class="btn btn-success" disabled>
                                Seçili Primleri Öde
                            </button>
                        </div>
                    </form>
                    <?php else: ?>
                        <p class="text-muted">Kayıt bulunamadı.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Prim Hesaplama Modal -->
<div class="modal fade" id="primHesaplamaModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Prim Hesaplama Detayı</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table" id="primDetayTable">
                        <thead>
                            <tr>
                                <th>Müşteri</th>
                                <th>Cihaz</th>
                                <th>Arıza</th>
                                <th>Malzeme ($)</th>
                                <th>Malzeme (₺)</th>
                                <th>Tahmini Ücret</th>
                                <th>Kar</th>
                                <th>Prim</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="7" class="text-end"><strong>Toplam Prim:</strong></td>
                                <td><strong id="toplamPrimTutari">0.00 ₺</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-success" id="modalPrimOde">Primleri Öde</button>
            </div>
        </div>
    </div>
</div>

<script>
// Personel seçimi değiştiğinde
$('#personelSecimi').change(function() {
    const personelId = $(this).val();
    const primOrani = $(this).find('option:selected').data('prim-orani');
    
    // Personel seçili değilse butonları devre dışı bırak
    $('#primHesaplaBtn, [name="prim_ode"]').prop('disabled', !personelId);
    
    // Tüm checkboxları temizle
    $('.kayit-checkbox').prop('checked', false);
    $('#tumunuSec').prop('checked', false);
});

// Tümünü seç/kaldır
$('#tumunuSec').change(function() {
    if ($('#personelSecimi').val()) {
        $('.kayit-checkbox').prop('checked', this.checked);
        updateButtons();
    } else {
        $(this).prop('checked', false);
        alert('Lütfen önce personel seçimi yapın.');
    }
});

// Checkbox değişimlerini takip et
$(document).on('change', '.kayit-checkbox', function() {
    if (!$('#personelSecimi').val()) {
        $(this).prop('checked', false);
        alert('Lütfen önce personel seçimi yapın.');
        return;
    }
    updateButtons();
});

// Butonları güncelle
function updateButtons() {
    const seciliKayitlar = $('.kayit-checkbox:checked').length;
    $('#primHesaplaBtn, [name="prim_ode"]').prop('disabled', seciliKayitlar === 0 || !$('#personelSecimi').val());
}

// Malzeme USD değişikliği
$(document).on('change', '.malzeme-usd', function() {
    const kayitId = $(this).data('kayit-id');
    const malzemeUsd = $(this).val();
    
    // Hem servis kaydını hem de siparişi güncelle
    $.post('update-servis-malzeme.php', {
        kayit_id: kayitId,
        malzeme_usd: malzemeUsd
    }).done(function(response) {
        if (!response.success) {
            alert('Hata: ' + response.error);
        }
    });
});

// Prim hesaplama butonu
$('#primHesaplaBtn').click(function() {
    const personelId = $('#personelSecimi').val();
    const primOrani = $('#personelSecimi').find('option:selected').data('prim-orani');
    const dolarKuru = <?php echo getTCMBDolarKuru(); ?>;
    let toplamPrim = 0;
    
    // Modal tablosunu temizle
    const tbody = $('#primDetayTable tbody').empty();
    
    // Seçili kayıtları döngüye al
    $('.kayit-checkbox:checked').each(function() {
        const row = $(this).closest('tr');
        const musteri = row.find('td:eq(2)').text();
        const cihaz = row.find('td:eq(3)').text();
        const ariza = row.find('td:eq(4)').text();
        const malzemeUsd = parseFloat(row.find('.malzeme-usd').val()) || 0;
        const malzemeTl = malzemeUsd * dolarKuru;
        const tahminiUcret = parseFloat(row.find('td:eq(6)').text().replace(/[^0-9.-]+/g, '')) || 0;
        const kar = tahminiUcret - malzemeTl;
        const prim = kar * (primOrani / 100);
        
        // Toplam prime ekle
        toplamPrim += prim;
        
        // Tabloya satır ekle
        tbody.append(`
            <tr>
                <td>${musteri}</td>
                <td>${cihaz}</td>
                <td>${ariza}</td>
                <td>${malzemeUsd.toFixed(2)} $</td>
                <td>${malzemeTl.toFixed(2)} ₺</td>
                <td>${tahminiUcret.toFixed(2)} ₺</td>
                <td>${kar.toFixed(2)} ₺</td>
                <td>${prim.toFixed(2)} ₺</td>
            </tr>
        `);
    });
    
    // Toplam prim tutarını güncelle
    $('#toplamPrimTutari').text(toplamPrim.toFixed(2) + ' ₺');
    
    // Modalı göster
    new bootstrap.Modal('#primHesaplamaModal').show();
});

// Prim öde butonu tıklandığında
function primOde(kayitIds, toplamPrim) {
    if (!confirm('Seçili kayıtlar için prim ödemesi yapmak istediğinize emin misiniz?')) {
        return;
    }

    const formData = new FormData();
    formData.append('action', 'prim_ode');
    formData.append('kayit_ids', kayitIds);
    formData.append('personel_id', document.getElementById('personelSecimi').value);
    formData.append('baslangic', document.querySelector('input[name="baslangic"]').value);
    formData.append('bitis', document.querySelector('input[name="bitis"]').value);
    formData.append('toplam_prim', toplamPrim);

    fetch('prim-hesaplama.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            window.location.reload();
        } else {
            alert('Hata: ' + data.error);
        }
    })
    .catch(error => {
        alert('Bir hata oluştu: ' + error.message);
    });
}

// Modal içindeki prim öde butonu
document.getElementById('modalPrimOde').addEventListener('click', function() {
    const kayitIds = [];
    const toplamPrim = parseFloat(document.getElementById('toplamPrimTutari').textContent.replace(/[^0-9.-]+/g, '')) || 0;
    
    document.querySelectorAll('input[name="kayit_ids[]"]:checked').forEach(checkbox => {
        kayitIds.push(checkbox.value);
    });

    primOde(kayitIds, toplamPrim);
});

// Form submit butonu için event listener
document.querySelector('button[name="prim_ode"]').addEventListener('click', function(e) {
    e.preventDefault();
    
    const kayitIds = [];
    let toplamPrim = 0;
    const dolarKuru = <?php echo getTCMBDolarKuru(); ?>;
    const primOrani = parseFloat($('#personelSecimi').find('option:selected').data('prim-orani')) || 0;
    
    document.querySelectorAll('input[name="kayit_ids[]"]:checked').forEach(checkbox => {
        kayitIds.push(checkbox.value);
        const row = checkbox.closest('tr');
        const malzemeUsd = parseFloat(row.querySelector('.malzeme-usd').value) || 0;
        const malzemeTl = malzemeUsd * dolarKuru;
        const tahminiUcret = parseFloat(row.querySelector('td:nth-child(7)').textContent.replace(/[^0-9.-]+/g, '')) || 0;
        const kar = tahminiUcret - malzemeTl;
        const prim = kar * (primOrani / 100);
        toplamPrim += prim;
    });

    if (kayitIds.length === 0) {
        alert('Lütfen prim ödemesi yapılacak kayıtları seçin!');
        return;
    }

    primOde(kayitIds, toplamPrim);
});
</script>

<?php require_once '../../includes/footer.php'; ?> 