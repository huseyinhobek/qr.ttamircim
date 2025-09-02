// Global değişkenler
let sepet = [];
let barkodInput = null;
let kameraAktif = false;
let isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

// Kamera izni kontrolü
let kameraIzniVerildi = localStorage.getItem('kameraIzniVerildi') === 'true';

// Fiyat dönüştürme yardımcı fonksiyonu
function parseTurkishPrice(priceStr) {
    if (typeof priceStr === 'number') return priceStr;
    
    // Önce ₺ ve boşlukları temizle
    priceStr = priceStr.replace('₺', '').trim();
    
    // Eğer string içinde virgül yoksa ve sadece nokta varsa direkt parseFloat kullan
    if (!priceStr.includes(',') && priceStr.includes('.')) {
        return parseFloat(priceStr);
    }
    
    // Binlik ayracı olan noktaları kaldır ve virgülü noktaya çevir
    return parseFloat(priceStr.replace(/\./g, '').replace(',', '.'));
}

// Sayfa yüklendiğinde
document.addEventListener('DOMContentLoaded', function() {
    console.log("DOM yüklendi");
    
    // Modal yüklendiğinde elementleri kontrol et
    const modal = document.getElementById('hizliSatisModal');
    if (modal) {
        modal.addEventListener('shown.bs.modal', function() {
            console.log("Modal açıldı");
            // Modal açıldıktan sonra elementleri kontrol et
            setTimeout(initHizliSatis, 100);
        });
    }
});

// Hızlı satış başlatma
function initHizliSatis() {
    console.log("Hızlı satış başlatılıyor");
    
    // Elementleri bul
    const sepetDiv = document.getElementById('sepet');
    const toplamTutarDiv = document.getElementById('toplamTutar');
    const sepetOzetDiv = document.getElementById('sepetOzet');
    
    console.log("Elementler kontrol ediliyor:", {
        sepet: !!sepetDiv,
        toplamTutar: !!toplamTutarDiv,
        sepetOzet: !!sepetOzetDiv
    });

    if (!sepetDiv || !toplamTutarDiv || !sepetOzetDiv) {
        console.error("Elementler bulunamadı, tekrar deneniyor...");
        setTimeout(initHizliSatis, 100);
        return;
    }

    // Barkod input elementini güncelle
    barkodInput = document.getElementById('barkodInput');
    if (barkodInput) {
        barkodInput.addEventListener('keydown', barkodKeydownHandler);
    }
    
    // Kamera butonunu kontrol et
    const kameraBtn = document.getElementById('kameraAcBtn');
    if (kameraBtn && hasGetUserMedia()) {
        kameraBtn.style.display = 'block';
        kameraBtn.disabled = false;
    }

    // Ürün arama
    const urunAra = document.getElementById('urunAra');
    if (urunAra) {
        urunAra.addEventListener('input', function() {
            const aranan = this.value.toLowerCase();
            const satirlar = document.querySelectorAll('#urunTablosu tbody tr');
            satirlar.forEach(satir => {
                const icerik = satir.textContent.toLowerCase();
                satir.style.display = icerik.includes(aranan) ? '' : 'none';
            });
        });
    }
    
    // Sepeti temizle ve başlangıç durumuna getir
    sepet = [];
    sepetiGuncelle();
    
    console.log("Hızlı satış başarıyla başlatıldı!");
}

// Kamera API desteğini kontrol et
function hasGetUserMedia() {
    return !!(navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
}

// Debug bilgisini güncelle
function updateDebugInfo(message) {
    console.log("DEBUG:", message);
    
    const debugDiv = document.getElementById('debug-info');
    if (debugDiv) {
        const currentTime = new Date().toLocaleTimeString();
        const logMessage = `[${currentTime}] ${message}<br>`;
        debugDiv.innerHTML += logMessage;
    }
}

// Barkod klavye olayı
function barkodKeydownHandler(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        let barkod = barkodInput.value.trim();
        if (barkod) {
            barkodAra(barkod);
        }
    }
}

// Barkod arama
async function barkodAra(barkod) {
    try {
        // Debug bilgisi
        updateDebugInfo("Barkod aranıyor: " + barkod);
        console.log("Barkod aranıyor: " + barkod);
        
        // Barkod ile ürün ara
        const satirlar = document.querySelectorAll('#urunTablosu tbody tr');
        let bulundu = false;
        
        satirlar.forEach(satir => {
            const barkodCell = satir.querySelector('td[data-barkod]');
            const urunBarkod = barkodCell ? barkodCell.getAttribute('data-barkod') : '';
            
            if (urunBarkod === barkod) {
                // Ürünü bul
                const urunId = parseInt(satir.getAttribute('data-id'));
                const urunAd = satir.querySelector('td:nth-child(2)').textContent.trim();
                const stokAdedi = parseInt(satir.querySelector('td:nth-child(3) .badge').textContent.trim());
                
                // Fiyat dönüşümü için yeni fonksiyonu kullan
                const fiyatText = satir.querySelector('td:nth-child(4)').textContent.trim();
                const fiyat = parseTurkishPrice(fiyatText);
                
                if (isNaN(fiyat)) {
                    console.error("Fiyat dönüştürme hatası:", fiyatText);
                    updateDebugInfo("HATA: Fiyat dönüştürme hatası: " + fiyatText);
                    return;
                }
                
                // Debug bilgisi
                updateDebugInfo("Ürün bulundu: " + urunAd + " (ID: " + urunId + ", Fiyat: " + fiyat + " ₺)");
                console.log("Ürün bulundu:", {
                    id: urunId,
                    ad: urunAd,
                    stok: stokAdedi,
                    fiyat: fiyat,
                    fiyatText: fiyatText
                });
                
                // Sepette aynı ürün var mı kontrol et
                const sepetIndex = sepet.findIndex(item => item.id === urunId);
                
                if (sepetIndex > -1) {
                    // Stok kontrolü
                    if (sepet[sepetIndex].adet >= stokAdedi) {
                        alert('Stok sınırına ulaşıldı! Maksimum ' + stokAdedi + ' adet ekleyebilirsiniz.');
                        return;
                    }
                    // Mevcut ürünün adetini tam olarak 1 artır
                    sepet[sepetIndex].adet = sepet[sepetIndex].adet + 1;
                    updateDebugInfo("Ürün adedi artırıldı: " + urunAd + " - Yeni adet: " + sepet[sepetIndex].adet);
                    console.log("Ürün adedi artırıldı:", urunAd, "Yeni adet:", sepet[sepetIndex].adet);
                    
                    // Sepette varolan ürünü vurgula
                    const sepetItems = document.querySelectorAll('#sepet .sepet-item');
                    if (sepetItems && sepetItems[sepetIndex]) {
                        sepetItems[sepetIndex].style.backgroundColor = "#d4edda";
                        setTimeout(() => {
                            sepetItems[sepetIndex].style.backgroundColor = "";
                        }, 2000);
                    }
                } else {
                    // Yeni ürün ekle
                    const yeniUrun = {
                        id: urunId,
                        barkod: urunBarkod,
                        ad: urunAd,
                        fiyat: fiyat,
                        stok_adedi: stokAdedi,
                        adet: 1
                    };
                    sepet.push(yeniUrun);
                    updateDebugInfo("Yeni ürün sepete eklendi: " + urunAd);
                    console.log("Yeni ürün sepete eklendi:", yeniUrun);
                }
                
                sepetiGuncelle();
                bulundu = true;
                
                // Satırı vurgula
                satir.classList.add('table-success');
                setTimeout(() => {
                    satir.classList.remove('table-success');
                }, 1000);
            }
        });
        
        if (!bulundu) {
            updateDebugInfo("HATA: Barkod bulunamadı: " + barkod);
            alert('Barkod bulunamadı: ' + barkod);
        }
    } catch (error) {
        console.error("Barkod arama hatası:", error);
        updateDebugInfo("HATA: Barkod aramada sorun: " + error.message);
        alert('Hata: ' + error.message);
    }
}

// Barkod okuyucu aç/kapat
function barkodOku() {
    if (!kameraAktif) {
        kameraAc();
    } else {
        kameraKapat();
    }
}

// Kamera aç
async function kameraAc() {
    console.log("Kamera açılıyor...");
    updateDebugInfo("Kamera açılıyor...");
    
    const kameraAlani = document.getElementById('kamera-alani');
    if (!kameraAlani) {
        console.error("Kamera alanı bulunamadı!");
        updateDebugInfo("HATA: Kamera alanı bulunamadı!");
        return;
    }
    
    // Kamera alanını göster
    kameraAlani.style.display = 'block';
    kameraAktif = true;
    
    try {
        // Video elementini seç
        const videoElement = document.getElementById('kamera-video');
        
        // MediaDevices API kontrolü
        if (!hasGetUserMedia()) {
            updateDebugInfo("HATA: Kamera API desteklenmiyor!");
            alert("Tarayıcınız kamera erişimini desteklemiyor!");
            kameraKapat();
            return;
        }

        // Kamera yapılandırması
        const constraints = {
            audio: false,
            video: {
                facingMode: isMobile ? "environment" : "user",
                width: { min: 640, ideal: 1280, max: 1920 },
                height: { min: 480, ideal: 720, max: 1080 }
            }
        };

        // Kamera erişimi iste
        const stream = await navigator.mediaDevices.getUserMedia(constraints);
        
        // Video elementine stream'i bağla
        videoElement.srcObject = stream;
        videoElement.play();

        // QuaggaJS yapılandırması
        Quagga.init({
            inputStream: {
                name: "Live",
                type: "LiveStream",
                target: document.getElementById('interactive'),
                constraints: {
                    facingMode: isMobile ? "environment" : "user"
                },
                area: {
                    top: "30%",
                    right: "10%",
                    left: "10%",
                    bottom: "30%"
                }
            },
            decoder: {
                readers: [
                    "ean_reader",
                    "ean_8_reader",
                    "code_128_reader",
                    "code_39_reader",
                    "upc_reader",
                    "upc_e_reader"
                ],
                debug: {
                    showCanvas: true,
                    showPatches: true,
                    showFoundPatches: true,
                    showSkeleton: true,
                    showLabels: true,
                    showPatchLabels: true,
                    showRemainingPatchLabels: true,
                    boxFromPatches: {
                        showTransformed: true,
                        showTransformedBox: true,
                        showBB: true
                    }
                }
            }
        }, function(err) {
            if (err) {
                console.error("Quagga başlatma hatası:", err);
                updateDebugInfo("HATA: Quagga başlatılamadı: " + err);
                return;
            }
            
            console.log("Quagga başarıyla başlatıldı");
            updateDebugInfo("Quagga başarıyla başlatıldı");
            Quagga.start();
            
            // Barkod algılama
            Quagga.onDetected(function(result) {
                if (result.codeResult.code) {
                    console.log("Barkod algılandı:", result.codeResult.code);
                    updateDebugInfo("Barkod algılandı: " + result.codeResult.code);
                    barkodAra(result.codeResult.code);
                    kameraKapat();
                }
            });
        });

    } catch (err) {
        console.error("Kamera açma hatası:", err);
        updateDebugInfo("HATA: Kamera açma hatası: " + err.message);
        alert("Kamera açılırken bir hata oluştu: " + err.message);
        kameraKapat();
    }
}

// Kamera kapat
function kameraKapat() {
    const kameraAlani = document.getElementById('kamera-alani');
    if (kameraAlani) {
        kameraAlani.style.display = 'none';
        
        // Video akışını durdur
        const videoElement = document.getElementById('kamera-video');
        if (videoElement && videoElement.srcObject) {
            const tracks = videoElement.srcObject.getTracks();
            tracks.forEach(track => {
                track.stop();
            });
            videoElement.srcObject = null;
        }
    }
    
    kameraAktif = false;
    
    // Quagga'yı durdur
    if (typeof Quagga !== 'undefined') {
        try {
            Quagga.stop();
        } catch (e) {
            console.error("Quagga durdurma hatası:", e);
        }
    }
}

// Sepete ekle (stok kontrolü ve adet artırma ile)
function sepeteEkle(urun) {
    console.log("Sepete ekleniyor:", urun);
    updateDebugInfo("Sepete ekleniyor: " + urun.ad);
    
    // Fiyat değerini doğru formatta olduğundan emin ol
    urun.fiyat = parseTurkishPrice(urun.fiyat);
    
    if (isNaN(urun.fiyat)) {
        console.error("Sepete eklemede fiyat hatası:", urun);
        alert("Fiyat dönüştürme hatası oluştu!");
        return;
    }
    
    // Sepette aynı ürün var mı kontrol et
    const index = sepet.findIndex(item => item.id === urun.id);
    
    if (index > -1) {
        // Stok kontrolü
        if (sepet[index].adet >= urun.stok_adedi) {
            alert('Stok sınırına ulaşıldı! Maksimum ' + urun.stok_adedi + ' adet ekleyebilirsiniz.');
            return;
        }
        // Mevcut ürünün adetini tam olarak 1 artır
        sepet[index].adet = sepet[index].adet + 1;
        updateDebugInfo("Ürün adedi artırıldı: " + urun.ad + " - Yeni adet: " + sepet[index].adet);
        console.log("Ürün adedi artırıldı:", urun.ad, "Yeni adet:", sepet[index].adet);
        
        // Sepette varolan ürünü vurgula
        const sepetItems = document.querySelectorAll('#sepet .sepet-item');
        if (sepetItems && sepetItems[index]) {
            sepetItems[index].style.backgroundColor = "#d4edda";
            setTimeout(() => {
                sepetItems[index].style.backgroundColor = "";
            }, 2000);
        }
    } else {
        // Yeni ürün ekle
        const yeniUrun = {
            id: urun.id,
            barkod: urun.barkod,
            ad: urun.ad,
            fiyat: urun.fiyat,
            stok_adedi: parseInt(urun.stok_adedi),
            adet: 1
        };
        sepet.push(yeniUrun);
        updateDebugInfo("Yeni ürün sepete eklendi: " + urun.ad);
        console.log("Yeni ürün sepete eklendi:", yeniUrun);
    }
    
    sepetiGuncelle();
}

// Ürün adedi değiştir
function adetDegistir(index, artis) {
    console.log("Ürün adedi değiştiriliyor:", index, artis);
    
    if (index < 0 || index >= sepet.length) {
        console.error("Geçersiz sepet indeksi:", index);
        return;
    }
    
    const urun = sepet[index];
    
    // Mevcut adet sayısal olduğundan emin ol
    if (typeof urun.adet !== 'number' || isNaN(urun.adet)) {
        console.error("Adet sayısal değil, düzeltiliyor:", urun);
        urun.adet = 1;
    }
    
    // Artışı tam sayı olduğundan emin ol
    artis = parseInt(artis);
    if (isNaN(artis)) {
        console.error("Artış miktarı sayısal değil:", artis);
        return;
    }
    
    // Yeni adet değerini hesapla
    const yeniAdet = urun.adet + artis;
    console.log(`Adet değişimi: ${urun.ad}, Eski: ${urun.adet}, Artış: ${artis}, Yeni: ${yeniAdet}`);
    
    if (yeniAdet < 1) {
        // Eğer adet 0'a düşecekse, kullanıcıya sor
        if (confirm(`"${urun.ad}" ürününü sepetten çıkarmak istediğinize emin misiniz?`)) {
            sepettenCikar(index);
        }
        return;
    }
    
    // Stok kontrolü
    if (artis > 0 && yeniAdet > urun.stok_adedi) {
        alert(`Maksimum ${urun.stok_adedi} adet ekleyebilirsiniz. Stok yetersiz.`);
        return;
    }
    
    // Adeti güncelle
    urun.adet = yeniAdet;
    updateDebugInfo(`Ürün adedi değiştirildi: ${urun.ad} - Yeni adet: ${yeniAdet}`);
    
    // Sepeti güncelle
    sepetiGuncelle();
}

// Sepetten ürün çıkar
function sepettenCikar(index) {
    if (index < 0 || index >= sepet.length) {
        console.error("Geçersiz sepet indeksi:", index);
        return;
    }
    
    const urun = sepet[index];
    updateDebugInfo(`Ürün sepetten çıkarıldı: ${urun.ad}`);
    console.log("Sepetten çıkarıldı:", urun);
    
    sepet.splice(index, 1);
    sepetiGuncelle();
}

// Sepeti güncelle
function sepetiGuncelle() {
    console.log("Sepet güncelleniyor:", sepet);
    updateDebugInfo("Sepet güncelleniyor - Ürün sayısı: " + sepet.length);
    
    // Elementleri bul
    const sepetDiv = document.getElementById('sepet');
    const toplamTutarDiv = document.getElementById('toplamTutar');
    const sepetOzetDiv = document.getElementById('sepetOzet');
    
    // Element kontrolü
    if (!sepetDiv || !toplamTutarDiv || !sepetOzetDiv) {
        console.error("Sepet elementleri bulunamadı!", {
            sepet: !!sepetDiv,
            toplamTutar: !!toplamTutarDiv,
            sepetOzet: !!sepetOzetDiv
        });
        return;
    }
    
    let html = '';
    let toplam = 0;
    
    // Sepet boşsa
    if (sepet.length === 0) {
        html = '<p class="text-muted mb-0">Sepet boş</p>';
        toplamTutarDiv.innerHTML = '0,00 ₺';
        sepetOzetDiv.innerHTML = '0 ürün - 0,00 ₺';
        sepetDiv.innerHTML = html;
        return;
    }
    
    // Sepetteki ürünleri listele
    sepet.forEach((urun, index) => {
        // Fiyat sayısal değerini kontrol et
        urun.fiyat = parseTurkishPrice(urun.fiyat);
        
        if (isNaN(urun.fiyat)) {
            console.error("Fiyat değeri sayısal değil:", urun);
            urun.fiyat = 0;
        }
        
        // Adet sayısal değerini kontrol et
        if (typeof urun.adet !== 'number' || isNaN(urun.adet)) {
            console.error("Adet değeri sayısal değil:", urun);
            urun.adet = 1;
        }
        
        const tutar = urun.fiyat * urun.adet;
        toplam += tutar;
        
        console.log(`Ürün: ${urun.ad}, Fiyat: ${urun.fiyat}, Adet: ${urun.adet}, Tutar: ${tutar}`);
        
        html += `
            <div class="mb-3 sepet-item">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong>${urun.ad}</strong><br>
                        <small class="text-muted">${urun.barkod}</small><br>
                        <span class="badge bg-info">${urun.adet} Adet</span>
                        <span class="badge bg-success">${number_format(urun.fiyat, 2)} ₺/adet</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-danger" onclick="sepettenCikar(${index})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-danger" type="button" onclick="adetDegistir(${index}, -1)">
                            <i class="fas fa-minus"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-primary" disabled>
                            ${urun.adet}
                        </button>
                        <button class="btn btn-sm btn-outline-success" type="button" onclick="adetDegistir(${index}, 1)" ${urun.adet >= urun.stok_adedi ? 'disabled' : ''}>
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    <strong>${number_format(tutar, 2)} ₺</strong>
                </div>
            </div>
        `;
    });
    
    // Sepet içeriğini güncelle
    sepetDiv.innerHTML = html;
    toplamTutarDiv.innerHTML = number_format(toplam, 2) + ' ₺';
    
    // Sepet özetini güncelle
    const urunSayisi = sepet.reduce((total, item) => total + item.adet, 0);
    sepetOzetDiv.innerHTML = `${urunSayisi} ürün - ${number_format(toplam, 2)} ₺`;
    
    console.log("Sepet güncellendi - Toplam: " + toplam.toFixed(2) + " ₺, Ürün adedi: " + urunSayisi);
}

// Satışı tamamla
async function satisiTamamla() {
    if (sepet.length === 0) {
        alert('Sepet boş!');
        return;
    }

    try {
        // Toplam tutarı hesapla
        let toplam_tutar = 0;
        
        // Sepet verilerini temizle
        const temizSepet = sepet.map(urun => {
            // Sayısal verileri kontrol et
            let fiyat = urun.fiyat;
            let adet = urun.adet;
            
            if (typeof fiyat === 'string') {
                fiyat = parseFloat(fiyat.replace(/\./g, '').replace(',', '.'));
            }
            
            if (isNaN(fiyat)) {
                console.error("Fiyat sayısal değil, düzeltiliyor:", urun);
                fiyat = 0;
            }
            
            if (typeof adet !== 'number' || isNaN(adet)) {
                console.error("Adet sayısal değil, düzeltiliyor:", urun);
                adet = 1;
            }
            
            // Tutarı hesapla
            const tutar = fiyat * adet;
            toplam_tutar += tutar;
            
            return {
                id: urun.id,
                ad: urun.ad,
                barkod: urun.barkod,
                fiyat: fiyat,
                adet: adet,
                stok_adedi: urun.stok_adedi
            };
        });
        
        const satisVerisi = {
            urunler: temizSepet,
            toplam_tutar: toplam_tutar
        };
        
        console.log("Satış tamamlanıyor, gönderilen veriler:", satisVerisi);
        updateDebugInfo("Satış tamamlama isteği gönderiliyor...");

        const response = await fetch('/modules/urun/hizli-satis.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(satisVerisi)
        });

        if (!response.ok) {
            throw new Error('Sunucu yanıt vermedi: ' + response.status);
        }

        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Satış tamamlanamadı');
        }

        updateDebugInfo("Satış başarıyla tamamlandı (ID: " + data.satis_id + ")");
        alert('Satış başarıyla tamamlandı!');
        
        // Sepeti temizle
        sepet = [];
        sepetiGuncelle();
        
        // Modal kapat ve sayfayı yenile
        const modal = bootstrap.Modal.getInstance(document.getElementById('hizliSatisModal'));
        if (modal) {
            modal.hide();
        }
        
        // Kısa bir bekleme sonrası sayfayı yenile
        setTimeout(() => {
            location.reload();
        }, 500);
    } catch (error) {
        console.error("Satış tamamlama hatası:", error);
        updateDebugInfo("HATA: Satış tamamlanamadı: " + error.message);
        alert('Satış tamamlanamadı: ' + error.message);
    }
}

// Sayı formatla
function number_format(number, decimals) {
    return Number(number).toLocaleString('tr-TR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
} 