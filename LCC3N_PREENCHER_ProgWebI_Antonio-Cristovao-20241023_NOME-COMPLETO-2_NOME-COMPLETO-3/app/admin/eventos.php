<?php
/** Backoffice › Eventos: listagem e remoção (criar/editar em evento_form.php). */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();

if (is_post()) {
    require_csrf('/admin/eventos.php');
    $id = (int) post_str('id');
    if (post_str('acao') === 'remover' && $id > 0) {
        $stmt = $pdo->prepare('SELECT imagem FROM eventos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM eventos WHERE id = :id')->execute([':id' => $id]);
            delete_image($row['imagem']);
            flash('sucesso', 'Evento removido.');
        }
    }
    redirect('/admin/eventos.php');
}

$lista = $pdo->query('SELECT id, titulo, local, data_inicio, publicado FROM eventos ORDER BY data_inicio DESC')->fetchAll();

$adminTitle = 'Eventos';
$adminCurrent = 'eventos';
require __DIR__ . '/../includes/admin_header.php';
?>
    <div class="barra-acoes">
      <h1>Eventos</h1>
      <a class="botao" href="/admin/evento_form.php">Novo evento</a>
    </div>
    <?php if (!$lista): ?>
      <p>Não existem eventos.</p>
    <?php else: ?>
      <div class="tabela-wrap">
        <table class="tabela tabela--compacta">
          <caption>Todos os eventos</caption>
          <thead><tr><th scope="col">Evento</th><th scope="col">Início</th><th scope="col">Local</th><th scope="col">Estado</th><th scope="col">Ações</th></tr></thead>
          <tbody>
            <?php foreach ($lista as $ev): ?>
              <tr>
                <th scope="row"><?= e($ev['titulo']) ?></th>
                <td><?= e(format_datetime($ev['data_inicio'])) ?></td>
                <td><?= e($ev['local']) ?></td>
                <td><?= $ev['publicado'] ? '<span class="etiqueta etiqueta--ok">Publicado</span>' : '<span class="etiqueta etiqueta--aviso">Oculto</span>' ?></td>
                <td>
                  <div class="acoes">
                    <a class="botao botao--pequeno botao--secundario" href="/admin/evento_form.php?id=<?= (int) $ev['id'] ?>">Editar<span class="so-leitor"> <?= e($ev['titulo']) ?></span></a>
                    <form method="post" action="/admin/eventos.php" data-confirmar="Remover este evento? Esta ação não pode ser desfeita.">
                      <?= csrf_field() ?>
                      <input type="hidden" name="acao" value="remover">
                      <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
                      <button class="botao botao--pequeno botao--perigo" type="submit">Remover<span class="so-leitor"> <?= e($ev['titulo']) ?></span></button>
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
