<?php
/**
 * AgriAssist - Shared Dashboard Footer & Scripts
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Access denied.');
}
?>
        </main>

        <footer class="dashboard-footer d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
            <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> &mdash; <?= e(APP_TAGLINE) ?></span>
            <span>Agricultural Assistance &amp; Equipment Rental</span>
        </footer>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>

<!-- Chart.js for Dashboard Chart Placeholders -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<!-- AgriAssist Dashboard Scripts -->
<script src="<?= e(asset('js/main.js')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/js/main.js') ?: '1' ?>"></script>
<script src="<?= e(asset('js/dashboard.js')) ?>?v=<?= @filemtime(BASE_PATH . '/assets/js/dashboard.js') ?: '1' ?>"></script>
</body>
</html>
