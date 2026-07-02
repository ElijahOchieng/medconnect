</main> <!-- Content Area Ends -->

    <footer style="background: rgba(11, 19, 43, 0.9); border-top: 1px solid var(--border-color); padding: 40px 0; margin-top: 80px; backdrop-filter: var(--glass-blur); position: relative; z-index: 10;">
        <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px;">
            <div style="display: flex; align-items: center; gap: 10px; font-family: var(--font-heading); font-weight: 800; font-size: 1.3rem;">
                <i class="fa-solid fa-heart-pulse" style="color: var(--accent);"></i> Med<span style="color: var(--text-primary);">Connect</span>
            </div>
            <p style="color: var(--text-secondary); font-size: 0.85rem;">
                &copy; <?php echo date('Y'); ?> MedConnect. Built with PHP, CSS, and JS for local WampServer setups. All rights reserved.
            </p>
            <div style="display: flex; gap: 20px;">
                <a href="#" style="color: var(--text-secondary);"><i class="fab fa-twitter"></i></a>
                <a href="#" style="color: var(--text-secondary);"><i class="fab fa-facebook"></i></a>
                <a href="#" style="color: var(--text-secondary);"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
    </footer>

    <!-- Toast Notification Ingestor -->
    <?php
    $toast = getToast();
    if ($toast):
    ?>
        <div id="session-toast-trigger" 
             style="display: none;" 
             data-msg="<?php echo htmlspecialchars($toast['message']); ?>" 
             data-type="<?php echo htmlspecialchars($toast['type']); ?>">
        </div>
    <?php endif; ?>

    <!-- Scripts -->
    <script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
</body>
</html>
