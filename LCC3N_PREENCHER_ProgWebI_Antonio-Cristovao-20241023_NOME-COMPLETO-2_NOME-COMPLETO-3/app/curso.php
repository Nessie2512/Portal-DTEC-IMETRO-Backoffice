<?php
/** Detalhe de um curso: descrição, objetivos, saídas profissionais e tabelas de horário por ano. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
$stmt = db()->prepare('SELECT * FROM cursos WHERE slug = :slug AND ativo = 1 LIMIT 1');
$stmt->execute([':slug' => $slug]);
$curso = $stmt->fetch();

$currentPage = 'cursos';

if (!$curso) {
    http_response_code(404);
    $pageTitle = 'Curso não encontrado';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container seccao"><h1>Curso não encontrado</h1><p>O curso pedido não existe ou já não está disponível.</p><p><a href="/cursos.php">Voltar à lista de cursos</a></p></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$stmt = db()->prepare(
    'SELECT ano, dia_semana, hora_inicio, hora_fim, disciplina, sala FROM horarios
     WHERE curso_id = :id ORDER BY ano, dia_semana, hora_inicio'
);
$stmt->execute([':id' => $curso['id']]);
$horariosPorAno = [];
foreach ($stmt->fetchAll() as $h) {
    $horariosPorAno[(int) $h['ano']][] = $h;
}

/** Converte texto com uma linha por item numa lista <ul>. */
function lista_linhas(string $texto): string
{
    $linhas = array_filter(array_map('trim', preg_split('/\R/', $texto) ?: []));
    if (!$linhas) {
        return '';
    }
    return '<ul>' . implode('', array_map(static fn($l) => '<li>' . e($l) . '</li>', $linhas)) . '</ul>';
}

$pageTitle = $curso['nome'];
$metaDesc = mb_strimwidth($curso['descricao'], 0, 155, '…', 'UTF-8');
require __DIR__ . '/includes/header.php';
?>
    <div class="container seccao">
      <nav class="migalhas" aria-label="Localização">
        <ol>
          <li><a href="/index.php">Início</a></li>
          <li><a href="/cursos.php">Cursos</a></li>
          <li aria-current="page"><?= e($curso['nome']) ?></li>
        </ol>
      </nav>
      <article>
        <h1><?= e($curso['nome']) ?></h1>
        <p class="meta"><?= e($curso['grau']) ?> · <?= (int) $curso['duracao_anos'] ?> <?= (int) $curso['duracao_anos'] === 1 ? 'ano' : 'anos' ?> · <?= (int) $curso['vagas'] ?> vagas</p>
        <?php if ($curso['imagem']): ?>
          <img class="imagem-destaque" src="<?= e(image_url($curso['imagem'])) ?>" width="800" height="400" alt="">
        <?php endif; ?>
        <p class="lead"><?= nl2br_e($curso['descricao']) ?></p>

        <section aria-labelledby="titulo-objetivos">
          <h2 id="titulo-objetivos">Objetivos</h2>
          <?= lista_linhas($curso['objetivos']) ?>
        </section>

        <section aria-labelledby="titulo-saidas">
          <h2 id="titulo-saidas">Saídas profissionais</h2>
          <?= lista_linhas($curso['saidas_profissionais']) ?>
        </section>

        <section aria-labelledby="titulo-horarios">
          <h2 id="titulo-horarios">Horários</h2>
          <?php if (!$horariosPorAno): ?>
            <p>O horário deste curso ainda não foi publicado.</p>
          <?php else: foreach ($horariosPorAno as $ano => $linhas): ?>
            <h3><?= (int) $ano ?>.º ano</h3>
            <div class="tabela-wrap">
              <table class="tabela">
                <caption>Horário semanal do <?= (int) $ano ?>.º ano — <?= e($curso['nome']) ?></caption>
                <thead>
                  <tr>
                    <th scope="col">Dia</th><th scope="col">Hora</th><th scope="col">Disciplina</th><th scope="col">Sala</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($linhas as $h): ?>
                    <tr>
                      <th scope="row"><?= e(DIAS_SEMANA[(int) $h['dia_semana']] ?? '') ?></th>
                      <td><?= e(format_time($h['hora_inicio'])) ?> – <?= e(format_time($h['hora_fim'])) ?></td>
                      <td><?= e($h['disciplina']) ?></td>
                      <td><?= e($h['sala']) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endforeach; endif; ?>
        </section>

        <p><a class="botao" href="/contactos.php?curso=<?= (int) $curso['id'] ?>#inscricao">Candidatar-me a este curso</a></p>
      </article>
    </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
