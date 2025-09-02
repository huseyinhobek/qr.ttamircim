<?php
require_once '../../includes/config.php';
require_once 'kategoriler.php';
checkLogin();

// Tarih aralığı
$baslangic = $_GET['baslangic'] ?? date('Y-m-01');
$bitis = $_GET['bitis'] ?? date('Y-m-d');
$rapor_tipi = $_GET['rapor_tipi'] ?? 'aylik';

// Tarih aralığını belirle
switch($rapor_tipi) {
    case 'haftalik':
        $baslangic = date('Y-m-d', strtotime('-1 week'));
        break;
    case 'aylik':
        $baslangic = date('Y-m-01');
        break;
    case 'yillik':
        $baslangic = date('Y-01-01');
        break;
}

// Toplam gelir, gider ve bakiye
$sql = "SELECT 
        SUM(CASE WHEN tip = 'GELIR' THEN tutar ELSE 0 END) as toplam_gelir,
        SUM(CASE WHEN tip = 'GIDER' THEN tutar ELSE 0 END) as toplam_gider,
        SUM(CASE WHEN tip = 'GELIR' THEN tutar ELSE -tutar END) as bakiye
        FROM kasa_hareketleri 
        WHERE DATE(tarih) BETWEEN ? AND ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$baslangic, $bitis]);
$ozet = $stmt->fetch(PDO::FETCH_ASSOC);

// Kategori bazlı gelir/gider raporu
$sql = "SELECT 
        kategori,
        tip,
        COUNT(*) as islem_sayisi,
        SUM(tutar) as toplam_tutar
        FROM kasa_hareketleri 
        WHERE DATE(tarih) BETWEEN ? AND ?
        GROUP BY kategori, tip
        ORDER BY tip DESC, toplam_tutar DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$baslangic, $bitis]);
$kategori_raporu = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Günlük nakit akışı
$sql = "SELECT 
        DATE(tarih) as tarih,
        SUM(CASE WHEN tip = 'GELIR' THEN tutar ELSE 0 END) as gelir,
        SUM(CASE WHEN tip = 'GIDER' THEN tutar ELSE 0 END) as gider,
        SUM(CASE WHEN tip = 'GELIR' THEN tutar ELSE -tutar END) as net
        FROM kasa_hareketleri 
        WHERE DATE(tarih) BETWEEN ? AND ?
        GROUP BY DATE(tarih)
        ORDER BY tarih DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$baslangic, $bitis]);
$nakit_akisi = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../../includes/header.php';
?>

<!-- Custom CSS -->
<style>
.stat-card {
    border-radius: 15px;
    transition: transform 0.2s;
}
.stat-card:hover {
    transform: translateY(-5px);
}
.stat-icon {
    font-size: 2.5rem;
    opacity: 0.7;
}
.chart-container {
    position: relative;
    height: 400px;
}
</style>

<div class="container-fluid py-4">
    <!-- Filtreler -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0">Finansal Rapor</h5>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Rapor Tipi</label>
                    <select name="rapor_tipi" class="form-select" onchange="this.form.submit()">
                        <option value="haftalik" <?php echo $rapor_tipi == 'haftalik' ? 'selected' : ''; ?>>Haftalık</option>
                        <option value="aylik" <?php echo $rapor_tipi == 'aylik' ? 'selected' : ''; ?>>Aylık</option>
                        <option value="yillik" <?php echo $rapor_tipi == 'yillik' ? 'selected' : ''; ?>>Yıllık</option>
                        <option value="ozel" <?php echo $rapor_tipi == 'ozel' ? 'selected' : ''; ?>>Özel Tarih</option>
                    </select>
                </div>
                <?php if($rapor_tipi == 'ozel'): ?>
                <div class="col-md-3">
                    <label class="form-label">Başlangıç</label>
                    <input type="date" name="baslangic" class="form-control" value="<?php echo $baslangic; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Bitiş</label>
                    <input type="date" name="bitis" class="form-control" value="<?php echo $bitis; ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary">Filtrele</button>
                </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Özet Kartları -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card stat-card bg-success bg-gradient text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50">Toplam Gelir</h6>
                            <h3 class="mb-0"><?php echo number_format($ozet['toplam_gelir'], 2); ?> ₺</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-arrow-up"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-danger bg-gradient text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50">Toplam Gider</h6>
                            <h3 class="mb-0"><?php echo number_format($ozet['toplam_gider'], 2); ?> ₺</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card <?php echo $ozet['bakiye'] >= 0 ? 'bg-primary' : 'bg-warning'; ?> bg-gradient text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-white-50">Net Bakiye</h6>
                            <h3 class="mb-0"><?php echo number_format($ozet['bakiye'], 2); ?> ₺</h3>
                        </div>
                        <div class="stat-icon">
                            <i class="fas fa-balance-scale"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <!-- Nakit Akışı Grafiği -->
        <div class="col-md-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Nakit Akışı Trendi</h5>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-primary active" onclick="toggleChartType('line')">Çizgi</button>
                        <button type="button" class="btn btn-outline-primary" onclick="toggleChartType('bar')">Sütun</button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="nakitAkisiGrafik"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gelir/Gider Dağılımı -->
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Gelir/Gider Dağılımı</h5>
                </div>
                <div class="card-body">
                    <canvas id="dagilimGrafik"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Kategori Detayları -->
    <div class="row">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Gelir Kategorileri</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Kategori</th>
                                    <th>İşlem</th>
                                    <th>Tutar</th>
                                    <th>Oran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                foreach ($kategori_raporu as $rapor):
                                    if($rapor['tip'] != 'GELIR') continue;
                                    $oran = ($rapor['toplam_tutar'] / $ozet['toplam_gelir']) * 100;
                                ?>
                                <tr>
                                    <td><?php echo KASA_KATEGORI[$rapor['kategori']]['ad'] ?? $rapor['kategori']; ?></td>
                                    <td><?php echo $rapor['islem_sayisi']; ?></td>
                                    <td class="text-success"><?php echo number_format($rapor['toplam_tutar'], 2); ?> ₺</td>
                                    <td>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo $oran; ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Gider Kategorileri</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Kategori</th>
                                    <th>İşlem</th>
                                    <th>Tutar</th>
                                    <th>Oran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                foreach ($kategori_raporu as $rapor):
                                    if($rapor['tip'] != 'GIDER') continue;
                                    $oran = ($rapor['toplam_tutar'] / $ozet['toplam_gider']) * 100;
                                ?>
                                <tr>
                                    <td><?php echo KASA_KATEGORI[$rapor['kategori']]['ad'] ?? $rapor['kategori']; ?></td>
                                    <td><?php echo $rapor['islem_sayisi']; ?></td>
                                    <td class="text-danger"><?php echo number_format($rapor['toplam_tutar'], 2); ?> ₺</td>
                                    <td>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar bg-danger" style="width: <?php echo $oran; ?>%"></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js ve FontAwesome -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/js/all.min.js"></script>

<script>
// Nakit akışı grafiği
let nakitAkisiChart;
const nakitAkisiData = {
    labels: <?php echo json_encode(array_map(function($item) {
        return date('d.m.Y', strtotime($item['tarih']));
    }, $nakit_akisi)); ?>,
    datasets: [{
        label: 'Gelir',
        data: <?php echo json_encode(array_map(function($item) {
            return $item['gelir'];
        }, $nakit_akisi)); ?>,
        borderColor: 'rgb(40, 167, 69)',
        backgroundColor: 'rgba(40, 167, 69, 0.1)',
        tension: 0.4
    },
    {
        label: 'Gider',
        data: <?php echo json_encode(array_map(function($item) {
            return $item['gider'];
        }, $nakit_akisi)); ?>,
        borderColor: 'rgb(220, 53, 69)',
        backgroundColor: 'rgba(220, 53, 69, 0.1)',
        tension: 0.4
    },
    {
        label: 'Net',
        data: <?php echo json_encode(array_map(function($item) {
            return $item['net'];
        }, $nakit_akisi)); ?>,
        borderColor: 'rgb(0, 123, 255)',
        backgroundColor: 'rgba(0, 123, 255, 0.1)',
        tension: 0.4
    }]
};

function createNakitAkisiChart(type = 'line') {
    const ctx = document.getElementById('nakitAkisiGrafik').getContext('2d');
    if (nakitAkisiChart) {
        nakitAkisiChart.destroy();
    }
    nakitAkisiChart = new Chart(ctx, {
        type: type,
        data: nakitAkisiData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index'
            },
            plugins: {
                legend: {
                    position: 'top'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString('tr-TR') + ' ₺';
                        }
                    }
                }
            }
        }
    });
}

// Gelir/Gider dağılım grafiği
const dagilimCtx = document.getElementById('dagilimGrafik').getContext('2d');
new Chart(dagilimCtx, {
    type: 'doughnut',
    data: {
        labels: ['Gelir', 'Gider'],
        datasets: [{
            data: [<?php echo $ozet['toplam_gelir']; ?>, <?php echo $ozet['toplam_gider']; ?>],
            backgroundColor: [
                'rgba(40, 167, 69, 0.8)',
                'rgba(220, 53, 69, 0.8)'
            ],
            borderColor: [
                'rgb(40, 167, 69)',
                'rgb(220, 53, 69)'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Grafik tipini değiştirme fonksiyonu
function toggleChartType(type) {
    createNakitAkisiChart(type);
    document.querySelectorAll('.btn-group .btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
}

// İlk yükleme
createNakitAkisiChart('line');
</script>

<?php require_once '../../includes/footer.php'; ?> 