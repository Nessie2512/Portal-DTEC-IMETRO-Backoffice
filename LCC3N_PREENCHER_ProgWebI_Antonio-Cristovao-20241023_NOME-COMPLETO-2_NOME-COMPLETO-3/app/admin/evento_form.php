<?php
/** Backoffice › Eventos: criar e editar. */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
$id = get_int('id');
$ev = ['titulo' => '', 'descricao' => '', 'local' => '', 'data_inicio' => '', 'data_fim' => '', 'imagem' => null, 'publicado' => 1];

/** Converte "Y-m-d H:i:s" da BD para o formato do input datetime-local. */
function to_local(?string $dt): string
{
    $t = $dt ? strtotime($dt) : false;
    return $t ? date('Y-m-d\TH:i', $t) : '';
}

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM eventos WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('erro', 'Evento não encontrado.');
        redirect('/admin/eventos.php');
    }
    $ev = $row;
    $ev['data_inicio'] = to_local($row['data_inicio']);
    $ev['data_fim'] = to_local($row['data_fim']);
}

$errors = [];
if (is_post()) {
    require_csrf('/admin/eventos.php');
    $ev['titulo']      = post_str('titulo');
    $ev['descricao']   = post_str('descricao');
    $ev['local']       = post_str('local');
    $ev['data_inicio'] = post_str('data_inicio');
    $ev['data_fim']    = post_str('data_fim');
    $ev['publicado']   = post_str('publicado') === '1' ? 1 : 0;

    $inicio = valid_datetime_local($ev['data_inicio']);
    $fim = $ev['data_fim'] === '' ? null : valid_datetime_local($ev['data_fim']);

    if ($ev['titulo'] === '' || str_len($ev['titulo']) > 200)  { $errors[] = 'O título é obrigatório (máx. 200 caracteres).'; }
    if ($ev['descricao'] === '' || str_len($ev['descricao']) > 5000) { $errors[] = 'A descrição é obrigatória (máx. 5000 caracteres).'; }
    if ($ev['local'] === '' || str_len($ev['local']) > 150)    { $errors[] = 'O local é obrigatório (máx. 150 caracteres).'; }
    if ($inicio === null)                                      { $errors[] = 'Data e hora de início inválidas.'; }
    if ($ev['data_fim'] !== '' && $fim === null)               { $errors[] = 'Data e hora de fim inválidas.'; }
    if ($inicio !== null && $fim !== null && $fim < $inicio)   { $errors[] = 'O fim não pode ser anterior ao início.'; }

    if (!$errors) {
        $imagem = $ev['imagem'];
        if (post_str('remover_imagem') === '1') {
            delete_image($imagem);
            $imagem = null;
        }
        $imagem = save_uploaded_image('imagem', $imagem, $errors);
        $ev['imagem'] = $imagem;
    }

    if (!$errors) {
        $params = [':t' => $ev['titulo'], ':d' => $ev['descricao'], ':l' => $ev['local'], ':i' => $inicio,
                   ':f' => $fim, ':img' => $ev['imagem'], ':p' => $ev['publicado']];
        if ($id > 0) {
            $params[':id'] = $id;
            $pdo->prepare('UPDATE eventos SET titulo=:t, descricao=:d, local=:l, data_inicio=:i, data_fim=:f, imagem=:img, publicado=:p WHERE id=:id')->execute($params);
            flash('sucesso', 'Evento atualizado.');
        } else {
            $pdo->prepare('INSERT INTO eventos (titulo, descricao, local, data_inicio, data_fim, imagem, publicado) VALUES (:t,:d,:l,:i,:f,:img,:p)')->execute($params);
            flash('sucesso', 'Evento criado.');
        }
        redirect('/admin/eventos.php');
    }
}

$adminTitle = $id > 0 ? 'Editar evento' : 'Novo evento';
$adminCurrent = 'eventos';
require __DIR__ . '/../includes/admin_header.php';
?>
    <h1><?= e($adminTitle) ?></h1>
    <?= errors_render($errors) ?>
    <form class="formulario painel" method="post" enctype="multipart/form-data" action="/admin/evento_form.php<?= $id > 0 ? '?id=' . $id : '' ?>">
      <?= csrf_field() ?>
      <div class="campo">
        <label for="titulo">Título</label>
        <input type="text" id="titulo" name="titulo" required maxlength="200" value="<?= e($ev['titulo']) ?>">
      </div>
      <div class="campo">
        <label for="descricao">Descrição</label>
        <textarea id="descricao" name="descricao" rows="5" required maxlength="5000"><?= e($ev['descricao']) ?></textarea>
      </div>
      <div class="campo">
        <label for="local">Local</label>
        <input type="text" id="local" name="local" required maxlength="150" value="<?= e($ev['local']) ?>">
      </div>
      <div class="form-linha">
        <div class="campo">
          <label for="data_inicio">Início</label>
          <input type="datetime-local" id="data_inicio" name="data_inicio" required value="<?= e($ev['data_inicio']) ?>">
        </div>
        <div class="campo">
          <label for="data_fim">Fim (opcional)</label>
          <input type="datetime-local" id="data_fim" name="data_fim" value="<?= e($ev['data_fim']) ?>">
        </div>
      </div>
      <div class="campo">
        <label for="imagem">Imagem (JPEG, PNG ou WebP, até 2 MB)</label>
        <?php if ($ev['imagem']): ?>
          <img class="miniatura" src="<?= e(image_url($ev['imagem'])) ?>" width="192" height="108" alt="Imagem atual do evento">
        <?php endif; ?>
        <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp">
      </div>
      <?php if ($ev['imagem']): ?>
        <div class="campo campo--check">
          <input type="checkbox" id="remover_imagem" name="remover_imagem" value="1">
          <label for="remover_imagem">Remover a imagem atual</label>
        </div>
      <?php endif; ?>
      <div class="campo campo--check">
        <input type="checkbox" id="publicado" name="publicado" value="1"<?= checked((bool) $ev['publicado']) ?>>
        <label for="publicado">Publicado (visível no portal)</label>
      </div>
      <button class="botao" type="submit">Guardar</button>
      <a class="botao botao--secundario" href="/admin/eventos.php">Cancelar</a>
    </form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
