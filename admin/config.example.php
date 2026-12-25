<?php
declare(strict_types=1);

/**
 * Copia este archivo como config.local.php EN EL SERVIDOR (no se sube a git)
 * y coloca el hash de la contraseña del administrador.
 *
 * El hash se genera con PHP:
 *   php -r "echo password_hash('tu-contraseña-segura', PASSWORD_DEFAULT), PHP_EOL;"
 */
return [
    'admin_user' => 'admin',
    'admin_pass_hash' => '',
    'public_base_url' => 'https://molienda-artesanal.nerisatech.com',
    'session_name' => 'molienda_admin',
    'timezone' => 'America/Mexico_City',
];
