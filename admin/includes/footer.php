<?php
declare(strict_types=1);
$publicUrl = rtrim((string) config('public_base_url', 'https://molienda-artesanal.nerisatech.com'), '/');
?>
</main>
<footer class="admin-footer">
  <span>Molienda Artesanal · Panel de analítica</span>
  <span><?= e(date('Y')) ?> · <a href="<?= e($publicUrl) ?>/" target="_blank" rel="noopener">molienda-artesanal.nerisatech.com</a></span>
</footer>
<script src="assets/admin.js?v=1" defer></script>
</body>
</html>
