<?php
/** Termina a sessão. Só aceita POST com token CSRF (evita logout forçado por ligações externas). */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (is_post() && csrf_valid()) {
    admin_logout();
    redirect('/admin/login.php');
}
redirect('/admin/index.php');
