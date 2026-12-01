<?php
/** Backoffice › Cursos: criar e editar. O slug (URL amigável) é gerado na criação e mantém-se estável. */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
$id = get_int('id');
$c = ['nome' => '', 'grau' => 'Licenciatura', 'duracao_anos' => 4, 'vagas' => 40, 'descricao' => '',
      'objetivos' => '', 'saidas_profissionais' => '', 'imagem' => null, 'ativo' => 1];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM cursos WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('erro', 'Curso não encontrado.');
        redirect('/admin/cursos.php');
    }
    $c = $row;
}

$errors = [];
if (is_post()) {
    require_csrf('/admin/cursos.php');
    $c['nome']      = post_str('nome');
    $c['grau']      = post_str('grau');
    $c['duracao_anos'] = (int) post_str('duracao_anos');
    $c['vagas']     = (int) post_str('vagas');
    $c['descricao'] = post_str('descricao');
    $c['objetivos'] = post_str('objetivos');
    $c['saidas_profissionais'] = post_str('saidas_profissionais');
    $c['ativo']     = post_str('ativo') === '1' ? 1 : 0;

    if ($c['nome'] === '' || str_len($c['nome']) > 150)  { $errors[] = 'O nome é obrigatório (máx. 150 caracteres).'; }
    if (!in_array($c['grau'], GRAUS, true))             { $errors[] = 'Grau inválido.'; }
    if ($c['duracao_anos'] < 1 || $c['duracao_anos'] > 8) { $errors[] = 'A duração deve estar entre 1 e 8 anos.'; }
    if ($c['vagas'] < 1 || $c['vagas'] > 1000)          { $errors[] = 'As vagas devem estar entre 1 e 1000.'; }
    if ($c['descricao'] === '' || str_len($c['descricao']) > 3000) { $errors[] = 'A descrição é obrigatória (máx. 3000 caracteres).'; }
    if ($c['objetivos'] === '' || str_len($c['objetivos']) > 3000) { $errors[] = 'Os objetivos são obrigatórios (máx. 3000 caracteres).'; }
    if ($c['saidas_profissionais'] === '' || str_len($c['saidas_profissionais']) > 3000) { $errors[] = 'As saídas profissionais são obrigatórias (máx. 3000 caracteres).'; }

    if (!$errors) {
        $imagem = $c['imagem'];
        if (post_str('remover_imagem') === '1') {
            delete_image($imagem);
            $imagem = null;
        }
        $imagem = save_uploaded_image('imagem', $imagem, $errors);
        $c['imagem'] = $imagem;
    }

    if (!$errors) {
        $params = [':n' => $c['nome'], ':g' => $c['grau'], ':d' => $c['duracao_anos'], ':v' => $c['vagas'],
                   ':de' => $c['descricao'], ':o' => $c['objetivos'], ':s' => $c['saidas_profissionais'],
                   ':i' => $c['imagem'], ':a' => $c['ativo']];
        if ($id > 0) {
            $params[':id'] = $id;
            $pdo->prepare('UPDATE cursos SET nome=:n, grau=:g, duracao_anos=:d, vagas=:v, descricao=:de, objetivos=:o,
                           saidas_profissionais=:s, imagem=:i, ativo=:a WHERE id=:id')->execute($params);
            flash('sucesso', 'Curso atualizado.');
            redirect('/admin/cursos.php');
        }
        // Slug único: acrescenta -2, -3... se já existir
        $base = slugify($c['nome']);
        $slug = $base;
        $chk = $pdo->prepare('SELECT COUNT(*) FROM cursos WHERE slug = :s');
        for ($i = 2; ; $i++) {
            $chk->execute([':s' => $slug]);
            if ((int) $chk->fetchColumn() === 0) { break; }
            $slug = $base . '-' . $i;
        }
        $params[':slug'] = $slug;
        $pdo->prepare('INSERT INTO cursos (nome, slug, grau, duracao_anos, vagas, descricao, objetivos, saidas_profissionais, imagem, ativo)
                       VALUES (:n,:slug,:g,:d,:v,:de,:o,:s,:i,:a)')->execute($params);
        flash('sucesso', 'Curso criado. Pode agora adicionar o horário.');
        redirect('/admin/horarios.php?curso=' . (int) $pdo->lastInsertId());
    }
}

$adminTitle = $id > 0 ? 'Editar curso' : 'Novo curso';
$adminCurrent = 'cursos';
require __DIR__ . '/../includes/admin_header.php';
?>
    <h1><?= e($adminTitle) ?></h1>
    <?= errors_render($errors) ?>
    <form class="formulario painel" method="post" enctype="multipart/form-data" action="/admin/curso_form.php<?= $id > 0 ? '?id=' . $id : '' ?>">
      <?= csrf_field() ?>
      <div class="campo">
        <label for="nome">Nome do curso</label>
        <input type="text" id="nome" name="nome" required maxlength="150" value="<?= e($c['nome']) ?>">
      </div>
      <div class="form-linha">
        <div class="campo">
          <label for="grau">Grau</label>
          <select id="grau" name="grau">
            <?php foreach (GRAUS as $g): ?>
              <option value="<?= e($g) ?>"<?= selected($c['grau'] === $g) ?>><?= e($g) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label for="duracao_anos">Duração (anos)</label>
          <input type="number" id="duracao_anos" name="duracao_anos" required min="1" max="8" value="<?= (int) $c['duracao_anos'] ?>">
        </div>
      </div>
      <div class="campo">
        <label for="vagas">Vagas</label>
        <input type="number" id="vagas" name="vagas" required min="1" max="1000" value="<?= (int) $c['vagas'] ?>">
      </div>
      <div class="campo">
        <label for="descricao">Descrição</label>
        <textarea id="descricao" name="descricao" rows="4" required maxlength="3000"><?= e($c['descricao']) ?></textarea>
      </div>
      <div class="campo">
        <label for="objetivos">Objetivos</label>
        <textarea id="objetivos" name="objetivos" rows="5" required maxlength="3000"><?= e($c['objetivos']) ?></textarea>
        <span class="ajuda">Um objetivo por linha (aparece como lista no portal).</span>
      </div>
      <div class="campo">
        <label for="saidas_profissionais">Saídas profissionais</label>
        <textarea id="saidas_profissionais" name="saidas_profissionais" rows="5" required maxlength="3000"><?= e($c['saidas_profissionais']) ?></textarea>
        <span class="ajuda">Uma saída por linha.</span>
      </div>
      <div class="campo">
        <label for="imagem">Imagem (JPEG, PNG ou WebP, até 2 MB)</label>
        <?php if ($c['imagem']): ?>
          <img class="miniatura" src="<?= e(image_url($c['imagem'])) ?>" width="192" height="108" alt="Imagem atual do curso">
        <?php endif; ?>
        <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp">
      </div>
      <?php if ($c['imagem']): ?>
        <div class="campo campo--check">
          <input type="checkbox" id="remover_imagem" name="remover_imagem" value="1">
          <label for="remover_imagem">Remover a imagem atual</label>
        </div>
      <?php endif; ?>
      <div class="campo campo--check">
        <input type="checkbox" id="ativo" name="ativo" value="1"<?= checked((bool) $c['ativo']) ?>>
        <label for="ativo">Ativo (visível no portal)</label>
      </div>
      <button class="botao" type="submit">Guardar</button>
      <a class="botao botao--secundario" href="/admin/cursos.php">Cancelar</a>
    </form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
