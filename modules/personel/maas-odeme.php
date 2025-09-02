<?php
require_once '../../includes/config.php';
checkLogin();

// Sadece yöneticiler erişebilir
if ($_SESSION['user_type'] != 'admin_personel') {
    header('Location: /index.php');
    exit();
}

require_once '../../includes/header.php';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Personel Maaş Ödemesi</h5>
                </div>
                <div class="card-body">
                    <form id="maasOdemeForm">
                        <div class="mb-3">
                            <label for="personel" class="form-label">Personel Seçin *</label>
                            <select id="personel" name="personel_id" class="form-select" required>
                                <option value="">Personel Seçiniz</option>
                                <?php
                                // Sadece mevcut firmaya ait personelleri listele
                                $query = $conn->query("SELECT id, ad_soyad FROM firma_personelleri WHERE id != {$_SESSION['user_id']} AND firma_id = {$_SESSION['firma_id']} ORDER BY ad_soyad");
                                while($row = $query->fetch(PDO::FETCH_ASSOC)) {
                                    echo '<option value="'.$row['id'].'">'.$row['ad_soyad'].'</option>';
                                }
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="tutar" class="form-label">Ödeme Tutarı *</label>
                            <input type="number" id="tutar" name="tutar" class="form-control" required min="0" step="0.01">
                        </div>

                        <div class="mb-3">
                            <label for="aciklama" class="form-label">Açıklama</label>
                            <textarea id="aciklama" name="aciklama" class="form-control" rows="3"></textarea>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary">Ödeme Yap</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../../includes/footer.php'; ?>

<script>
$(document).ready(function() {
    $('#maasOdemeForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        formData.append('action', 'maasOdeme');
        
        $.ajax({
            url: 'process.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(result) {
                if (result.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Başarılı!',
                        text: result.message
                    }).then(() => {
                        $('#maasOdemeForm')[0].reset();
                    });
                } else {
                    Swal.fire('Hata!', result.message || 'Bir hata oluştu', 'error');
                }
            },
            error: function(xhr, status, error) {
                console.error('Ajax hatası:', {
                    status: status,
                    error: error,
                    response: xhr.responseText,
                    url: this.url
                });

                let errorMessage = 'İşlem sırasında bir hata oluştu.';
                if (xhr.responseText) {
                    try {
                        const response = JSON.parse(xhr.responseText);
                        if (response.message) {
                            errorMessage = response.message;
                        }
                    } catch (e) {
                        console.error('Response parse hatası:', e);
                    }
                }
                Swal.fire('Hata!', errorMessage, 'error');
            }
        });
    });
});
</script> 