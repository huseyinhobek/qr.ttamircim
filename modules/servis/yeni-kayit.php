<?php
require_once '../../includes/config.php';
checkLogin();

// Son TT numarasını al ve bir artır
$stmt = $conn->query("SELECT MAX(CAST(SUBSTRING(tt_no, 3) AS UNSIGNED)) as son_tt FROM servis_kayitlari");
$son_tt = $stmt->fetch(PDO::FETCH_ASSOC)['son_tt'];
$yeni_tt = 'TT' . str_pad(($son_tt + 1), 5, '0', STR_PAD_LEFT);
?>

<?php require_once '../../includes/header.php'; ?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Yeni Servis Kaydı</h5>
                </div>
                <div class="card-body">
                    <form id="servisForm">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">TT No</label>
                                    <input type="text" class="form-control" value="<?php echo $yeni_tt; ?>" readonly>
                                    <input type="hidden" name="tt_no" value="<?php echo $yeni_tt; ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tarih</label>
                                    <input type="text" class="form-control" value="<?php echo date('d.m.Y H:i'); ?>" readonly>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h6>Müşteri Bilgileri</h6>
                        
                        <!-- Müşteri Bilgileri -->
                        <div class="card mb-3">
                            <div class="card-body">
                                <h5 class="card-title">Müşteri Bilgileri</h5>
                                
                                <!-- Müşteri Arama -->
                                <div class="mb-3">
                                    <label class="form-label">Müşteri Ara</label>
                                    <div class="input-group">
                                        <input type="text" id="musteriAra" class="form-control" placeholder="Ad soyad veya telefon ile ara...">
                                        <button class="btn btn-outline-secondary" type="button" onclick="yeniMusteri()">
                                            <i class="fas fa-plus"></i> Yeni Müşteri
                                        </button>
                                    </div>
                                    <div id="musteriSonuclar" class="list-group mt-2" style="display:none;"></div>
                                </div>

                                <input type="hidden" name="musteri_id" id="musteri_id">
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Ad Soyad *</label>
                                            <input type="text" name="ad_soyad" id="ad_soyad" class="form-control" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Telefon *</label>
                                            <input type="tel" name="telefon" id="telefon" class="form-control" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>
                        <h6>Cihaz Bilgileri</h6>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Marka *</label>
                                    <input type="text" name="marka" class="form-control" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Model *</label>
                                    <input type="text" name="model" class="form-control" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Arıza/Şikayet *</label>
                            <textarea name="ariza" class="form-control" rows="3" required></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Tahmini Ücret</label>
                                    <input type="number" name="tahmini_ucret" class="form-control" step="0.01" min="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Ön Ödeme</label>
                                    <input type="number" name="on_odeme" class="form-control" step="0.01" min="0" value="0">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Notlar</label>
                            <textarea name="notlar" class="form-control" rows="2"></textarea>
                        </div>

                        <!-- Sipariş Alanları -->
                        <div class="card mb-3">
                            <div class="card-body">
                                <h6 class="card-title">Sipariş Bilgileri</h6>
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input type="checkbox" class="form-check-input" id="siparisEkle" name="siparisEkle">
                                        <label class="form-check-label" for="siparisEkle">Sipariş Listesine Ekle</label>
                                    </div>
                                </div>
                                <div id="siparisAlani" style="display: none;">
                                    <div class="mb-3">
                                        <label class="form-label">Sipariş Edilecek Ürün</label>
                                        <input type="text" name="siparisUrun" id="siparisUrun" class="form-control" placeholder="Örn: Samsung A23 Batarya">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="text-end">
                            <a href="/modules/servis/servis-listesi.php" class="btn btn-secondary">İptal</a>
                            <button type="submit" class="btn btn-primary">Kaydet</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Yeni Müşteri Modal -->
<div class="modal fade" id="yeniMusteriModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Yeni Müşteri</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="yeniMusteriForm">
                    <div class="mb-3">
                        <label class="form-label">Ad Soyad *</label>
                        <input type="text" name="ad_soyad" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Telefon *</label>
                        <input type="tel" name="telefon" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Adres</label>
                        <textarea name="adres" class="form-control" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Kapat</button>
                <button type="button" class="btn btn-primary" onclick="musteriKaydet()">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<script>
// Müşteri arama
let musteriAraTimeout;
document.getElementById('musteriAra').addEventListener('input', function(e) {
    clearTimeout(musteriAraTimeout);
    const aranan = e.target.value.trim();
    
    if (aranan.length < 3) {
        document.getElementById('musteriSonuclar').style.display = 'none';
        return;
    }
    
    musteriAraTimeout = setTimeout(() => {
        fetch('musteri-ara.php?q=' + encodeURIComponent(aranan))
            .then(response => response.json())
            .then(data => {
                const sonuclar = document.getElementById('musteriSonuclar');
                sonuclar.innerHTML = '';
                
                if (data.length > 0) {
                    data.forEach(musteri => {
                        const div = document.createElement('a');
                        div.href = '#';
                        div.className = 'list-group-item list-group-item-action';
                        div.innerHTML = `
                            <div class="d-flex justify-content-between">
                                <div>
                                    <strong>${musteri.ad_soyad}</strong><br>
                                    <small class="text-muted">${musteri.telefon}</small>
                                </div>
                            </div>
                        `;
                        div.onclick = function(e) {
                            e.preventDefault();
                            musteriSec(musteri);
                        };
                        sonuclar.appendChild(div);
                    });
                    sonuclar.style.display = 'block';
                } else {
                    sonuclar.innerHTML = '<div class="list-group-item">Sonuç bulunamadı</div>';
                    sonuclar.style.display = 'block';
                }
            })
            .catch(error => {
                console.error('Müşteri arama hatası:', error);
                document.getElementById('musteriSonuclar').innerHTML = 
                    '<div class="list-group-item text-danger">Arama sırasında bir hata oluştu</div>';
            });
    }, 300);
});

function musteriSec(musteri) {
    document.getElementById('musteri_id').value = musteri.id;
    document.getElementById('ad_soyad').value = musteri.ad_soyad;
    document.getElementById('telefon').value = musteri.telefon;
    document.getElementById('musteriSonuclar').style.display = 'none';
    document.getElementById('musteriAra').value = '';
}

function yeniMusteri() {
    // Form alanlarını temizle ve düzenlenebilir yap
    document.getElementById('musteri_id').value = '';
    document.getElementById('ad_soyad').value = '';
    document.getElementById('telefon').value = '';
    document.getElementById('ad_soyad').readOnly = false;
    document.getElementById('telefon').readOnly = false;
    document.getElementById('musteriSonuclar').style.display = 'none';
    document.getElementById('musteriAra').value = '';
    
    // Ad soyad alanına fokuslan
    document.getElementById('ad_soyad').focus();
}

// Sayfa dışına tıklandığında sonuçları gizle
document.addEventListener('click', function(e) {
    if (!e.target.closest('#musteriAra') && !e.target.closest('#musteriSonuclar')) {
        document.getElementById('musteriSonuclar').style.display = 'none';
    }
});

// Sipariş alanı kontrolü
document.getElementById('siparisEkle').addEventListener('change', function() {
    document.getElementById('siparisAlani').style.display = this.checked ? 'block' : 'none';
    if (!this.checked) {
        document.getElementById('siparisUrun').value = '';
    }
});

// Müşteri kaydetme fonksiyonu
function musteriKaydet() {
    const form = document.getElementById('yeniMusteriForm');
    const formData = new FormData(form);
    
    fetch('musteri-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (data.mevcut) {
                if (confirm('Bu telefon numarasına sahip müşteri zaten var. Bu müşteriyi seçmek ister misiniz?')) {
                    // Mevcut müşteriyi seç
                    document.getElementById('musteri_id').value = data.musteri.id;
                    document.getElementById('ad_soyad').value = data.musteri.ad_soyad;
                    document.getElementById('telefon').value = data.musteri.telefon;
                    bootstrap.Modal.getInstance(document.getElementById('yeniMusteriModal')).hide();
                }
            } else {
                // Yeni müşteriyi seç
                document.getElementById('musteri_id').value = data.musteri.id;
                document.getElementById('ad_soyad').value = data.musteri.ad_soyad;
                document.getElementById('telefon').value = data.musteri.telefon;
                bootstrap.Modal.getInstance(document.getElementById('yeniMusteriModal')).hide();
            }
        } else {
            alert('Hata: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Hata:', error);
        alert('Bir hata oluştu!');
    });
}

// Servis kaydı
document.getElementById('servisForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    // Eğer musteri_id yoksa, yeni müşteri kaydı yap
    if (!formData.get('musteri_id')) {
        try {
            const musteriData = new FormData();
            musteriData.append('ad_soyad', formData.get('ad_soyad'));
            musteriData.append('telefon', formData.get('telefon'));
            
            const response = await fetch('musteri-kaydet.php', {
                method: 'POST',
                body: musteriData
            });
            
            const result = await response.json();
            
            if (result.success) {
                formData.set('musteri_id', result.musteri.id);
            } else {
                throw new Error(result.error || 'Müşteri kaydedilemedi');
            }
        } catch (error) {
            console.error('Müşteri Kayıt Hatası:', error);
            alert('Müşteri kaydedilirken hata oluştu: ' + error.message);
            return;
        }
    }
    
    // Servis kaydını yap
    fetch('servis-kaydet.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Sunucu hatası: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            alert('Servis kaydı başarıyla oluşturuldu');
            window.location.href = 'servis-listesi.php';
        } else {
            alert('Hata: ' + data.error);
        }
    })
    .catch(error => {
        console.error('Servis Kayıt Hatası:', error);
        alert('Bir hata oluştu: ' + error.message);
    });
});
</script>

<?php require_once '../../includes/footer.php'; ?> 