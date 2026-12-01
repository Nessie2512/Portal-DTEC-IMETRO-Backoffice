<?php
/**
 * Contactos e Inscrições: formulário de candidatura + formulário de contacto.
 * Validação SEMPRE repetida no servidor (a validação JS é apenas conveniência).
 * Padrão Post/Redirect/Get: evita reenvio ao atualizar a página.
 */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$pdo = db();
$cursos = $pdo->query('SELECT id, nome FROM cursos WHERE ativo = 1 ORDER BY nome')->fetchAll();
$cursoIds = array_map(static fn($c) => (int) $c['id'], $cursos);

const ESCOLARIDADES = ['Ensino Médio em curso', 'Ensino Médio concluído', 'Frequência universitária', 'Licenciatura concluída', 'Outra'];

$errC = [];   // erros da candidatura (campo => mensagem)
$errM = [];   // erros do formulário de contacto
$old = [];    // valores reenviados, para repreencher o formulário
$formComErro = '';

if (is_post()) {
    $form = post_str('form');
    $old = $_POST;

    if (!csrf_valid()) {
        flash('erro', 'O pedido expirou ou é inválido. Por favor, tente novamente.');
        redirect('/contactos.php');
    }

    if ($form === 'candidatura') {
        $nome   = post_str('nome');
        $email  = post_str('email');
        $tel    = post_str('telefone');
        $nasc   = post_str('data_nascimento');
        $curso  = (int) post_str('curso_id');
        $escol  = post_str('escolaridade');
        $motiv  = post_str('motivacao');

        if ($nome === '' || str_len($nome) < 3 || str_len($nome) > 120) { $errC['nome'] = 'Indique o nome completo (3 a 120 caracteres).'; }
        if (!valid_email($email))           { $errC['email'] = 'Indique um endereço de e-mail válido.'; }
        if (!valid_phone($tel))             { $errC['telefone'] = 'Indique um telefone válido (7 a 20 dígitos).'; }
        if (!valid_date($nasc) || $nasc > date('Y-m-d', strtotime('-14 years')) || $nasc < date('Y-m-d', strtotime('-100 years'))) {
            $errC['data_nascimento'] = 'Indique uma data de nascimento válida.';
        }
        if (!in_array($curso, $cursoIds, true)) { $errC['curso_id'] = 'Selecione um curso da lista.'; }
        if (!in_array($escol, ESCOLARIDADES, true)) { $errC['escolaridade'] = 'Selecione o nível de escolaridade.'; }
        if (str_len($motiv) < 20 || str_len($motiv) > 1000) { $errC['motivacao'] = 'Descreva a sua motivação (20 a 1000 caracteres).'; }
        if (post_str('aceito') !== '1')     { $errC['aceito'] = 'É necessário aceitar o tratamento dos dados.'; }

        if (!$errC) {
            $ins = $pdo->prepare(
                'INSERT INTO candidaturas (nome, email, telefone, data_nascimento, curso_id, escolaridade, motivacao)
                 VALUES (:nome, :email, :tel, :nasc, :curso, :escol, :motiv)'
            );
            $ins->execute([':nome' => $nome, ':email' => $email, ':tel' => $tel, ':nasc' => $nasc,
                           ':curso' => $curso, ':escol' => $escol, ':motiv' => $motiv]);
            flash('sucesso', 'Candidatura submetida com sucesso! A secretaria entrará em contacto através do e-mail indicado.');
            redirect('/contactos.php#inscricao');
        }
        $formComErro = 'candidatura';
    } elseif ($form === 'contacto') {
        $nome = post_str('c_nome');
        $email = post_str('c_email');
        $assunto = post_str('c_assunto');
        $msg = post_str('c_mensagem');

        if ($nome === '' || str_len($nome) < 3 || str_len($nome) > 120) { $errM['c_nome'] = 'Indique o seu nome (3 a 120 caracteres).'; }
        if (!valid_email($email))   { $errM['c_email'] = 'Indique um endereço de e-mail válido.'; }
        if ($assunto === '' || str_len($assunto) > 150) { $errM['c_assunto'] = 'Indique o assunto (até 150 caracteres).'; }
        if (str_len($msg) < 10 || str_len($msg) > 2000) { $errM['c_mensagem'] = 'Escreva a mensagem (10 a 2000 caracteres).'; }

        if (!$errM) {
            $ins = $pdo->prepare('INSERT INTO mensagens (nome, email, assunto, mensagem) VALUES (:n, :e, :a, :m)');
            $ins->execute([':n' => $nome, ':e' => $email, ':a' => $assunto, ':m' => $msg]);
            flash('sucesso', 'Mensagem enviada com sucesso. Obrigado pelo contacto!');
            redirect('/contactos.php#contacto');
        }
        $formComErro = 'contacto';
    }
}

/** Valor reenviado (escapado) para repreencher campos. */
function old(array $old, string $key, string $default = ''): string
{
    return e(isset($old[$key]) && is_string($old[$key]) ? $old[$key] : $default);
}

/** Atributos de acessibilidade + bloco de erro de um campo. */
function err_attr(array $errs, string $id): string
{
    return isset($errs[$id]) ? ' aria-invalid="true" aria-describedby="erro-' . e($id) . '"' : '';
}

function err_msg(array $errs, string $id): string
{
    return '<span class="erro-campo" id="erro-' . e($id) . '" data-erro-para="' . e($id) . '"' . (isset($errs[$id]) ? ' role="alert"' : '') . '>'
        . (isset($errs[$id]) ? e($errs[$id]) : '') . '</span>';
}

$cursoPre = (int) ($old['curso_id'] ?? get_int('curso'));
$pageTitle = 'Contactos e Inscrições';
$currentPage = 'contactos';
$metaDesc = 'Candidate-se online aos cursos do IMETRO ou envie-nos uma mensagem.';
$needsValidation = true;
require __DIR__ . '/includes/header.php';
?>
    <div class="container seccao">
      <nav class="migalhas" aria-label="Localização">
        <ol><li><a href="/index.php">Início</a></li><li aria-current="page">Contactos e Inscrições</li></ol>
      </nav>
      <h1>Contactos e Inscrições</h1>

      <div aria-live="polite"><?= flash_render() ?></div>

      <section id="inscricao" aria-labelledby="titulo-inscricao">
        <h2 id="titulo-inscricao">Candidatura online</h2>
        <p>Campos marcados com <span aria-hidden="true">*</span><span class="so-leitor">asterisco</span> são obrigatórios.</p>

        <form class="formulario" method="post" action="/contactos.php#inscricao" novalidate data-validar>
          <?= csrf_field() ?>
          <input type="hidden" name="form" value="candidatura">
          <?php if ($errC): ?>
            <div class="alerta alerta--erro" role="alert" tabindex="-1" data-resumo>Corrija os campos assinalados e volte a submeter.</div>
          <?php else: ?>
            <div class="alerta alerta--erro" role="alert" tabindex="-1" data-resumo hidden></div>
          <?php endif; ?>

          <div class="campo">
            <label for="nome">Nome completo *</label>
            <input type="text" id="nome" name="nome" required minlength="3" maxlength="120" autocomplete="name" value="<?= old($old, 'nome') ?>"<?= err_attr($errC, 'nome') ?>>
            <?= err_msg($errC, 'nome') ?>
          </div>

          <div class="campo">
            <label for="email">E-mail *</label>
            <input type="email" id="email" name="email" required maxlength="150" autocomplete="email" value="<?= old($old, 'email') ?>"<?= err_attr($errC, 'email') ?>>
            <?= err_msg($errC, 'email') ?>
          </div>

          <div class="campo">
            <label for="telefone">Telefone *</label>
            <input type="tel" id="telefone" name="telefone" required maxlength="20" autocomplete="tel" placeholder="+244 900 000 000" value="<?= old($old, 'telefone') ?>"<?= err_attr($errC, 'telefone') ?>>
            <?= err_msg($errC, 'telefone') ?>
          </div>

          <div class="campo">
            <label for="data_nascimento">Data de nascimento *</label>
            <input type="date" id="data_nascimento" name="data_nascimento" required value="<?= old($old, 'data_nascimento') ?>"<?= err_attr($errC, 'data_nascimento') ?>>
            <?= err_msg($errC, 'data_nascimento') ?>
          </div>

          <div class="campo">
            <label for="curso_id">Curso pretendido *</label>
            <select id="curso_id" name="curso_id" required<?= err_attr($errC, 'curso_id') ?>>
              <option value="">Selecione um curso</option>
              <?php foreach ($cursos as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= $cursoPre === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option>
              <?php endforeach; ?>
            </select>
            <?= err_msg($errC, 'curso_id') ?>
          </div>

          <div class="campo">
            <label for="escolaridade">Nível de escolaridade *</label>
            <select id="escolaridade" name="escolaridade" required<?= err_attr($errC, 'escolaridade') ?>>
              <option value="">Selecione</option>
              <?php foreach (ESCOLARIDADES as $esc): ?>
                <option value="<?= e($esc) ?>"<?= (($old['escolaridade'] ?? '') === $esc) ? ' selected' : '' ?>><?= e($esc) ?></option>
              <?php endforeach; ?>
            </select>
            <?= err_msg($errC, 'escolaridade') ?>
          </div>

          <div class="campo">
            <label for="motivacao">Motivação *</label>
            <textarea id="motivacao" name="motivacao" rows="5" required minlength="20" maxlength="1000"<?= err_attr($errC, 'motivacao') ?>><?= old($old, 'motivacao') ?></textarea>
            <?= err_msg($errC, 'motivacao') ?>
          </div>

          <div class="campo campo--check">
            <input type="checkbox" id="aceito" name="aceito" value="1" required<?= (($old['aceito'] ?? '') === '1') ? ' checked' : '' ?><?= err_attr($errC, 'aceito') ?>>
            <label for="aceito">Aceito que os meus dados sejam tratados para efeitos de candidatura. *</label>
            <?= err_msg($errC, 'aceito') ?>
          </div>

          <button class="botao" type="submit">Submeter candidatura</button>
        </form>
      </section>

      <section id="contacto" aria-labelledby="titulo-contacto">
        <h2 id="titulo-contacto">Fale connosco</h2>
        <div class="grelha grelha--2">
          <div>
            <h3>Informações</h3>
            <address>
              Instituto Superior Politécnico Metropolitano de Angola<br>
              Luanda, Angola<br>
              E-mail: <a href="mailto:dtec@imetro.example">dtec@imetro.example</a><br>
              Telefone: +244 900 000 000
            </address>

            <div class="tabela-wrap">
              <table class="tabela">
                <caption>Horário de atendimento da secretaria</caption>
                <thead><tr><th scope="col">Dias</th><th scope="col">Horário</th></tr></thead>
                <tbody>
                  <tr><th scope="row">Segunda a sexta-feira</th><td>08:00 – 17:00</td></tr>
                  <tr><th scope="row">Sábado</th><td>08:00 – 12:00</td></tr>
                  <tr><th scope="row">Domingo e feriados</th><td>Encerrado</td></tr>
                </tbody>
              </table>
            </div>
          </div>

          <div>
            <h3>Enviar mensagem</h3>
            <form class="formulario" method="post" action="/contactos.php#contacto" novalidate data-validar>
              <?= csrf_field() ?>
              <input type="hidden" name="form" value="contacto">
              <?php if ($errM): ?>
                <div class="alerta alerta--erro" role="alert" tabindex="-1" data-resumo>Corrija os campos assinalados e volte a enviar.</div>
              <?php else: ?>
                <div class="alerta alerta--erro" role="alert" tabindex="-1" data-resumo hidden></div>
              <?php endif; ?>

              <div class="campo">
                <label for="c_nome">Nome *</label>
                <input type="text" id="c_nome" name="c_nome" required minlength="3" maxlength="120" autocomplete="name" value="<?= old($old, 'c_nome') ?>"<?= err_attr($errM, 'c_nome') ?>>
                <?= err_msg($errM, 'c_nome') ?>
              </div>
              <div class="campo">
                <label for="c_email">E-mail *</label>
                <input type="email" id="c_email" name="c_email" required maxlength="150" autocomplete="email" value="<?= old($old, 'c_email') ?>"<?= err_attr($errM, 'c_email') ?>>
                <?= err_msg($errM, 'c_email') ?>
              </div>
              <div class="campo">
                <label for="c_assunto">Assunto *</label>
                <input type="text" id="c_assunto" name="c_assunto" required maxlength="150" value="<?= old($old, 'c_assunto') ?>"<?= err_attr($errM, 'c_assunto') ?>>
                <?= err_msg($errM, 'c_assunto') ?>
              </div>
              <div class="campo">
                <label for="c_mensagem">Mensagem *</label>
                <textarea id="c_mensagem" name="c_mensagem" rows="5" required minlength="10" maxlength="2000"<?= err_attr($errM, 'c_mensagem') ?>><?= old($old, 'c_mensagem') ?></textarea>
                <?= err_msg($errM, 'c_mensagem') ?>
              </div>
              <button class="botao" type="submit">Enviar mensagem</button>
            </form>
          </div>
        </div>
      </section>
    </div>
<?php require __DIR__ . '/includes/footer.php'; ?>
