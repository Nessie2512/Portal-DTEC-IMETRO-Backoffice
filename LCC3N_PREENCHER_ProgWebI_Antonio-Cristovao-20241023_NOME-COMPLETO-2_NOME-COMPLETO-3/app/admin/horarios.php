<?php
/** Backoffice › Cursos › Horários: adicionar, editar e remover aulas de um curso. */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
$cursoId = get_int('curso');
$stmt = $pdo->prepare('SELECT id, nome, duracao_anos FROM cursos WHERE id = :id');
$stmt->execute([':id' => $cursoId]);
$curso = $stmt->fetch();
if (!$curso) {
    flash('erro', 'Curso não encontrado.');
    redirect('/admin/cursos.php');
}
$back = '/admin/horarios.php?curso=' . $cursoId;

$h = ['id' => 0, 'ano' => 1, 'dia_semana' => 1, 'hora_inicio' => '18:00', 'hora_fim' => '19:30', 'disciplina' => '', 'sala' => ''];
$editId = get_int('editar');
if ($editId > 0) {
    $s = $pdo->prepare('SELECT * FROM horarios WHERE id = :id AND curso_id = :c');
    $s->execute([':id' => $editId, ':c' => $cursoId]);
    $found = $s->fetch();
    if ($found) {
        $h = $found;
        $h['hora_inicio'] = format_time($found['hora_inicio']);
        $h['hora_fim'] = format_time($found['hora_fim']);
    }
}

$errors = [];
if (is_post()) {
    require_csrf($back);
    $acao = post_str('acao');
    $hid = (int) post_str('id');

    if ($acao === 'remover' && $hid > 0) {
        $pdo->prepare('DELETE FROM horarios WHERE id = :id AND curso_id = :c')->execute([':id' => $hid, ':c' => $cursoId]);
        flash('sucesso', 'Aula removida do horário.');
        redirect($back);
    }

    if ($acao === 'guardar') {
        $h = ['id' => $hid, 'ano' => (int) post_str('ano'), 'dia_semana' => (int) post_str('dia_semana'),
              'hora_inicio' => post_str('hora_inicio'), 'hora_fim' => post_str('hora_fim'),
              'disciplina' => post_str('disciplina'), 'sala' => post_str('sala')];
        $horaOk = static fn(string $t): bool => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t);

        if ($h['ano'] < 1 || $h['ano'] > (int) $curso['duracao_anos']) { $errors[] = 'O ano deve estar entre 1 e ' . (int) $curso['duracao_anos'] . '.'; }
        if (!isset(DIAS_SEMANA[$h['dia_semana']]))                       { $errors[] = 'Dia da semana inválido.'; }
        if (!$horaOk($h['hora_inicio']) || !$horaOk($h['hora_fim']))     { $errors[] = 'Horas inválidas (formato HH:MM).'; }
        elseif ($h['hora_fim'] <= $h['hora_inicio'])                      { $errors[] = 'A hora de fim tem de ser posterior à de início.'; }
        if ($h['disciplina'] === '' || str_len($h['disciplina']) > 120)  { $errors[] = 'A disciplina é obrigatória (máx. 120 caracteres).'; }
        if ($h['sala'] === '' || str_len($h['sala']) > 40)               { $errors[] = 'A sala é obrigatória (máx. 40 caracteres).'; }

        if (!$errors) {
            $p = [':c' => $cursoId, ':a' => $h['ano'], ':d' => $h['dia_semana'], ':hi' => $h['hora_inicio'],
                  ':hf' => $h['hora_fim'], ':di' => $h['disciplina'], ':s' => $h['sala']];
            if ($hid > 0) {
                $p[':id'] = $hid;
                $pdo->prepare('UPDATE horarios SET ano=:a, dia_semana=:d, hora_inicio=:hi, hora_fim=:hf, disciplina=:di, sala=:s
                               WHERE id=:id AND curso_id=:c')->execute($p);
                flash('sucesso', 'Aula atualizada.');
            } else {
                $pdo->prepare('INSERT INTO horarios (curso_id, ano, dia_semana, hora_inicio, hora_fim, disciplina, sala)
                               VALUES (:c,:a,:d,:hi,:hf,:di,:s)')->execute($p);
                flash('sucesso', 'Aula adicionada ao horário.');
            }
            redirect($back);
        }
    }
}

$s = $pdo->prepare('SELECT * FROM horarios WHERE curso_id = :c ORDER BY ano, dia_semana, hora_inicio');
$s->execute([':c' => $cursoId]);
$aulas = $s->fetchAll();

$adminTitle = 'Horários — ' . $curso['nome'];
$adminCurrent = 'cursos';
require __DIR__ . '/../includes/admin_header.php';
?>
    <nav class="migalhas" aria-label="Localização">
      <ol><li><a href="/admin/cursos.php">Cursos</a></li><li aria-current="page">Horários</li></ol>
    </nav>
    <h1>Horário: <?= e($curso['nome']) ?></h1>

    <?php if (!$aulas): ?>
      <p>Este curso ainda não tem aulas no horário.</p>
    <?php else: ?>
      <div class="tabela-wrap">
        <table class="tabela tabela--compacta">
          <caption>Aulas do curso, ordenadas por ano e dia da semana</caption>
          <thead><tr><th scope="col">Ano</th><th scope="col">Dia</th><th scope="col">Hora</th><th scope="col">Disciplina</th><th scope="col">Sala</th><th scope="col">Ações</th></tr></thead>
          <tbody>
            <?php foreach ($aulas as $a): ?>
              <tr>
                <td><?= (int) $a['ano'] ?>.º</td>
                <th scope="row"><?= e(DIAS_SEMANA[(int) $a['dia_semana']] ?? '') ?></th>
                <td><?= e(format_time($a['hora_inicio'])) ?> – <?= e(format_time($a['hora_fim'])) ?></td>
                <td><?= e($a['disciplina']) ?></td>
                <td><?= e($a['sala']) ?></td>
                <td>
                  <div class="acoes">
                    <a class="botao botao--pequeno botao--secundario" href="<?= e($back) ?>&amp;editar=<?= (int) $a['id'] ?>#form-aula">Editar<span class="so-leitor"> <?= e($a['disciplina']) ?></span></a>
                    <form method="post" action="<?= e($back) ?>" data-confirmar="Remover esta aula do horário?">
                      <?= csrf_field() ?>
                      <input type="hidden" name="acao" value="remover">
                      <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                      <button class="botao botao--pequeno botao--perigo" type="submit">Remover<span class="so-leitor"> <?= e($a['disciplina']) ?></span></button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <section class="painel" id="form-aula" aria-labelledby="titulo-form-aula">
      <h2 id="titulo-form-aula"><?= $h['id'] ? 'Editar aula' : 'Adicionar aula' ?></h2>
      <?= errors_render($errors) ?>
      <form class="formulario" method="post" action="<?= e($back) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="acao" value="guardar">
        <input type="hidden" name="id" value="<?= (int) $h['id'] ?>">
        <div class="form-linha">
          <div class="campo">
            <label for="ano">Ano curricular</label>
            <input type="number" id="ano" name="ano" required min="1" max="<?= (int) $curso['duracao_anos'] ?>" value="<?= (int) $h['ano'] ?>">
          </div>
          <div class="campo">
            <label for="dia_semana">Dia da semana</label>
            <select id="dia_semana" name="dia_semana">
              <?php foreach (DIAS_SEMANA as $num => $nome): ?>
                <option value="<?= (int) $num ?>"<?= selected((int) $h['dia_semana'] === $num) ?>><?= e($nome) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="campo">
            <label for="hora_inicio">Hora de início</label>
            <input type="time" id="hora_inicio" name="hora_inicio" required value="<?= e($h['hora_inicio']) ?>">
          </div>
          <div class="campo">
            <label for="hora_fim">Hora de fim</label>
            <input type="time" id="hora_fim" name="hora_fim" required value="<?= e($h['hora_fim']) ?>">
          </div>
        </div>
        <div class="campo">
          <label for="disciplina">Disciplina</label>
          <input type="text" id="disciplina" name="disciplina" required maxlength="120" value="<?= e($h['disciplina']) ?>">
        </div>
        <div class="campo">
          <label for="sala">Sala</label>
          <input type="text" id="sala" name="sala" required maxlength="40" value="<?= e($h['sala']) ?>">
        </div>
        <button class="botao" type="submit"><?= $h['id'] ? 'Guardar alterações' : 'Adicionar aula' ?></button>
        <?php if ($h['id']): ?><a class="botao botao--secundario" href="<?= e($back) ?>">Cancelar edição</a><?php endif; ?>
      </form>
    </section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
