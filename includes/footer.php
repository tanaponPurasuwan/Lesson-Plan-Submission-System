<?php
/**
 * includes/footer.php
 * ปิด layout ที่เปิดไว้ใน navbar.php + Bootstrap JS
 */
declare(strict_types=1);
?>
        </div><!-- /.main-content col -->
    </div><!-- /.row -->
</div><!-- /.container-fluid -->

<footer class="text-center text-muted py-3 border-top bg-white small">
    <?= APP_NAME ?> v<?= APP_VERSION ?> &copy; <?= date('Y') ?>
</footer>

<!-- Modals ย้ายออกมาไว้ก่อน </body> เพื่อป้องกัน z-index/overflow ขัด -->
<?php if (isset($modals)): ?>
    <?= $modals ?>
<?php endif; ?>

<!-- Bootstrap 5 JS Bundle — ไม่ใส่ integrity เพื่อป้องกัน SRI block บน local -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php if (isset($extraJs)): ?>
    <?= $extraJs ?>
<?php endif; ?>

</body>
</html>
