<?php
/**
 * Cabeçalho comum do portal público.
 * Variáveis esperadas: $pageTitle (string), $currentPage (string), $metaDesc (opcional).
 */
$pageTitle   = $pageTitle ?? 'Início';
$currentPage = $currentPage ?? '';
$metaDesc    = $metaDesc ?? 'Portal do Departamento de Tecnologias do IMETRO: cursos, notícias, eventos e candidaturas online.';
$menu = [
    'inicio'   => ['/index.php', 'Início'],
    'cursos'   => ['/cursos.php', 'Cursos'],
    'noticias' => ['/noticias.php', 'Notícias e Eventos'],
    'contactos'=> ['/contactos.php', 'Contactos e Inscrições'],
];
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <link rel="icon" href="/imagens/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/css/base.css">
  <link rel="stylesheet" href="/css/layout.css">
  <link rel="stylesheet" href="/css/components.css">
</head>
<body>
  <a class="salto" href="#conteudo">Saltar para o conteúdo principal</a>
  <header class="topo">
    <div class="container topo__interior">
      <a class="marca" href="/index.php">
        <img src="/imagens/logo.svg" width="44" height="44" alt="">
        <span class="marca__texto"><strong><?= e(SITE_NAME) ?></strong><small>Departamento de Tecnologias</small></span>
      </a>
      <nav class="nav" aria-label="Navegação principal">
        <ul class="nav__lista">
          <?php foreach ($menu as $key => [$href, $label]): ?>
            <li><a href="<?= e($href) ?>"<?= $currentPage === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
    </div>
  </header>
  <main id="conteudo">
