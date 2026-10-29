<?php
/**
 * Orshe Primary School Examination Results Management System
 * Global Responsive Footer
 */

$schoolName = getSetting('school_name', 'ORSHE PRIMARY SCHOOL');
?>
        </div><!-- /.content-wrapper -->

        <?php if (isAdminLoggedIn()): ?>
        <footer class="app-footer" style="padding: 1.25rem 2rem; border-top: 1px solid #e2e8f0; background: #ffffff; text-align: center; font-size: 0.8rem; color: #64748b; margin-top: auto;">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; max-width: 1400px; margin: 0 auto;">
                <div>
                    &copy; <?= date('Y') ?> <strong><?= e($schoolName) ?></strong> &mdash; Examination Results Management System. All rights reserved.
                </div>
                <div style="display: flex; gap: 1rem; align-items: center;">
                    <span>Single-Admin Architecture</span>
                    <span>&bull;</span>
                    <span>Responsive v2.0</span>
                </div>
            </div>
        </footer>
        <?php endif; ?>

    </div><!-- /.app-main -->
</div><!-- /.app-container -->

<!-- Core App JavaScript -->
<script src="assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
