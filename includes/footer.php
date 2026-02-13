<?php
$current_year = date('Y');
$site_name = getSetting('site_name', 'Exchange System');
?>
<footer style="background: white; border-top: 1px solid var(--border); margin-top: 60px; padding: 40px 0 20px;">
    <div class="container">
        <div
            style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 40px; margin-bottom: 40px;">
            <!-- About -->
            <div>
                <h4 style="margin-bottom: 20px; color: var(--dark);"><?php echo $site_name; ?></h4>
                <p style="color: var(--gray); line-height: 1.6;">Secure and fast currency exchange platform for sending
                    money from SEK to TRY.</p>
                <div style="display: flex; gap: 16px; margin-top: 20px;">
                    <a href="#" style="color: var(--gray); text-decoration: none; font-size: 20px;">📱</a>
                    <a href="#" style="color: var(--gray); text-decoration: none; font-size: 20px;">💬</a>
                    <a href="#" style="color: var(--gray); text-decoration: none; font-size: 20px;">📧</a>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h4 style="margin-bottom: 20px; color: var(--dark);">Quick Links</h4>
                <ul style="list-style: none; padding: 0;">
                    <li style="margin-bottom: 12px;"><a href="/user/dashboard.php"
                            style="color: var(--gray); text-decoration: none;">Dashboard</a></li>
                    <li style="margin-bottom: 12px;"><a href="/user/new-transaction.php"
                            style="color: var(--gray); text-decoration: none;">Send Money</a></li>
                    <li style="margin-bottom: 12px;"><a href="/user/history.php"
                            style="color: var(--gray); text-decoration: none;">Transaction History</a></li>
                    <li style="margin-bottom: 12px;"><a href="/user/profile.php"
                            style="color: var(--gray); text-decoration: none;">Profile</a></li>
                </ul>
            </div>

            <!-- Support -->
            <div>
                <h4 style="margin-bottom: 20px; color: var(--dark);">Support</h4>
                <ul style="list-style: none; padding: 0;">
                    <li style="margin-bottom: 12px;"><a href="/user/faq.php"
                            style="color: var(--gray); text-decoration: none;">FAQ</a></li>
                    <li style="margin-bottom: 12px;"><a href="/user/support.php"
                            style="color: var(--gray); text-decoration: none;">Contact Support</a></li>
                    <li style="margin-bottom: 12px;"><a href="/privacy.php"
                            style="color: var(--gray); text-decoration: none;">Privacy Policy</a></li>
                    <li style="margin-bottom: 12px;"><a href="/terms.php"
                            style="color: var(--gray); text-decoration: none;">Terms of Service</a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div>
                <h4 style="margin-bottom: 20px; color: var(--dark);">Contact</h4>
                <ul style="list-style: none; padding: 0;">
                    <li style="margin-bottom: 12px; display: flex; align-items: center; gap: 8px; color: var(--gray);">
                        <span>📧</span> <?php echo getSetting('contact_email', 'support@exchange.com'); ?>
                    </li>
                    <li style="margin-bottom: 12px; display: flex; align-items: center; gap: 8px; color: var(--gray);">
                        <span>📱</span> <?php echo getSetting('contact_phone', '+90 555 123 4567'); ?>
                    </li>
                    <li style="margin-bottom: 12px; display: flex; align-items: center; gap: 8px; color: var(--gray);">
                        <span>⏰</span> 24/7 Support
                    </li>
                </ul>
            </div>
        </div>

        <!-- Copyright -->
        <div style="border-top: 1px solid var(--border); padding-top: 20px; text-align: center; color: var(--gray);">
            <p>&copy; <?php echo $current_year; ?> <?php echo $site_name; ?>. All rights reserved.</p>
            <p style="margin-top: 8px; font-size: 12px;">Version 1.0.0 | PWA Enabled</p>
        </div>
    </div>
</footer>

<!-- PWA Install Button -->
<button id="installPWA" class="install-pwa">
    <span style="font-size: 20px;">📱</span> Install App
</button>

<!-- Service Worker Registration -->
<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function() {
        navigator.serviceWorker.register('/sw.js').then(function(registration) {
            console.log('ServiceWorker registered');
        }, function(err) {
            console.log('ServiceWorker registration failed: ', err);
        });
    });
}
</script>

<!-- Global JavaScript -->
<script src="/assets/js/app.js"></script>
<script src="/assets/js/pwa.js"></script>
</body>

</html>