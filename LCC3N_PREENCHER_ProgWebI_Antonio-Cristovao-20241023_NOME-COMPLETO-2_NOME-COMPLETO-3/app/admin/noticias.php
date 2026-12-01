<?php
/** Backoffice › Notícias: listagem e remoção (criar/editar em noticia_form.php). */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();

if (is_post()) {
    require_csrf('/admin/noticias.php');
    $id = (int) post_str('id');
    if (post_str('acao') === 'remover' && $id > 0) {
        $stmt = $pdo->prepare('SELECT imagem FROM noticias WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM noticias WHERE id = :id')->execute([':id' => $id]);
            delete_image($row['imagem']);
            flash('sucesso', 'Notícia removida.');
        }
    }
    redirect('/admin/noticias.php');
}

$lista = $pdo->query('SELECT id, titulo, publicada, data_publicacao FROM noticias ORDER BY data_publicacao DESC, id DESC')->fetchAll();

$adminTitle = 'Notícias';
$adminCurrent = 'noticias';
require __DIR__ . '/../includes/admin_header.php';
?>
    <div class="barra-acoes">
      <h1>Notícias</h1>
      <a class="botao" href="/admin/noticia_form.php">Nova notícia</a>
    </div>
    <?php if (!$lista): ?>
      <p>Não existem notícias.</p>
    <?php else: ?>
      <div class="tabela-wrap">
        <table class="tabela tabela--compacta">
          <caption>Todas as notícias (publicadas e rascunhos)</caption>
          <thead><tr><th scope="col">Título</th><th scope="col">Data</th><th scope="col">Estado</th><th scope="col">Ações</th></tr></thead>
          <tbody>
            <?php foreach ($lista as $n): ?>
              <tr>
                <th scope="row"><?= e($n['titulo']) ?></th>
                <td><?= e(format_date($n['data_publicacao'])) ?></td>
                <td><?= $n['publicada'] ? '<span class="etiqueta etiqueta--ok">Publicada</span>' : '<span class="etiqueta etiqueta--aviso">Rascunho</span>' ?></td>
                <td>
                  <div class="acoes">
                    <a class="botao botao--pequeno botao--secundario" href="/admin/noticia_form.php?id=<?= (int) $n['id'] ?>">Editar<span class="so-leitor"> <?= e($n['titulo']) ?></span></a>
                    <form method="post" action="/admin/noticias.php" data-confirmar="Remover esta notícia? Esta ação não pode ser desfeita.">
                      <?= csrf_field() ?>
                      <input type="hidden" name="acao" value="remover">
                      <input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
                      <button class="botao botao--pequeno botao--perigo" type="submit">Remover<span class="so-leitor"> <?= e($n['titulo']) ?></span></button>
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
