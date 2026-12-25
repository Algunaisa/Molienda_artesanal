<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (is_logged_in()) {
    redirect('analytics.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if (attempt_login($username, $password)) {
        flash('success', 'Bienvenido de nuevo.');
        redirect('analytics.php');
    }
}

$pageTitle = 'Iniciar sesión';
$authPage = true;
$publicUrl = rtrim((string) config('public_base_url', 'https://molienda-artesanal.nerisatech.com'), '/');
require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <div class="auth-brand">
        <span class="brand-mark" aria-hidden="true"><?= brand_mark_svg() ?></span>
        <span class="auth-brand-text"><strong>Molienda</strong><small>artesanal</small></span>
    </div>

    <span class="eyebrow">Panel privado</span>
    <h1>Inicia sesión</h1>
    <p>Accede para consultar la analítica del sitio de Molienda Artesanal.</p>

    <form method="post" class="auth-form" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field">
            <label for="username">Usuario</label>
            <input id="username" name="username" type="text" placeholder="admin" autocomplete="username" required autofocus>
        </div>
        <div class="field">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" placeholder="Tu contraseña" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary btn-block btn-lg" type="submit">Entrar al panel</button>
    </form>

    <a class="auth-back" href="<?= e($publicUrl) ?>/">← Volver al sitio</a>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
