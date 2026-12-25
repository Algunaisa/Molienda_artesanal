<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Analítica';
$active = $active ?? '';
$authPage = $authPage ?? false;
$flashes = get_flashes();
$publicUrl = rtrim((string) config('public_base_url', 'https://molienda-artesanal.nerisatech.com'), '/');
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle) ?> · Molienda Artesanal</title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..900;1,9..144,300..900&family=Karla:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/admin.css?v=1">
</head>
<body class="<?= $authPage ? 'auth-body' : 'admin-body' ?>">
<?php if (!$authPage && is_logged_in()): ?>
<header class="admin-header">
  <div class="admin-header-inner">
    <a class="admin-brand" href="analytics.php" aria-label="Molienda Artesanal, ir a la analítica">
      <span class="brand-mark" aria-hidden="true"><?= brand_mark_svg() ?></span>
      <span class="admin-brand-text"><strong>Molienda</strong><small>Panel de analítica</small></span>
    </a>
    <nav class="admin-nav" aria-label="Navegación del panel">
      <a class="<?= $active === 'analytics' ? 'active' : '' ?>" href="analytics.php">Analítica</a>
      <a href="<?= e($publicUrl) ?>/" target="_blank" rel="noopener">Ver sitio ↗</a>
    </nav>
    <div class="admin-user">
      <span class="admin-user-name"><?= e((string) current_admin()) ?></span>
      <a class="btn btn-sm btn-ghost" href="logout.php">Cerrar sesión</a>
    </div>
  </div>
</header>
<?php endif; ?>
<main class="<?= $authPage ? 'auth-main' : 'admin-main' ?>">
<?php foreach ($flashes as $flash): ?>
  <div class="flash flash-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
