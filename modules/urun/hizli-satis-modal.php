<div class="row">
    <!-- Ürün Listesi -->
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="input-group mb-3">
                    <input type="text" id="urunAra" class="form-control" placeholder="Ürün ara...">
                    <button class="btn btn-outline-secondary" type="button" onclick="barkodOku()">
                        <i class="fas fa-barcode"></i>
                    </button>
                    <button class="btn btn-outline-primary" type="button" onclick="kameraAc()">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
                
                <div class="table-responsive" style="max-height: 400px;">
                    <table class="table table-hover" id="urunTablosu">
                        <thead>
                            <tr>
                                <th>Stok No</th>
                                <th>Ürün</th>
                                <th>Stok</th>
                                <th>Fiyat</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($urunler as $urun): ?>
                            <tr data-id="<?php echo $urun['id']; ?>" data-barkod="<?php echo h($urun['barkod']); ?>">
                                <td data-barkod="<?php echo h($urun['barkod']); ?>"><?php echo h($urun['stok_no']); ?></td>
                                <td>
                                    <?php echo h($urun['ad']); ?><br>
                                    <small class="text-muted">
                                        <?php echo h($urun['marka']); ?> / <?php echo h($urun['model']); ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo $urun['stok_adedi'] <= 5 ? 'danger' : 'success'; ?>">
                                        <?php echo $urun['stok_adedi']; ?>
                                    </span>
                                </td>
                                <td><?php echo number_format($urun['satis_fiyati'], 2); ?> ₺</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-primary" 
                                            onclick='sepeteEkle(<?php echo json_encode($urun); ?>)'>
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Sepet -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Sepet</h5>
            </div>
            <div class="card-body">
                <div id="sepet"></div>
                <hr>
                <div class="d-flex justify-content-between mb-3">
                    <h5>Toplam:</h5>
                    <h5 id="toplamTutar">0.00 ₺</h5>
                </div>
                <button type="button" class="btn btn-primary w-100" onclick="satisiTamamla()">
                    Satışı Tamamla
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Kamera alanını ekleyelim -->
<div id="kameraAlani" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.9); z-index: 9999;">
    <div id="interactive" class="viewport" style="position: relative; width: 100%; height: 100%;">
        <video style="width: 100%; height: 100%; object-fit: cover;"></video>
        <canvas class="drawingBuffer" style="display:none;"></canvas>
        <div class="laser"></div>
        <button type="button" class="btn btn-danger" style="position: absolute; top: 20px; right: 20px;" onclick="kameraKapat()">
            <i class="fas fa-times"></i> Kapat
        </button>
        <div style="position: absolute; bottom: 20px; left: 0; width: 100%; text-align: center; color: white;">
            Barkodu kameraya gösterin
        </div>
    </div>
</div> 