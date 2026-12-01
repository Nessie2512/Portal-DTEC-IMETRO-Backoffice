<?php
/**
 * Cabeçalho do backoffice. Chama require_admin() — qualquer página que inclua
 * este ficheiro fica protegida por sessão.
 * Variáveis: $adminTitle, $adminCurrent.
 */
require_admin();
header('Cache-Control: no-store');   // páginas privadas não ficam em cache
$adminTitle   = $adminTitle ?? 'Painel';
$adminCurrent = $adminCurrent ?? '';
$adminMenu = [
    'painel'       => ['/admin/index.php', 'Painel'],
    'noticias'     => ['/admin/noticias.php', 'Notícias'],
    'eventos'      => ['/admin/eventos.php', 'Eventos'],
    'cursos'       => ['/admin/cursos.php', 'Cursos'],
    'candidaturas' => ['/admin/candidaturas.php', 'Candidaturas'],
    'mensagens'    => ['/admin/mensagens.php', 'Mensagens'],
];
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($adminTitle) ?> | Administração <?= e(SITE_NAME) ?></title>
  <link rel="icon" href="/imagens/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/css/base.css">
  <link rel="stylesheet" href="/css/layout.css">
  <link rel="stylesheet" href="/css/components.css">
  <link rel="stylesheet" href="/css/admin.css">
</head>
<body class="admin-corpo">
  <a class="salto" href="#conteudo">Saltar para o conteúdo principal</a>
  <header class="admin-topo">
    <div class="container admin-topo__interior">
      <p class="admin-topo__titulo"><strong>Administração</strong> · <?= e(SITE_NAME) ?></p>
      <nav class="admin-nav" aria-label="Navegação da administração">
        <ul>
          <?php foreach ($adminMenu as $key => [$href, $label]): ?>
            <li><a href="<?= e($href) ?>"<?= $adminCurrent === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
          <?php endforeach; ?>
          <li><a href="/index.php">Ver portal</a></li>
        </ul>
      </nav>
      <form method="post" action="/admin/logout.php">
        <?= csrf_field() ?>
        <button class="botao botao--pequeno botao--secundario" type="submit">Terminar sessão (<?= e($_SESSION['admin_nome'] ?? '') ?>)</button>
      </form>
    </div>
  </header>
  <main id="conteudo" class="container admin-conteudo">
    <?= flash_render() ?>
