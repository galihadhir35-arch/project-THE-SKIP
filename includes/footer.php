<?php
/**
 * Footer Include - MerchVerse Design System
 */

require_once __DIR__ . '/auth.php';
$user = auth_get_current_user();
$isLoggedIn = $user !== null;
$isAdmin = $user && $user['role'] === 'admin';
?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="site-footer" role="contentinfo">
        <div class="container">
            <div class="footer-grid row g-4">
                <div class="col-12 col-md-6 col-lg-3">
                    <div class="footer-brand">MerchVerse</div>
                    <p class="footer-text">Official merchandise store & Custom Merch Studio untuk THE SKIP.</p>
                </div>
                <div class="col-6 col-md-3 col-lg-3">
                    <h3 class="footer-heading">Toko</h3>
                    <ul class="footer-links">
                        <li><a href="/merchverse/shop.php">Katalog Produk</a></li>
                        <li><a href="/merchverse/custom/studio.php">Custom Studio</a></li>
                        <li><a href="/merchverse/cart/index.php">Keranjang</a></li>
                    </ul>
                </div>
                <div class="col-6 col-md-3 col-lg-3">
                    <h3 class="footer-heading">Akun</h3>
                    <ul class="footer-links">
                        <?php if ($isLoggedIn): ?>
                            <li><a href="/merchverse/orders.php">Pesanan Saya</a></li>
                            <li><a href="/merchverse/custom-requests.php">Custom Requests</a></li>
                            <li><a href="/merchverse/profile.php">Profil</a></li>
                        <?php else: ?>
                            <li><a href="/merchverse/login.php">Masuk</a></li>
                            <li><a href="/merchverse/register.php">Daftar</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-6 col-md-3 col-lg-3">
                    <h3 class="footer-heading">Bantuan</h3>
                    <ul class="footer-links">
                        <li><a href="/merchverse/custom/status.php">Status Custom Request</a></li>
                        <li><a href="/merchverse/faq.php">FAQ</a></li>
                        <?php if ($isAdmin): ?>
                            <li><a href="/merchverse/admin/">Panel Admin</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
            <div class="footer-copy">
                &copy; 2026 MerchVerse &middot; THE SKIP. Proyek akademik &mdash; pembayaran simulasi, tidak ada transaksi uang sungguhan.
            </div>
        </div>
    </footer>

    <!-- Bootstrap Modal -->
    <div class="modal fade" id="app-modal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content mv-modal" id="app-modal-content"></div>
        </div>
    </div>

    <!-- Lightbox untuk zoom gambar produk -->
    <div class="lightbox" id="product-lightbox" aria-hidden="true">
        <button class="lightbox__close" id="lightbox-close" aria-label="Tutup zoom">&times;</button>
        <img id="lightbox-img" src="" alt="Pratinjau besar">
        <p id="lightbox-caption" class="lightbox__caption"></p>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="/merchverse/assets/js/icons.js?v=<?= filemtime(__DIR__ . '/../assets/js/icons.js') ?>"></script>
    <script src="/merchverse/assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
    <?php if (!empty($isAdminPage)): ?>
    <script src="/merchverse/assets/js/admin.js?v=<?= filemtime(__DIR__ . '/../assets/js/admin.js') ?>"></script>
    <?php endif; ?>
</body>
</html>