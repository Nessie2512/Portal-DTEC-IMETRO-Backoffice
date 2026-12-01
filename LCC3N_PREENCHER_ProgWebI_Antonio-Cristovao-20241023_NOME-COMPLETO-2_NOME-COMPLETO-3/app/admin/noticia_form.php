<?php
/** Backoffice › Notícias: criar e editar (com upload seguro de imagem). */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
$id = get_int('id');
$n = ['titulo' => '', 'resumo' => '', 'conteudo' => '', 'imagem' => null, 'publicada' => 1, 'data_publicacao' => date('Y-m-d')];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM noticias WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('erro', 'Notícia não encontrada.');
        redirect('/admin/noticias.php');
    }
    $n = $row;
}

$errors = [];
if (is_post()) {
    require_csrf('/admin/noticias.php');
    $n['titulo']          = post_str('titulo');
    $n['resumo']          = post_str('resumo');
    $n['conteudo']        = post_str('conteudo');
    $n['publicada']       = post_str('publicada') === '1' ? 1 : 0;
    $n['data_publicacao'] = post_str('data_publicacao');

    if ($n['titulo'] === '' || str_len($n['titulo']) > 200)   { $errors[] = 'O título é obrigatório (máx. 200 caracteres).'; }
    if ($n['resumo'] === '' || str_len($n['resumo']) > 300)   { $errors[] = 'O resumo é obrigatório (máx. 300 caracteres).'; }
    if ($n['conteudo'] === '' || str_len($n['conteudo']) > 20000) { $errors[] = 'O conteúdo é obrigatório (máx. 20 000 caracteres).'; }
    if (!valid_date($n['data_publicacao']))                   { $errors[] = 'Data de publicação inválida.'; }

    if (!$errors) {
        $imagem = $n['imagem'];
        if (post_str('remover_imagem') === '1') {
            delete_image($imagem);
            $imagem = null;
        }
        $imagem = save_uploaded_image('imagem', $imagem, $errors);
        $n['imagem'] = $imagem;
    }

    if (!$errors) {
        $params = [':t' => $n['titulo'], ':r' => $n['resumo'], ':c' => $n['conteudo'],
                   ':i' => $n['imagem'], ':p' => $n['publicada'], ':d' => $n['data_publicacao']];
        if ($id > 0) {
            $params[':id'] = $id;
            $pdo->prepare('UPDATE noticias SET titulo=:t, resumo=:r, conteudo=:c, imagem=:i, publicada=:p, data_publicacao=:d WHERE id=:id')->execute($params);
            flash('sucesso', 'Notícia atualizada.');
        } else {
            $pdo->prepare('INSERT INTO noticias (titulo, resumo, conteudo, imagem, publicada, data_publicacao) VALUES (:t,:r,:c,:i,:p,:d)')->execute($params);
            flash('sucesso', 'Notícia criada.');
        }
        redirect('/admin/noticias.php');
    }
}

$adminTitle = $id > 0 ? 'Editar notícia' : 'Nova notícia';
$adminCurrent = 'noticias';
require __DIR__ . '/../includes/admin_header.php';
?>
    <h1><?= e($adminTitle) ?></h1>
    <?= errors_render($errors) ?>
    <form class="formulario painel" method="post" enctype="multipart/form-data" action="/admin/noticia_form.php<?= $id > 0 ? '?id=' . $id : '' ?>">
      <?= csrf_field() ?>
      <div class="campo">
        <label for="titulo">Título</label>
        <input type="text" id="titulo" name="titulo" required maxlength="200" value="<?= e($n['titulo']) ?>">
      </div>
      <div class="campo">
        <label for="resumo">Resumo (aparece nas listagens)</label>
        <textarea id="resumo" name="resumo" rows="2" required maxlength="300"><?= e($n['resumo']) ?></textarea>
      </div>
      <div class="campo">
        <label for="texto">Conteúdo</label>
        <textarea id="texto" name="conteudo" rows="10" required maxlength="20000"><?= e($n['conteudo']) ?></textarea>
        <span class="ajuda">Uma linha em branco separa parágrafos. HTML não é permitido (é escapado).</span>
      </div>
      <div class="campo">
        <label for="data_publicacao">Data de publicação</label>
        <input type="date" id="data_publicacao" name="data_publicacao" required value="<?= e($n['data_publicacao']) ?>">
      </div>
      <div class="campo">
        <label for="imagem">Imagem (JPEG, PNG ou WebP, até 2 MB)</label>
        <?php if ($n['imagem']): ?>
          <img class="miniatura" src="<?= e(image_url($n['imagem'])) ?>" width="192" height="108" alt="Imagem atual da notícia">
        <?php endif; ?>
        <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp">
      </div>
      <?php if ($n['imagem']): ?>
        <div class="campo campo--check">
          <input type="checkbox" id="remover_imagem" name="remover_imagem" value="1">
          <label for="remover_imagem">Remover a imagem atual</label>
        </div>
      <?php endif; ?>
      <div class="campo campo--check">
        <input type="checkbox" id="publicada" name="publicada" value="1"<?= checked((bool) $n['publicada']) ?>>
        <label for="publicada">Publicada (visível no portal)</label>
      </div>
      <button class="botao" type="submit">Guardar</button>
      <a class="botao botao--secundario" href="/admin/noticias.php">Cancelar</a>
    </form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
