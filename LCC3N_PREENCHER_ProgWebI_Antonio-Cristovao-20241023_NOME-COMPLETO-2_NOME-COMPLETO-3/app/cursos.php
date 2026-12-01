<?php
/** Listagem de cursos: tabela-resumo semântica + cartões com ligação para os detalhes. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$cursos = db()->query(
    'SELECT nome, slug, grau, duracao_anos, vagas, descricao, imagem FROM cursos
     WHERE ativo = 1 ORDER BY grau, nome'
)->fetchAll();

$pageTitle = 'Cursos';
$currentPage = 'cursos';
$metaDesc = 'Cursos de licenciatura e cursos livres do Departamento de Tecnologias do IMETRO.';
require __DIR__ . '/includes/header.php';
?>
    <div class="container seccao">
      <nav class="migalhas" aria-label="Localização">
        <ol><li><a href="/index.php">Início</a></li><li aria-current="page">Cursos</li></ol>
      </nav>
      <h1>Cursos e ofertas académicas</h1>
      <p class="lead">Conheça a oferta formativa do departamento. Selecione um curso para ver o plano, as saídas profissionais e os horários.</p>

      <section aria-labelledby="titulo-resumo">
        <h2 id="titulo-resumo">Resumo da oferta</h2>
        <?php if (!$cursos): ?>
          <p>Não existem cursos disponíveis de momento.</p>
        <?php else: ?>
          <div class="tabela-wrap">
            <table class="tabela">
              <caption>Cursos disponíveis, grau, duração e número de vagas</caption>
              <thead>
                <tr><th scope="col">Curso</th><th scope="col">Grau</th><th scope="col">Duração</th><th scope="col">Vagas</th></tr>
              </thead>
              <tbody>
                <?php foreach ($cursos as $c): ?>
                  <tr>
                    <th scope="row"><a href="/curso.php?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['nome']) ?></a></th>
                    <td><?= e($c['grau']) ?></td>
                    <td><?= (int) $c['duracao_anos'] ?> <?= (int) $c['duracao_anos'] === 1 ? 'ano' : 'anos' ?></td>
                    <td><?= (int) $c['vagas'] ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

      <section aria-labelledby="titulo-detalhes">
        <h2 id="titulo-detalhes">Detalhes dos cursos</h2>
        <div class="grelha grelha--2">
          <?php foreach ($cursos as $c): ?>
            <article class="cartao">
              <?php if ($c['imagem']): ?>
                <img class="cartao__img" src="<?= e(image_url($c['imagem'])) ?>" width="400" height="220" alt="" loading="lazy">
              <?php endif; ?>
              <h3><?= e($c['nome']) ?></h3>
              <p class="meta"><?= e($c['grau']) ?></p>
              <p><?= e($c['descricao']) ?></p>
              <p><a class="botao botao--pequeno" href="/curso.php?slug=<?= e(rawurlencode($c['slug'])) ?>">Ver plano e horários<span class="so-leitor"> de <?= e($c['nome']) ?></span></a></p>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
