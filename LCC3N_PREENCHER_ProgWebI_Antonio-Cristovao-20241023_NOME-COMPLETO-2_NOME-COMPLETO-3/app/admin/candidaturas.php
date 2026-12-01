<?php
/**
 * Backoffice › Candidaturas: listagem com filtro por estado, detalhe (?id=),
 * mudança de estado e remoção.
 */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();

if (is_post()) {
    require_csrf('/admin/candidaturas.php');
    $id = (int) post_str('id');
    $acao = post_str('acao');
    if ($acao === 'estado' && $id > 0) {
        $estado = post_str('estado');
        if (isset(ESTADOS_CANDIDATURA[$estado])) {
            $pdo->prepare('UPDATE candidaturas SET estado = :e WHERE id = :id')->execute([':e' => $estado, ':id' => $id]);
            flash('sucesso', 'Estado da candidatura atualizado para «' . ESTADOS_CANDIDATURA[$estado] . '».');
        } else {
            flash('erro', 'Estado inválido.');
        }
        redirect('/admin/candidaturas.php?id=' . $id);
    }
    if ($acao === 'remover' && $id > 0) {
        $pdo->prepare('DELETE FROM candidaturas WHERE id = :id')->execute([':id' => $id]);
        flash('sucesso', 'Candidatura removida.');
    }
    redirect('/admin/candidaturas.php');
}

$adminCurrent = 'candidaturas';

/* ---------- Detalhe ---------- */
$id = get_int('id');
if ($id > 0) {
    $stmt = $pdo->prepare(
        'SELECT c.*, cu.nome AS curso FROM candidaturas c LEFT JOIN cursos cu ON cu.id = c.curso_id WHERE c.id = :id'
    );
    $stmt->execute([':id' => $id]);
    $c = $stmt->fetch();
    if (!$c) {
        flash('erro', 'Candidatura não encontrada.');
        redirect('/admin/candidaturas.php');
    }
    $adminTitle = 'Candidatura de ' . $c['nome'];
    require __DIR__ . '/../includes/admin_header.php';
    ?>
    <nav class="migalhas" aria-label="Localização">
      <ol><li><a href="/admin/candidaturas.php">Candidaturas</a></li><li aria-current="page">Detalhe</li></ol>
    </nav>
    <h1>Candidatura de <?= e($c['nome']) ?></h1>
    <section class="painel" aria-labelledby="titulo-dados">
      <h2 id="titulo-dados">Dados do candidato</h2>
      <dl>
        <dt><strong>E-mail</strong></dt><dd><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></dd>
        <dt><strong>Telefone</strong></dt><dd><?= e($c['telefone']) ?></dd>
        <dt><strong>Data de nascimento</strong></dt><dd><?= e(format_date($c['data_nascimento'])) ?></dd>
        <dt><strong>Curso pretendido</strong></dt><dd><?= e($c['curso'] ?? '(curso removido)') ?></dd>
        <dt><strong>Escolaridade</strong></dt><dd><?= e($c['escolaridade']) ?></dd>
        <dt><strong>Submetida em</strong></dt><dd><?= e(format_datetime($c['criado_em'])) ?></dd>
        <dt><strong>Motivação</strong></dt><dd class="texto-longo"><?= e($c['motivacao']) ?></dd>
      </dl>
    </section>
    <section class="painel" aria-labelledby="titulo-estado">
      <h2 id="titulo-estado">Estado: <?= e(ESTADOS_CANDIDATURA[$c['estado']] ?? $c['estado']) ?></h2>
      <form class="formulario" method="post" action="/admin/candidaturas.php">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="estado">
        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <div class="campo">
          <label for="estado">Alterar estado</label>
          <select id="estado" name="estado">
            <?php foreach (ESTADOS_CANDIDATURA as $k => $label): ?>
              <option value="<?= e($k) ?>"<?= selected($c['estado'] === $k) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button class="botao" type="submit">Guardar estado</button>
      </form>
      <form method="post" action="/admin/candidaturas.php" data-confirmar="Remover definitivamente esta candidatura?">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="remover">
        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <p><button class="botao botao--perigo botao--pequeno" type="submit">Remover candidatura</button></p>
      </form>
    </section>
    <?php
    require __DIR__ . '/../includes/admin_footer.php';
    exit;
}

/* ---------- Listagem ---------- */
$filtro = isset($_GET['estado']) && is_string($_GET['estado']) && isset(ESTADOS_CANDIDATURA[$_GET['estado']]) ? $_GET['estado'] : '';
$sql = 'SELECT c.id, c.nome, c.email, c.estado, c.criado_em, cu.nome AS curso
        FROM candidaturas c LEFT JOIN cursos cu ON cu.id = c.curso_id';
$params = [];
if ($filtro !== '') {
    $sql .= ' WHERE c.estado = :e';
    $params[':e'] = $filtro;
}
$sql .= ' ORDER BY c.criado_em DESC, c.id DESC LIMIT 500';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lista = $stmt->fetchAll();

$adminTitle = 'Candidaturas';
require __DIR__ . '/../includes/admin_header.php';
?>
    <h1>Candidaturas</h1>
    <nav aria-label="Filtrar por estado">
      <ul class="filtros">
        <li><a class="botao botao--pequeno<?= $filtro === '' ? '' : ' botao--secundario' ?>" href="/admin/candidaturas.php"<?= $filtro === '' ? ' aria-current="true"' : '' ?>>Todas</a></li>
        <?php foreach (ESTADOS_CANDIDATURA as $k => $label): ?>
          <li><a class="botao botao--pequeno<?= $filtro === $k ? '' : ' botao--secundario' ?>" href="/admin/candidaturas.php?estado=<?= e($k) ?>"<?= $filtro === $k ? ' aria-current="true"' : '' ?>><?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php if (!$lista): ?>
      <p>Não existem candidaturas<?= $filtro !== '' ? ' neste estado' : '' ?>.</p>
    <?php else: ?>
      <div class="tabela-wrap">
        <table class="tabela tabela--compacta">
          <caption>Candidaturas submetidas através do portal</caption>
          <thead><tr><th scope="col">Candidato</th><th scope="col">Curso</th><th scope="col">Estado</th><th scope="col">Data</th><th scope="col">Ações</th></tr></thead>
          <tbody>
            <?php foreach ($lista as $r): ?>
              <tr>
                <th scope="row"><?= e($r['nome']) ?><br><small><?= e($r['email']) ?></small></th>
                <td><?= e($r['curso'] ?? '—') ?></td>
                <td>
                  <?php $cls = ['aceite' => 'ok', 'rejeitada' => 'erro'][$r['estado']] ?? 'aviso'; ?>
                  <span class="etiqueta etiqueta--<?= e($cls) ?>"><?= e(ESTADOS_CANDIDATURA[$r['estado']] ?? $r['estado']) ?></span>
                </td>
                <td><?= e(format_date($r['criado_em'])) ?></td>
                <td><a class="botao botao--pequeno botao--secundario" href="/admin/candidaturas.php?id=<?= (int) $r['id'] ?>">Ver detalhe<span class="so-leitor"> de <?= e($r['nome']) ?></span></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
