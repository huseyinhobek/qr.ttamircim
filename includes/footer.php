    <footer class="footer mt-auto py-3 bg-light">
        <div class="container text-center">
            <span class="text-muted">© <?php echo date('Y'); ?> Teknik Servis Takip. Tüm hakları saklıdır.</span>
            <br>
            <small class="text-muted">Bu proje <a href="https://www.routesoftwarecompany.com" target="_blank" class="text-primary">Route Software Company</a> tarafından geliştirilmiştir.</small>
        </div>
    </footer>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
    // Mobil menü ve dropdown sorunlarını çözmek için
    document.addEventListener('DOMContentLoaded', function() {
        // Mobil cihazlarda dropdown menülerin düzgün çalışması için
        if (window.innerWidth < 992) {
            // Tüm dropdown-toggle butonlarını seç
            const dropdownToggles = document.querySelectorAll('.dropdown-toggle');
            
            // Her bir dropdown-toggle butonuna tıklama olayı ekle
            dropdownToggles.forEach(toggle => {
                // Önce Bootstrap'ın varsayılan davranışını devre dışı bırak
                toggle.removeAttribute('data-bs-toggle');
                
                // Kendi tıklama olayımızı ekle
                toggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    // Tıklanan dropdown menüyü bul
                    const dropdownMenu = this.nextElementSibling;
                    
                    // Eğer dropdown menü varsa
                    if (dropdownMenu && dropdownMenu.classList.contains('dropdown-menu')) {
                        // Diğer açık dropdown menüleri kapat
                        const openDropdowns = document.querySelectorAll('.dropdown-menu.show');
                        openDropdowns.forEach(dropdown => {
                            if (dropdown !== dropdownMenu) {
                                dropdown.classList.remove('show');
                            }
                        });
                        
                        // Tıklanan dropdown menüyü aç/kapat
                        dropdownMenu.classList.toggle('show');
                    }
                });
            });
            
            // Sayfa dışına tıklandığında dropdown menüleri kapat
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.dropdown')) {
                    const openDropdowns = document.querySelectorAll('.dropdown-menu.show');
                    openDropdowns.forEach(dropdown => {
                        dropdown.classList.remove('show');
                    });
                }
            });
        }
    });
    </script>
</body>
</html> 