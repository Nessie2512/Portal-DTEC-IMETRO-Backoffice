<?php
/** Página inicial: apresentação, destaques dinâmicos (notícias, eventos, cursos) e acesso rápido. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$noticias = $pdo->query(
    'SELECT id, titulo, resumo, imagem, data_publicacao FROM noticias
     WHERE publicada = 1 ORDER BY data_publicacao DESC, id DESC LIMIT 3'
)->fetchAll();
$eventos = $pdo->query(
    'SELECT id, titulo, descricao, local, data_inicio, imagem FROM eventos
     WHERE publicado = 1 AND data_inicio >= NOW() ORDER BY data_inicio ASC LIMIT 3'
)->fetchAll();
$cursos = $pdo->query(
    'SELECT nome, slug, grau, duracao_anos, descricao FROM cursos
     WHERE ativo = 1 ORDER BY id ASC LIMIT 3'
)->fetchAll();

$pageTitle = 'Início';
$currentPage = 'inicio';
require __DIR__ . '/includes/header.php';
?>
    <section class="hero" aria-labelledby="titulo-hero">
      <div class="container hero__interior">
        <div class="hero__texto">
          <h1 id="titulo-hero">Tecnologia, ciência e futuro no IMETRO</h1>
          <p>O Departamento de Tecnologias forma profissionais de computação com forte componente prática, investigação aplicada e ligação ao mercado de trabalho.</p>
          <p><a class="botao" href="/contactos.php#inscricao">Candidatar-me agora</a>
             <a class="botao botao--secundario" href="/cursos.php">Ver cursos</a></p>
        </div>
        <img class="hero__imagem" src="/imagens/hero.svg" width="480" height="320" alt="Ilustração de um ecrã com código e símbolos de redes">
      </div>
    </section>

    <section class="seccao" aria-labelledby="titulo-acesso">
      <div class="container">
        <h2 id="titulo-acesso">Acesso rápido</h2>
        <ul class="grelha grelha--4 lista-limpa">
          <li class="cartao cartao--ligacao"><a href="/cursos.php"><strong>Cursos</strong><span>Planos de estudo e horários</span></a></li>
          <li class="cartao cartao--ligacao"><a href="/noticias.php"><strong>Notícias</strong><span>Novidades do departamento</span></a></li>
          <li class="cartao cartao--ligacao"><a href="/noticias.php#eventos"><strong>Eventos</strong><span>Agenda de atividades</span></a></li>
          <li class="cartao cartao--ligacao"><a href="/contactos.php#inscricao"><strong>Inscrições</strong><span>Candidatura online</span></a></li>
        </ul>
      </div>
    </section>

    <section class="seccao seccao--clara" aria-labelledby="titulo-noticias">
      <div class="container">
        <h2 id="titulo-noticias">Últimas notícias</h2>
        <?php if (!$noticias): ?>
          <p>Ainda não existem notícias publicadas.</p>
        <?php else: ?>
          <div class="grelha grelha--3">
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
          <p><a href="/noticias.php">Ver todas as notícias</a></p>
        <?php endif; ?>
      </div>
    </section>

    <section class="seccao" aria-labelledby="titulo-eventos">
      <div class="container">
        <h2 id="titulo-eventos">Próximos eventos</h2>
        <?php if (!$eventos): ?>
          <p>Não existem eventos agendados de momento.</p>
        <?php else: ?>
          <div class="grelha grelha--3">
            <?php foreach ($eventos as $ev): ?>
              <article class="cartao cartao--evento">
                <?php if ($ev['imagem']): ?>
                  <img class="cartao__img" src="<?= e(image_url($ev['imagem'])) ?>" width="400" height="220" alt="" loading="lazy">
                <?php endif; ?>
                <h3><?= e($ev['titulo']) ?></h3>
                <p class="meta"><time datetime="<?= e(date('Y-m-d\TH:i', strtotime($ev['data_inicio']))) ?>"><?= e(format_datetime($ev['data_inicio'])) ?></time> · <?= e($ev['local']) ?></p>
                <p><?= e($ev['descricao']) ?></p>
              </article>
            <?php endforeach; ?>
          </div>
          <p><a href="/noticias.php#eventos">Ver agenda completa</a></p>
        <?php endif; ?>
      </div>
    </section>

    <section class="seccao seccao--clara" aria-labelledby="titulo-cursos">
      <div class="container">
        <h2 id="titulo-cursos">Os nossos cursos</h2>
        <div class="grelha grelha--3">
          <?php foreach ($cursos as $c): ?>
            <article class="cartao">
              <h3><a href="/curso.php?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['nome']) ?></a></h3>
              <p class="meta"><?= e($c['grau']) ?> · <?= (int) $c['duracao_anos'] ?> <?= (int) $c['duracao_anos'] === 1 ? 'ano' : 'anos' ?></p>
              <p><?= e(mb_strimwidth($c['descricao'], 0, 150, '…', 'UTF-8')) ?></p>
            </article>
          <?php endforeach; ?>
        </div>
        <p><a href="/cursos.php">Ver todos os cursos e horários</a></p>
      </div>
    </section>
<?php require __DIR__ . '/includes/footer.php'; ?>
