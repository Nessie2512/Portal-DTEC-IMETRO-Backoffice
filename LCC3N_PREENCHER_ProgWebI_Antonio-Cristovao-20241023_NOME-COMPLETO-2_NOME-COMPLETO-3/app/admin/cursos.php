<?php
/** Backoffice › Cursos: listagem e remoção (os horários são apagados em cascata pela BD). */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();

if (is_post()) {
    require_csrf('/admin/cursos.php');
    $id = (int) post_str('id');
    if (post_str('acao') === 'remover' && $id > 0) {
        $stmt = $pdo->prepare('SELECT imagem FROM cursos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM cursos WHERE id = :id')->execute([':id' => $id]);
            delete_image($row['imagem']);
            flash('sucesso', 'Curso removido (incluindo os respetivos horários).');
        }
    }
    redirect('/admin/cursos.php');
}

$lista = $pdo->query(
    'SELECT c.id, c.nome, c.grau, c.duracao_anos, c.vagas, c.ativo,
            (SELECT COUNT(*) FROM horarios h WHERE h.curso_id = c.id) AS n_horarios
     FROM cursos c ORDER BY c.nome'
)->fetchAll();

$adminTitle = 'Cursos';
$adminCurrent = 'cursos';
require __DIR__ . '/../includes/admin_header.php';
?>
    <div class="barra-acoes">
      <h1>Cursos</h1>
      <a class="botao" href="/admin/curso_form.php">Novo curso</a>
    </div>
    <?php if (!$lista): ?>
      <p>Não existem cursos.</p>
    <?php else: ?>
      <div class="tabela-wrap">
        <table class="tabela tabela--compacta">
          <caption>Todos os cursos e respetivo número de aulas no horário</caption>
          <thead><tr><th scope="col">Curso</th><th scope="col">Grau</th><th scope="col">Vagas</th><th scope="col">Aulas</th><th scope="col">Estado</th><th scope="col">Ações</th></tr></thead>
          <tbody>
            <?php foreach ($lista as $c): ?>
              <tr>
                <th scope="row"><?= e($c['nome']) ?></th>
                <td><?= e($c['grau']) ?></td>
                <td><?= (int) $c['vagas'] ?></td>
                <td><?= (int) $c['n_horarios'] ?></td>
                <td><?= $c['ativo'] ? '<span class="etiqueta etiqueta--ok">Ativo</span>' : '<span class="etiqueta etiqueta--aviso">Inativo</span>' ?></td>
                <td>
                  <div class="acoes">
                    <a class="botao botao--pequeno botao--secundario" href="/admin/curso_form.php?id=<?= (int) $c['id'] ?>">Editar<span class="so-leitor"> <?= e($c['nome']) ?></span></a>
                    <a class="botao botao--pequeno botao--secundario" href="/admin/horarios.php?curso=<?= (int) $c['id'] ?>">Horários<span class="so-leitor"> de <?= e($c['nome']) ?></span></a>
                    <form method="post" action="/admin/cursos.php" data-confirmar="Remover este curso e todos os seus horários? Esta ação não pode ser desfeita.">
                      <?= csrf_field() ?>
                      <input type="hidden" name="acao" value="remover">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <button class="botao botao--pequeno botao--perigo" type="submit">Remover<span class="so-leitor"> <?= e($c['nome']) ?></span></button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
