<?php
/** Login do backoffice: CSRF, limitação de tentativas, password_verify e regeneração de sessão. */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (admin_logged_in()) {
    redirect('/admin/index.php');
}

$erro = '';
$email = '';

if (is_post()) {
    $email = post_str('email');
    $password = $_POST['password'] ?? '';
    if (!csrf_valid()) {
        $erro = 'O pedido expirou. Recarregue a página e tente novamente.';
    } elseif (login_locked_seconds() > 0) {
        $erro = 'Demasiadas tentativas falhadas. Aguarde ' . login_locked_seconds() . ' segundos.';
    } elseif (is_string($password) && admin_attempt_login($email, $password)) {
        redirect('/admin/index.php');
    } else {
        // Mensagem genérica: não revela se o e-mail existe
        $erro = login_locked_seconds() > 0
            ? 'Demasiadas tentativas falhadas. Aguarde ' . login_locked_seconds() . ' segundos.'
            : 'E-mail ou palavra-passe incorretos.';
    }
}

$aviso = (($_GET['sessao'] ?? '') === 'expirada') ? 'A sua sessão terminou. Inicie sessão novamente.' : '';
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Entrar | Administração <?= e(SITE_NAME) ?></title>
  <link rel="icon" href="/imagens/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/css/base.css">
  <link rel="stylesheet" href="/css/layout.css">
  <link rel="stylesheet" href="/css/components.css">
  <link rel="stylesheet" href="/css/admin.css">
</head>
<body class="admin-corpo">
  <main class="container">
    <div class="painel login-caixa">
      <h1>Administração</h1>
      <p class="meta"><?= e(SITE_FULL_NAME) ?></p>
      <?php if ($aviso): ?><div class="alerta alerta--sucesso" role="status"><?= e($aviso) ?></div><?php endif; ?>
      <?php if ($erro): ?><div class="alerta alerta--erro" role="alert"><?= e($erro) ?></div><?php endif; ?>
      <form method="post" action="/admin/login.php" class="formulario">
        <?= csrf_field() ?>
        <div class="campo">
          <label for="email">E-mail</label>
          <input type="email" id="email" name="email" required autocomplete="username" value="<?= e($email) ?>"<?= $erro ? ' autofocus' : '' ?>>
        </div>
        <div class="campo">
          <label for="password">Palavra-passe</label>
          <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button class="botao" type="submit">Entrar</button>
      </form>
      <p><a href="/index.php">&larr; Voltar ao portal</a></p>
    </div>
  </main>
</body>
</html>
