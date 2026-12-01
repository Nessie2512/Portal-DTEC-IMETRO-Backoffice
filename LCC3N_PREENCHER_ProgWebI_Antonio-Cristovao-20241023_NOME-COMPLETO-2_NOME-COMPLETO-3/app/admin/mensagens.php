<?php
/** Backoffice › Mensagens do formulário de contacto: ler, marcar como lida e remover. */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();

if (is_post()) {
    require_csrf('/admin/mensagens.php');
    $id = (int) post_str('id');
    $acao = post_str('acao');
    if ($id > 0 && $acao === 'lida') {
        $pdo->prepare('UPDATE mensagens SET lida = 1 WHERE id = :id')->execute([':id' => $id]);
        flash('sucesso', 'Mensagem marcada como lida.');
    } elseif ($id > 0 && $acao === 'remover') {
        $pdo->prepare('DELETE FROM mensagens WHERE id = :id')->execute([':id' => $id]);
        flash('sucesso', 'Mensagem removida.');
    }
    redirect('/admin/mensagens.php');
}

$lista = $pdo->query('SELECT * FROM mensagens ORDER BY lida ASC, criado_em DESC, id DESC LIMIT 200')->fetchAll();

$adminTitle = 'Mensagens';
$adminCurrent = 'mensagens';
require __DIR__ . '/../includes/admin_header.php';
?>
    <h1>Mensagens de contacto</h1>
    <?php if (!$lista): ?>
      <p>Não existem mensagens.</p>
    <?php else: foreach ($lista as $m): ?>
      <article class="painel">
        <h2><?= e($m['assunto']) ?> <?= $m['lida'] ? '' : '<span class="etiqueta etiqueta--aviso">Nova</span>' ?></h2>
        <p class="meta">De <?= e($m['nome']) ?> (<a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>) · <?= e(format_datetime($m['criado_em'])) ?></p>
        <p class="texto-longo"><?= e($m['mensagem']) ?></p>
        <div class="acoes">
          <?php if (!$m['lida']): ?>
            <form method="post" action="/admin/mensagens.php">
              <?= csrf_field() ?>
              <input type="hidden" name="acao" value="lida">
              <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
              <button class="botao botao--pequeno botao--secundario" type="submit">Marcar como lida<span class="so-leitor"> (<?= e($m['assunto']) ?>)</span></button>
            </form>
          <?php endif; ?>
          <form method="post" action="/admin/mensagens.php" data-confirmar="Remover esta mensagem?">
            <?= csrf_field() ?>
            <input type="hidden" name="acao" value="remover">
            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button class="botao botao--pequeno botao--perigo" type="submit">Remover<span class="so-leitor"> (<?= e($m['assunto']) ?>)</span></button>
          </form>
        </div>
      </article>
    <?php endforeach; endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
