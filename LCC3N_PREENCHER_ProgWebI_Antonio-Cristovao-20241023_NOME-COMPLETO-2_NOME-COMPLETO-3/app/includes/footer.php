<?php
/** Rodapé comum. Defina $needsValidation = true nas páginas com formulários (carrega jQuery + validação). */
?>
  </main>
  <footer class="rodape">
    <div class="container rodape__grelha">
      <section aria-labelledby="rod-contactos">
        <h2 id="rod-contactos" class="rodape__titulo">Contactos</h2>
        <address>
          Instituto Superior Politécnico Metropolitano de Angola<br>
          Luanda, Angola<br>
          <a href="mailto:dtec@imetro.example">dtec@imetro.example</a><br>
          Tel.: +244 900 000 000
        </address>
      </section>
      <nav aria-label="Ligações do rodapé">
        <h2 class="rodape__titulo">Navegação</h2>
        <ul class="lista-simples">
          <li><a href="/index.php">Início</a></li>
          <li><a href="/cursos.php">Cursos</a></li>
          <li><a href="/noticias.php">Notícias e Eventos</a></li>
          <li><a href="/contactos.php">Contactos e Inscrições</a></li>
          <li><a href="/admin/login.php">Área de administração</a></li>
        </ul>
      </nav>
      <section aria-labelledby="rod-sobre">
        <h2 id="rod-sobre" class="rodape__titulo">Sobre este portal</h2>
        <p>Projeto prático de Programação Web I. Os conteúdos apresentados são fictícios e servem apenas para demonstração.</p>
      </section>
    </div>
    <p class="rodape__copy container">&copy; <?= date('Y') ?> <?= e(SITE_FULL_NAME) ?>. Todos os direitos reservados.</p>
  </footer>
  <?php if (!empty($needsValidation)): ?>
    <script src="/js/jquery.min.js"></script>
    <script src="/js/validacao.js"></script>
  <?php endif; ?>
</body>
</html>
