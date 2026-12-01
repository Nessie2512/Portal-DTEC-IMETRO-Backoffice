<?php
/** Painel inicial do backoffice: contadores e candidaturas recentes. */
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$pdo = db();
$cont = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM noticias)  AS noticias,
       (SELECT COUNT(*) FROM eventos)   AS eventos,
       (SELECT COUNT(*) FROM cursos)    AS cursos,
       (SELECT COUNT(*) FROM candidaturas WHERE estado = 'pendente') AS cand_pendentes,
       (SELECT COUNT(*) FROM mensagens WHERE lida = 0) AS msg_novas"
)->fetch();
$recentes = $pdo->query(
    'SELECT c.id, c.nome, c.estado, c.criado_em, cu.nome AS curso
     FROM candidaturas c LEFT JOIN cursos cu ON cu.id = c.curso_id
     ORDER BY c.criado_em DESC, c.id DESC LIMIT 5'
)->fetchAll();

$adminTitle = 'Painel';
$adminCurrent = 'painel';
require __DIR__ . '/../includes/admin_header.php';
?>
    <h1>Painel de administração</h1>
    <p>Bem-vindo, <?= e($_SESSION['admin_nome'] ?? '') ?>.</p>

    <ul class="estatisticas">
      <li><strong><?= (int) $cont['noticias'] ?></strong><a href="/admin/noticias.php">Notícias</a></li>
      <li><strong><?= (int) $cont['eventos'] ?></strong><a href="/admin/eventos.php">Eventos</a></li>
      <li><strong><?= (int) $cont['cursos'] ?></strong><a href="/admin/cursos.php">Cursos</a></li>
      <li><strong><?= (int) $cont['cand_pendentes'] ?></strong><a href="/admin/candidaturas.php?estado=pendente">Candidaturas pendentes</a></li>
    </ul>
    <p>Mensagens por ler: <strong><?= (int) $cont['msg_novas'] ?></strong> — <a href="/admin/mensagens.php">abrir mensagens</a></p>

    <section class="painel" aria-labelledby="titulo-recentes">
      <h2 id="titulo-recentes">Candidaturas recentes</h2>
      <?php if (!$recentes): ?>
        <p>Ainda não existem candidaturas.</p>
      <?php else: ?>
        <div class="tabela-wrap">
          <table class="tabela tabela--compacta">
            <caption>Últimas 5 candidaturas recebidas</caption>
            <thead><tr><th scope="col">Candidato</th><th scope="col">Curso</th><th scope="col">Estado</th><th scope="col">Data</th></tr></thead>
            <tbody>
              <?php foreach ($recentes as $r): ?>
                <tr>
                  <th scope="row"><a href="/admin/candidaturas.php?id=<?= (int) $r['id'] ?>"><?= e($r['nome']) ?></a></th>
                  <td><?= e($r['curso'] ?? '—') ?></td>
                  <td><?= e(ESTADOS_CANDIDATURA[$r['estado']] ?? $r['estado']) ?></td>
                  <td><?= e(format_date($r['criado_em'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
