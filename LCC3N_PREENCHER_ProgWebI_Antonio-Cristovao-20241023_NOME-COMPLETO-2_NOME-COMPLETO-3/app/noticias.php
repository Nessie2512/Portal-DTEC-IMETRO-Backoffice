<?php
/** Notícias e eventos. Com ?id=N mostra uma notícia completa; sem id mostra as listagens. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$currentPage = 'noticias';
$id = get_int('id');

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM noticias WHERE id = :id AND publicada = 1 LIMIT 1');
    $stmt->execute([':id' => $id]);
    $noticia = $stmt->fetch();

    if (!$noticia) {
        http_response_code(404);
        $pageTitle = 'Notícia não encontrada';
        require __DIR__ . '/includes/header.php';
        echo '<div class="container seccao"><h1>Notícia não encontrada</h1><p><a href="/noticias.php">Voltar às notícias</a></p></div>';
        require __DIR__ . '/includes/footer.php';
        exit;
    }

    $pageTitle = $noticia['titulo'];
    $metaDesc = $noticia['resumo'];
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="container seccao">
      <nav class="migalhas" aria-label="Localização">
        <ol>
          <li><a href="/index.php">Início</a></li>
          <li><a href="/noticias.php">Notícias e Eventos</a></li>
          <li aria-current="page">Notícia</li>
        </ol>
      </nav>
      <article>
        <h1><?= e($noticia['titulo']) ?></h1>
        <p class="meta"><time datetime="<?= e($noticia['data_publicacao']) ?>"><?= e(format_date($noticia['data_publicacao'])) ?></time></p>
        <?php if ($noticia['imagem']): ?>
          <img class="imagem-destaque" src="<?= e(image_url($noticia['imagem'])) ?>" width="800" height="400" alt="">
        <?php endif; ?>
        <p class="lead"><?= e($noticia['resumo']) ?></p>
        <p><?= nl2br_e($noticia['conteudo']) ?></p>
      </article>
      <p><a href="/noticias.php">&larr; Voltar às notícias</a></p>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$noticias = $pdo->query(
    'SELECT id, titulo, resumo, imagem, data_publicacao FROM noticias
     WHERE publicada = 1 ORDER BY data_publicacao DESC, id DESC'
)->fetchAll();
$proximos = $pdo->query(
    'SELECT titulo, descricao, local, data_inicio, data_fim FROM eventos
     WHERE publicado = 1 AND data_inicio >= NOW() ORDER BY data_inicio ASC'
)->fetchAll();
$passados = $pdo->query(
    'SELECT titulo, local, data_inicio FROM eventos
     WHERE publicado = 1 AND data_inicio < NOW() ORDER BY data_inicio DESC LIMIT 10'
)->fetchAll();

$pageTitle = 'Notícias e Eventos';
$metaDesc = 'Notícias e agenda de eventos do Departamento de Tecnologias do IMETRO.';
require __DIR__ . '/includes/header.php';
?>
    <div class="container seccao">
      <nav class="migalhas" aria-label="Localização">
        <ol><li><a href="/index.php">Início</a></li><li aria-current="page">Notícias e Eventos</li></ol>
      </nav>
      <h1>Notícias e Eventos</h1>

      <section aria-labelledby="titulo-lista-noticias">
        <h2 id="titulo-lista-noticias">Notícias</h2>
        <?php if (!$noticias): ?>
          <p>Ainda não existem notícias publicadas.</p>
        <?php else: ?>
          <div class="grelha grelha--2">
            <?php foreach ($noticias as $n): ?>
              <article class="cartao">
                <?php if ($n['imagem']): ?>
                  <img class="cartao__img" src="<?= e(image_url($n['imagem'])) ?>" width="400" height="220" alt="" loading="lazy">
                <?php endif; ?>
                <h3><a href="/noticias.php?id=<?= (int) $n['id'] ?>"><?= e($n['titulo']) ?></a></h3>
                <p class="meta"><time datetime="<?= e($n['data_publicacao']) ?>"><?= e(format_date($n['data_publicacao'])) ?></time></p>
                <p><?= e($n['resumo']) ?></p>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <section id="eventos" aria-labelledby="titulo-eventos">
        <h2 id="titulo-eventos">Agenda de eventos</h2>
        <?php if (!$proximos): ?>
          <p>Não existem eventos agendados de momento.</p>
        <?php else: ?>
          <div class="tabela-wrap">
            <table class="tabela">
              <caption>Próximos eventos do departamento</caption>
              <thead>
                <tr><th scope="col">Evento</th><th scope="col">Data</th><th scope="col">Local</th><th scope="col">Descrição</th></tr>
              </thead>
              <tbody>
                <?php foreach ($proximos as $ev): ?>
                  <tr>
                    <th scope="row"><?= e($ev['titulo']) ?></th>
                    <td><time datetime="<?= e(date('Y-m-d\TH:i', strtotime($ev['data_inicio']))) ?>"><?= e(format_datetime($ev['data_inicio'])) ?></time></td>
                    <td><?= e($ev['local']) ?></td>
                    <td><?= e($ev['descricao']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <?php if ($passados): ?>
          <h3>Eventos já realizados</h3>
          <ul>
            <?php foreach ($passados as $ev): ?>
              <li><?= e($ev['titulo']) ?> — <?= e(format_date($ev['data_inicio'])) ?> (<?= e($ev['local']) ?>)</li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
