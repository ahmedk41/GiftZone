    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div class="footer-col footer-brand">
                    <a href="<?php echo SITE_URL; ?>/index.php" class="footer-logo">
                        <i class="fas fa-gift"></i> Gift<span>Zone</span>
                    </a>
                    <p>Your premier destination for digital gift cards and e-cards in Kuwait. Instant delivery, secure payments, and the best brands.</p>
                    <div class="footer-social">
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/catalog.php">Gift Cards</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/catalog.php?category=gaming">Gaming</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/catalog.php?category=shopping">Shopping</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">FAQ</a></li>
                        <li><a href="#">Terms & Conditions</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Contact Us</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Contact</h4>
                    <ul class="footer-contact">
                        <li><i class="fas fa-map-marker-alt"></i> Sharq, Kuwait City</li>
                        <li><i class="fas fa-phone"></i> +965 XXXX XXXX</li>
                        <li><i class="fas fa-envelope"></i> info@giftzone.kw</li>
                        <li><i class="fas fa-clock"></i> Sun-Thu: 9AM - 6PM</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> GiftZone. All rights reserved. Built in Kuwait 🇰🇼</p>
                <div class="footer-payments">
                    <i class="fab fa-cc-visa"></i>
                    <i class="fab fa-cc-mastercard"></i>
                    <i class="fab fa-cc-apple-pay"></i>
                    <i class="fab fa-cc-stripe"></i>
                </div>
            </div>
        </div>
    </footer>

    <!-- jQuery -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <!-- Chart.js (only for admin pages) -->
    <?php if (strpos(current_page(), 'dashboard') !== false): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <?php endif; ?>
    <!-- Main JS -->
    <script src="<?php echo SITE_URL; ?>/js/main.js"></script>
    <?php if (is_admin() && strpos($_SERVER['REQUEST_URI'], '/admin/') !== false): ?>
    <script src="<?php echo SITE_URL; ?>/js/admin.js"></script>
    <?php endif; ?>
</body>
</html>
