<?php include '../../includes/header.php'; 

// Durum parametresini kontrol et
$durum = isset($_GET['durum']) ? $_GET['durum'] : 'BEKLEMEDE';

// Geçerli durumları tanımla
$gecerliDurumlar = ['BEKLEMEDE', 'SIPARIS_VERILDI', 'TAMAMLANDI'];

// Durum parametresi boş string ise tüm durumları göster
if ($durum === '') {
    // Durum boş bırakılacak, tüm durumlar gösterilecek
} 
// Durum geçerli değilse varsayılan olarak BEKLEMEDE'yi kullan
else if (!in_array($durum, $gecerliDurumlar)) {
    $durum = 'BEKLEMEDE';
}
?>

<!-- DataTables CSS ve JS -->
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Siparişler</h3>
                        <div class="d-flex gap-2">
                            <select class="form-select" id="durumFiltre" style="width: 200px;">
                                <option value="">Tüm Durumlar</option>
                                <option value="BEKLEMEDE" selected>Beklemede</option>
                                <option value="SIPARIS_VERILDI">Sipariş Verildi</option>
                                <option value="TAMAMLANDI">Tamamlandı</option>
                            </select>
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#yeniSiparisModal">
                                <i class="fas fa-plus"></i> Yeni Sipariş
                            </button>
                            <div class="btn-group">
                                <button type="button" class="btn btn-warning dropdown-toggle" data-bs-toggle="dropdown">
                                    <i class="fas fa-edit"></i> Toplu İşlem
                                </button>
                                <ul class="dropdown-menu">
                                    <li><h6 class="dropdown-header">Durum Güncelle</h6></li>
                                    <li><a class="dropdown-item durumGuncelle" href="#" data-durum="BEKLEMEDE">Beklemede</a></li>
                                    <li><a class="dropdown-item durumGuncelle" href="#" data-durum="SIPARIS_VERILDI">Sipariş Verildi</a></li>
                                    <li><a class="dropdown-item durumGuncelle" href="#" data-durum="TAMAMLANDI">Tamamlandı</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="#" id="topluSil">Seçilenleri Sil</a></li>
                                </ul>
                            </div>
                            <button type="button" class="btn btn-success" id="whatsappGonder">
                                <i class="fab fa-whatsapp"></i> WhatsApp'a Gönder
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover" id="siparislerTable">
                            <thead>
                                <tr>
                                    <th style="width: 50px;"><input type="checkbox" id="tumunuSec"></th>
                                    <th>Tarih</th>
                                    <th>Marka</th>
                                    <th>Model</th>
                                    <th>Sipariş Ürün</th>
                                    <th>Maliyet ($)</th>
                                    <th>Durum</th>
                                    <th style="width: 100px;">İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // SQL sorgusunu durum parametresine göre ayarla
                                if ($durum === '') {
                                    // Tüm durumlar için
                                    $sql = "SELECT * FROM siparisler ORDER BY siparis_tarihi DESC";
                                } else {
                                    // Belirli bir durum için
                                    $sql = "SELECT * FROM siparisler WHERE durum = :durum ORDER BY siparis_tarihi DESC";
                                }
                                
                                $stmt = $conn->prepare($sql);
                                if ($durum !== '') {
                                    $stmt->bindParam(':durum', $durum);
                                }
                                $stmt->execute();

                                while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    $siparisData = [
                                        'id' => $row['id'],
                                        'marka' => $row['marka'],
                                        'model' => $row['model'],
                                        'siparis_urun' => $row['siparis_urun'],
                                        'maliyet_usd' => $row['maliyet_usd']
                                    ];
                                    
                                    $durumClass = 
                                        $row['durum'] == 'BEKLEMEDE' ? 'warning' :
                                        ($row['durum'] == 'SIPARIS_VERILDI' ? 'info' :
                                        ($row['durum'] == 'TAMAMLANDI' ? 'primary' : 'secondary'));
                                    
                                    $durumText = 
                                        $row['durum'] == 'BEKLEMEDE' ? 'Beklemede' :
                                        ($row['durum'] == 'SIPARIS_VERILDI' ? 'Sipariş Verildi' :
                                        ($row['durum'] == 'TAMAMLANDI' ? 'Tamamlandı' : $row['durum']));
                                    
                                    echo "<tr data-durum='{$row['durum']}'>";
                                    echo "<td><input type='checkbox' class='siparis-sec' value='" . 
                                         htmlspecialchars(json_encode($siparisData), ENT_QUOTES, 'UTF-8') . 
                                         "'></td>";
                                    echo "<td>" . date('d.m.Y H:i', strtotime($row['siparis_tarihi'])) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['marka']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['model']) . "</td>";
                                    echo "<td>" . htmlspecialchars($row['siparis_urun']) . "</td>";
                                    echo "<td>
                                            <input type='number' class='form-control form-control-sm maliyet-usd' 
                                                   value='" . htmlspecialchars($row['maliyet_usd']) . "' 
                                                   data-id='{$row['id']}'
                                                   step='0.01' min='0'>
                                          </td>";
                                    echo "<td>
                                            <select class='form-select form-select-sm durumSelect' data-id='{$row['id']}'>
                                                <option value='BEKLEMEDE'" . ($row['durum'] == 'BEKLEMEDE' ? ' selected' : '') . ">Beklemede</option>
                                                <option value='SIPARIS_VERILDI'" . ($row['durum'] == 'SIPARIS_VERILDI' ? ' selected' : '') . ">Sipariş Verildi</option>
                                                <option value='TAMAMLANDI'" . ($row['durum'] == 'TAMAMLANDI' ? ' selected' : '') . ">Tamamlandı</option>
                                            </select>
                                          </td>";
                                    echo "<td>
                                            <button type='button' class='btn btn-sm btn-danger siparisSil' data-id='{$row['id']}'>
                                                <i class='fas fa-trash'></i>
                                            </button>
                                          </td>";
                                    echo "</tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Yeni Sipariş Modal -->
<div class="modal fade" id="yeniSiparisModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Sipariş Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Servis Kaydı Seçin</label>
                    <select class="form-select" id="servisKaydi">
                        <option value="">Seçiniz...</option>
                        <?php
                        $sql = "SELECT s.id, s.tt_no, s.marka, s.model, m.ad_soyad as musteri_adi 
                               FROM servis_kayitlari s
                               LEFT JOIN musteriler m ON s.musteri_id = m.id
                               WHERE s.durum != 'TESLIM_EDILDI' 
                               ORDER BY s.kayit_tarihi DESC";
                        $stmt = $conn->prepare($sql);
                        $stmt->execute();
                        
                        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            $optionText = sprintf('%s - %s %s (%s)',
                                $row['tt_no'],
                                $row['marka'],
                                $row['model'],
                                $row['musteri_adi']
                            );
                            printf('<option value="%d" data-marka="%s" data-model="%s">%s</option>',
                                $row['id'],
                                htmlspecialchars($row['marka'], ENT_QUOTES),
                                htmlspecialchars($row['model'], ENT_QUOTES),
                                htmlspecialchars($optionText, ENT_QUOTES)
                            );
                        }
                        ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Sipariş Edilecek Parça</label>
                    <input type="text" class="form-control" id="siparisUrun" placeholder="Örn: Samsung A23 Batarya">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" class="btn btn-primary" id="siparisKaydet">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<!-- DataTables ve diğer JS dosyaları -->
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // DataTables başlat
    let table = new DataTable('#siparislerTable', {
        language: {
            url: '//cdn.datatables.net/plug-ins/1.10.24/i18n/Turkish.json'
        },
        pageLength: 25,
        order: [[1, 'desc']]
    });

    // Durum filtreleme
    $('#durumFiltre').on('change', function() {
        let durum = $(this).val();
        
        // Seçilen duruma göre URL'i güncelle ve sayfayı yeniden yükle
        if (durum) {
            window.location.href = `?durum=${durum}`;
        } else {
            window.location.href = '?durum=';
        }
    });

    // Sayfa yüklendiğinde URL'deki durum parametresine göre filtre seçimini ayarla
    const urlParams = new URLSearchParams(window.location.search);
    const durumParam = urlParams.get('durum');
    
    // Durum parametresi varsa veya boş string ise onu kullan
    if (durumParam !== null) {
        $('#durumFiltre').val(durumParam);
    } else {
        // Durum parametresi hiç yoksa varsayılan olarak "Beklemede"
        $('#durumFiltre').val('BEKLEMEDE');
        window.location.href = '?durum=BEKLEMEDE';
    }

    // Tekil durum güncelleme
    $('.durumSelect').on('change', function() {
        const siparisId = $(this).data('id');
        const yeniDurum = $(this).val();
        
        durumGuncelle([siparisId], yeniDurum);
    });

    // Toplu durum güncelleme
    $('.durumGuncelle').on('click', function(e) {
        e.preventDefault();
        const yeniDurum = $(this).data('durum');
        const seciliIds = [];
        
        $('.siparis-sec:checked').each(function() {
            const siparisData = JSON.parse($(this).val());
            seciliIds.push(siparisData.id);
        });

        if (seciliIds.length === 0) {
            alert('Lütfen en az bir sipariş seçin');
            return;
        }

        durumGuncelle(seciliIds, yeniDurum);
    });

    // Tekil silme
    $('.siparisSil').on('click', function() {
        const siparisId = $(this).data('id');
        if (confirm('Bu siparişi silmek istediğinize emin misiniz?')) {
            siparisleriSil([siparisId]);
        }
    });

    // Toplu silme
    $('#topluSil').on('click', function(e) {
        e.preventDefault();
        const seciliIds = [];
        
        $('.siparis-sec:checked').each(function() {
            const siparisData = JSON.parse($(this).val());
            seciliIds.push(siparisData.id);
        });

        if (seciliIds.length === 0) {
            alert('Lütfen en az bir sipariş seçin');
            return;
        }

        if (confirm(seciliIds.length + ' adet siparişi silmek istediğinize emin misiniz?')) {
            siparisleriSil(seciliIds);
        }
    });

    // Durum güncelleme fonksiyonu
    async function durumGuncelle(siparisIds, yeniDurum) {
        try {
            const response = await fetch('siparis-durum-guncelle.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    siparis_ids: siparisIds,
                    durum: yeniDurum
                })
            });

            const data = await response.json();
            
            if (data.success) {
                location.reload();
            } else {
                alert('Hata: ' + data.error);
            }
        } catch (error) {
            alert('Bir hata oluştu: ' + error.message);
        }
    }

    // Sipariş silme fonksiyonu
    async function siparisleriSil(siparisIds) {
        try {
            const response = await fetch('siparis-sil.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    siparis_ids: siparisIds
                })
            });

            const data = await response.json();
            
            if (data.success) {
                location.reload();
            } else {
                alert('Hata: ' + data.error);
            }
        } catch (error) {
            alert('Bir hata oluştu: ' + error.message);
        }
    }

    // WhatsApp'a gönder
    $('#whatsappGonder').on('click', function() {
        let seciliSiparisler = [];
        $('.siparis-sec:checked').each(function() {
            try {
                let siparisData = JSON.parse($(this).val());
                seciliSiparisler.push(`${siparisData.marka} ${siparisData.model} - ${siparisData.siparis_urun}`);
            } catch (error) {
                console.error('Sipariş verisi parse edilemedi:', error);
            }
        });

        if (seciliSiparisler.length === 0) {
            alert('Lütfen en az bir sipariş seçin');
            return;
        }

        let mesaj = "Sipariş Listesi:\n\n" + seciliSiparisler.join("\n");
        let whatsappUrl = `https://wa.me/?text=${encodeURIComponent(mesaj)}`;
        window.open(whatsappUrl, '_blank');
    });

    // Yeni sipariş kaydet
    $('#siparisKaydet').click(async function() {
        const servisId = $('#servisKaydi').val();
        const siparisUrun = $('#siparisUrun').val().trim();
        const seciliServis = $('#servisKaydi option:selected');
        
        if (!servisId) {
            alert('Lütfen bir servis kaydı seçin');
            return;
        }
        
        if (!siparisUrun) {
            alert('Lütfen sipariş edilecek parçayı yazın');
            return;
        }

        try {
            const response = await fetch('siparis-kaydet.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    servis_id: servisId,
                    marka: seciliServis.data('marka'),
                    model: seciliServis.data('model'),
                    siparis_urun: siparisUrun
                })
            });

            const data = await response.json();
            
            if (data.success) {
                alert('Sipariş başarıyla eklendi');
                $('#yeniSiparisModal').modal('hide');
                location.reload();
            } else {
                alert('Hata: ' + data.error);
            }
        } catch (error) {
            alert('Bir hata oluştu: ' + error.message);
        }
    });

    // Maliyet değişikliği için yeni event listener
    $(document).on('change', '.maliyet-usd', function() {
        const siparisId = $(this).data('id');
        const maliyetUsd = $(this).val();
        
        $.post('siparis-maliyet-guncelle.php', {
            siparis_id: siparisId,
            maliyet_usd: maliyetUsd
        }).done(function(response) {
            if (!response.success) {
                alert('Hata: ' + response.error);
            }
        });
    });
});
</script>

<?php include '../../includes/footer.php'; ?> 