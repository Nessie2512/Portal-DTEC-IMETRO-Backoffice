# Relatório Técnico — Portal DTEC / IMETRO e Backoffice

**Disciplina:** Programação Web I (2026/2027) · **Curso:** Licenciatura em Ciência da Computação · **DTEC / IMETRO**
**Turma:** LCC3N · **Período:** ________ · **Data:** 1 de dezembro de 2026

| Estudante | N.º | Responsabilidade principal |
|---|---|---|
| António Cristóvão | 20241023 | (definir — ver §8) |
| ________________ | ______ | |
| ________________ | ______ | |

---

## 1. Resumo
Portal institucional do **Departamento de Tecnologias (DTEC) do IMETRO** com **backoffice** protegido. O portal público apresenta cursos, horários, notícias, eventos e recebe candidaturas e mensagens; o backoffice permite gerir esses conteúdos (CRUD) e tratar candidaturas. A aplicação é **PHP 8.3 + Apache + MySQL 8**, executada **inteiramente em contentores Docker** (`docker compose up -d --build`).

## 2. Arquitetura

### 2.1 Topologia dos contentores
```mermaid
flowchart LR
  B[Browser] -- "HTTP :8080" --> W
  subgraph Docker["Rede Docker interna: portal_net"]
    W["web<br/>php:8.3-apache<br/>PDO + pdo_mysql"]
    D[("db<br/>mysql:8.0")]
    W -- "TCP 3306 · host = db" --> D
  end
  W --- V1[(volume uploads_data<br/>/var/www/html/imagens/uploads)]
  D --- V2[(volume db_data<br/>/var/lib/mysql)]
  S[database.sql] -. "1.ª criação do volume<br/>/docker-entrypoint-initdb.d/" .-> D
```
- Só o `web` publica porta (8080). A porta 3306 **não** é exposta ao anfitrião.
- `DB_HOST=db` (nome do serviço = DNS interno). `depends_on: condition: service_healthy` + healthcheck `mysqladmin ping` (TCP) + *retry* na ligação PDO eliminam *race conditions* de arranque.
- Volumes persistentes: dados MySQL e imagens carregadas.

### 2.2 Camadas da aplicação
| Camada | Ficheiros | Função |
|---|---|---|
| Apresentação | `app/*.php`, `app/admin/*.php`, `css/`, `js/` | HTML5 semântico, CSS modular, validação cliente |
| Lógica | `includes/helpers.php`, `includes/auth.php` | XSS (`e()`), CSRF, flash, upload seguro, autenticação |
| Dados | `includes/db.php` (PDO), `database.sql` | Prepared statements reais, esquema, seed |
| Infraestrutura | `Dockerfile`, `docker-compose.yml`, `docker/*.conf` | Imagens, rede, volumes, cabeçalhos de segurança |

### 2.3 Esquema da base de dados
```mermaid
erDiagram
  admins { int id PK  varchar nome  varchar email UK  varchar password_hash }
  cursos { int id PK  varchar nome  varchar slug UK  enum grau  tinyint duracao_anos  smallint vagas  text descricao  text objetivos  text saidas_profissionais  varchar imagem  bool ativo }
  horarios { int id PK  int curso_id FK  tinyint ano  tinyint dia_semana  time hora_inicio  time hora_fim  varchar disciplina  varchar sala }
  candidaturas { int id PK  varchar nome  varchar email  varchar telefone  date data_nascimento  int curso_id FK  varchar escolaridade  text motivacao  enum estado }
  noticias { int id PK  varchar titulo  varchar resumo  text conteudo  varchar imagem  bool publicada  date data_publicacao }
  eventos { int id PK  varchar titulo  text descricao  varchar local  datetime data_inicio  datetime data_fim  varchar imagem  bool publicado }
  mensagens { int id PK  varchar nome  varchar email  varchar assunto  text mensagem  bool lida }
  cursos ||--o{ horarios : "ON DELETE CASCADE"
  cursos ||--o{ candidaturas : "ON DELETE SET NULL"
```

### 2.4 Estrutura de pastas
Ver `README.md §4`.

## 3. Arquitetura da Informação (Sitemap)
```mermaid
flowchart TD
  H["Início (index.php)"] --> C["Cursos (cursos.php)"]
  H --> N["Notícias e Eventos (noticias.php)"]
  H --> K["Contactos e Inscrições (contactos.php)"]
  C --> CD["Detalhe do curso + horários (curso.php?slug=)"]
  CD --> KI["Candidatar-me (contactos.php?curso=#inscricao)"]
  N --> ND["Notícia completa (noticias.php?id=)"]
  N --> NE["Agenda de eventos (#eventos)"]
  K --> KC["Candidatura online (#inscricao)"]
  K --> KM["Fale connosco (#contacto)"]
  H -. "rodapé" .-> L["Login (admin/login.php)"]
  L --> P["Painel (admin/index.php)"]
  P --> A1["Notícias → noticia_form"]
  P --> A2["Eventos → evento_form"]
  P --> A3["Cursos → curso_form → horarios"]
  P --> A4["Candidaturas → detalhe/estado"]
  P --> A5["Mensagens"]
```
Versão ASCII:
```
Portal
├── Início ......................... destaques (3 notícias, 3 eventos, 3 cursos), acesso rápido
├── Cursos ......................... resumo (tabela) + cartões
│   └── Curso (slug) ............... objetivos, saídas, horários por ano (tabelas)
│       └── → Candidatar-me
├── Notícias e Eventos ............. lista de notícias + agenda
│   └── Notícia (id)
├── Contactos e Inscrições ......... candidatura · mensagem · horário de atendimento
└── [rodapé] Área de administração
    └── Backoffice (sessão) ........ Painel · Notícias · Eventos · Cursos(+Horários) · Candidaturas · Mensagens
```
Princípios aplicados: rótulos iguais no menu, migalhas e títulos; máx. 2 níveis de profundidade pública; navegação principal e de rodapé consistentes; ligação "Saltar para o conteúdo".

## 4. Portal público — decisões técnicas
- **HTML5 semântico:** `header`, `nav` (com `aria-label`), `main`, `section` (com `aria-labelledby`), `article`, `footer`; um único `<h1>` por página e hierarquia sem saltos.
- **Tabelas:** `caption`, `thead`, `tbody`, `th scope="col|row"` (horários, cursos, eventos, atendimento).
- **CSS3 modular** (`base`, `layout`, `components`, `admin`): variáveis CSS, mobile-first com `min-width`, Flexbox (topo/nav) e Grid (cartões/rodapé), `:focus-visible` de alto contraste, `prefers-reduced-motion`.
- **Formulários:** cada campo tem `<label for>` ↔ `id`; erros em `<span class="erro-campo">` ligado por `aria-describedby`; `aria-invalid`.
- **Validação cliente** (`js/validacao.js`, jQuery 3.7.1): valida ao sair do campo e ao submeter; resumo `role="alert"` e **foco no 1.º campo inválido**; evita duplo envio. **O servidor valida sempre de novo** (`contactos.php`), com padrão Post/Redirect/Get.
- **CSP restritiva** (`default-src 'self'`): sem scripts/estilos inline.

## 5. Backoffice — descrição funcional e fluxos

### 5.1 Acesso e sessão
`/admin/login.php` → `password_verify` contra `admins.password_hash` (bcrypt) → `session_regenerate_id(true)` → painel. Cookie `HttpOnly`, `SameSite=Lax`, `use_strict_mode`; **expira após 30 min de inatividade**; **5 falhas ⇒ bloqueio de 60 s**; mensagem de erro genérica (não revela se o e-mail existe). Todas as páginas `admin/*` chamam `require_admin()`; logout só por **POST + CSRF**.

### 5.2 Módulos
| Módulo | Operações | Notas |
|---|---|---|
| **Painel** | Contadores (notícias, eventos, cursos, candidaturas pendentes, mensagens novas), últimas candidaturas | |
| **Notícias** | Listar · criar · editar · remover | Rascunho/publicada; imagem opcional (upload seguro); remoção apaga o ficheiro |
| **Eventos** | Listar · criar · editar · remover | Início/fim (`datetime-local`), fim ≥ início, publicado/oculto |
| **Cursos** | Listar · criar · editar · remover | *Slug* único gerado na criação; ativo/inativo; remoção apaga horários (cascade) |
| **Horários** | Adicionar · editar · remover aulas por curso | Valida ano ≤ duração, dia 1–6, fim > início |
| **Candidaturas** | Listar (filtro por estado) · ver detalhe · **alterar estado** (Pendente → Em análise → Aceite/Rejeitada) · remover | Estado visível por etiqueta |
| **Mensagens** | Ler · marcar como lida · remover | |

### 5.3 Fluxos de utilização
```mermaid
sequenceDiagram
  actor V as Visitante
  actor A as Administrador
  participant P as Portal
  participant BD as MySQL
  V->>P: Preenche candidatura (JS valida)
  P->>P: Valida no servidor + CSRF
  P->>BD: INSERT (prepared statement) estado=pendente
  P-->>V: Mensagem de sucesso (PRG)
  A->>P: Login (bcrypt, sessão regenerada)
  A->>P: Candidaturas → detalhe
  A->>P: Altera estado → "Aceite" (POST + CSRF)
  P->>BD: UPDATE estado
```
```mermaid
flowchart LR
  A[Admin cria/edita notícia] --> B{Validação servidor}
  B -- erros --> C[Resumo de erros role=alert + foco]
  B -- ok --> D{Imagem enviada?}
  D -- sim --> E["finfo MIME + getimagesize<br/>nome aleatório → imagens/uploads"]
  D -- não --> F[Guarda na BD]
  E --> F --> G[Aparece no portal público]
```

## 6. Segurança (mapeamento requisito → implementação)
| Risco | Medida | Onde |
|---|---|---|
| SQL Injection | PDO com *prepared statements* reais (`EMULATE_PREPARES=false`) | todas as consultas |
| XSS | `htmlspecialchars` via `e()` em **toda** a saída; CSP | `helpers.php`, `apache-portal.conf` |
| CSRF | Token por sessão (`hash_equals`) em todos os POST | `csrf_field()/csrf_valid()` |
| Sessão | `HttpOnly`, `SameSite`, `strict_mode`, regeneração no login, expiração | `helpers.php`, `auth.php`, `php.ini` |
| Passwords | `password_hash` / `password_verify` (bcrypt) | `database.sql`, `auth.php` |
| Força bruta | 5 falhas ⇒ 60 s de bloqueio | `auth.php` |
| Upload malicioso | MIME real (`finfo`) + `getimagesize` + whitelist JPEG/PNG/WebP + 2 MB + nome aleatório + PHP desativado e `.php` negado na pasta | `save_uploaded_image()`, `apache-portal.conf` |
| Exposição de código | `includes/` com `Require all denied`; `Options -Indexes` | Apache |
| Segredos | Variáveis de ambiente; `.env` fora do ZIP; aviso no README | compose, `.dockerignore` |

## 7. Checklist e registo de validação

> **Como ler:** ✅ = verificado e registado; ⬜ = **a executar/registar pelo grupo** (não foi possível automatizar neste ambiente). Preencham data, responsável e *print* de ecrã.

### 7.1 W3C
| Verificação | Ferramenta | Resultado | Data / Resp. |
|---|---|---|---|
| HTML5 — 19 páginas renderizadas (públicas + backoffice) | Nu Html Checker (vnu 26.11.28), `scripts/validate_w3c.sh` | ✅ **0 erros, 0 avisos** | 01/12/2026 |
| CSS3 — `base`, `layout`, `components`, `admin` | Verificador CSS do vnu (`--also-check-css`) | ✅ **0 erros** | 01/12/2026 |
| HTML — confirmação no serviço online | <https://validator.w3.org/nu/> (por URL/“text input”) | ⬜ | |
| CSS — confirmação no serviço oficial | <https://jigsaw.w3.org/css-validator/> (upload de cada `.css`) | ⬜ | |

### 7.2 Ligações, acessibilidade e funcionalidade
| Verificação | Resultado |
|---|---|
| Ligações quebradas (`scripts/check_links.py`: 16 páginas, 309 ligações/recursos, incl. âncoras `#id`) | ✅ 0 quebradas |
| Acessibilidade automática axe-core (WCAG 2.0/2.1 A+AA + boas práticas) em 15 páginas públicas e admin | ✅ 0 violações |
| Navegação por teclado: foco visível em todos os controlos (`:focus-visible`), “Saltar para o conteúdo” | ✅ verificado em Chromium |
| Contraste: texto/fundo ≥ 4,5:1 (paleta documentada em `base.css`) | ✅ (axe `color-contrast` sem falhas) |
| Validação cliente: foco no 1.º inválido, `aria-invalid`, resumo `role=alert`, mensagem de sucesso | ✅ Chromium; sem erros na consola/CSP |
| Teste funcional automático `scripts/smoke_test.sh` (acesso restrito, login, CRUD notícias com upload, XSS, CSRF, candidatura → estado → remoção, logout) | ✅ **32/32** (Apache 2.4 + mod_php 8.3 + MariaDB 10.11, mesma configuração Apache/PHP do contentor) |
| Upload de ficheiro PHP disfarçado de PNG | ✅ rejeitado; `.php` em `uploads/` negado |

### 7.3 Navegadores (modernos)
| Navegador | Versão | Páginas públicas | Backoffice | Resp. |
|---|---|---|---|---|
| Chromium | (Playwright) | ✅ | ✅ | automático |
| Google Chrome | ___ | ⬜ | ⬜ | |
| Mozilla Firefox | ___ | ⬜ | ⬜ | |
| Microsoft Edge | ___ | ⬜ | ⬜ | |
| Safari / iOS (se disponível) | ___ | ⬜ | ⬜ | |
| Mobile 375 px (DevTools) | — | ✅ | — | |

### 7.4 Execução em Docker (**obrigatório registar no computador do grupo**)
O daemon Docker não estava disponível no ambiente de desenvolvimento deste relatório; os ficheiros Docker foram revistos e o comportamento Apache/PHP/SQL foi validado numa stack equivalente. **A execução real deve ser confirmada e registada:**

| # | Passo | Comando | Esperado | Resultado |
|---|---|---|---|---|
| 1 | Build + arranque | `docker compose up -d --build` | sem erros | ⬜ |
| 2 | Estado | `docker compose ps` | `db` *healthy*, `web` *running* | ⬜ |
| 3 | Logs BD | `docker compose logs db` | “ready for connections” | ⬜ |
| 4 | Logs web | `docker compose logs web` | Apache iniciado, sem *fatal* | ⬜ |
| 5 | Portal | abrir `http://localhost:8080` | Home com notícias/eventos/cursos do seed | ⬜ |
| 6 | Backoffice | login `admin@imetro.ao` | Painel | ⬜ |
| 7 | Testes | `./scripts/smoke_test.sh` | 32 OK / 0 falhas | ⬜ |
| 8 | Persistência | `docker compose restart` e rever dados/uploads | mantêm-se | ⬜ |
| 9 | Reset | `docker compose down -v && docker compose up -d --build` | seed reposto | ⬜ |
| 10 | Segredo BD | `curl -I localhost:3306` / `docker compose ps` | 3306 **não** publicada | ⬜ |

## 8. Divisão de responsabilidades (grupo de 2–4)
| Área | Ficheiros-chave | Perguntas prováveis na defesa |
|---|---|---|
| **A — Portal público** | `index/cursos/curso/noticias/contactos.php`, `css/`, `header/footer.php` | Porquê `<section aria-labelledby>`? Como garante mobile-first? Diferença Flexbox vs Grid? Contraste e `:focus-visible`? |
| **B — Backoffice** | `admin/*.php`, `auth.php` | Fluxo de login e `session_regenerate_id`? Porque POST+CSRF no logout? Como funciona o CRUD e a remoção em cascata? |
| **C — Segurança e dados** | `db.php`, `helpers.php`, `database.sql` | Prepared statements vs escape? Como valida o upload? O que faz `ON DELETE SET NULL`? |
| **D — Docker, testes e relatório** | `Dockerfile`, `docker-compose.yml`, `scripts/`, `docs/` | O que é `depends_on: service_healthy`? Porque `DB_HOST=db`? Para que serve o volume? Porque o init SQL só corre uma vez? |

Com 2 ou 3 estudantes, fundam-se áreas (A+C / B+D). **Todos** devem conseguir explicar o fluxo completo *pedido → PHP → PDO → resposta* e demonstrar uma alteração ao vivo (ex.: novo campo numa tabela e formulário).

## 9. Guia do ficheiro ZIP para a Pen Drive
Nome do ficheiro (gerado por `./scripts/gerar_zip.sh` após editar `TURMA`, `PERIODO`, `ALUNOS`):
```
LCC3N_<Periodo>_ProgWebI_<Nome-Completo-1>_<Nome-Completo-2>_<Nome-Completo-3>.zip
└── LCC3N_<Periodo>_ProgWebI_.../
    ├── LEIAME_IDENTIFICACAO.txt      ← Turma · Período · Nome completo e n.º de cada estudante
    ├── README.md  Dockerfile  docker-compose.yml  .env.example  .dockerignore  database.sql
    ├── docker/   app/   scripts/
    └── docs/RELATORIO_TECNICO.pdf    ← este relatório exportado para PDF (+ .md)
```
Regras: **(1)** sem `.env` real nem *dumps* com dados pessoais; **(2)** manter o aviso de credenciais de demonstração no README; **(3)** testar o ZIP **numa pasta limpa** (§10); **(4)** identificação obrigatória no ZIP, no PDF e no `LEIAME_IDENTIFICACAO.txt`.

## 10. Roteiro de verificação final (antes de gravar na Pen Drive)
1. `docker compose down -v` (limpar tudo) e apagar imagens antigas: `docker image rm portal-dtec-web`.
2. Gerar o ZIP (`./scripts/gerar_zip.sh`), **extrair noutra pasta** e entrar nela.
3. `docker compose up -d --build` → `docker compose ps` (db *healthy*) → `docker compose logs --tail=50`.
4. Abrir `http://localhost:8080`, percorrer Início → Cursos → Curso → Notícias → Contactos; submeter uma candidatura.
5. Entrar no backoffice, ver a candidatura, alterar estado, criar/editar/remover uma notícia **com imagem**, um evento e um curso com horário.
6. `./scripts/smoke_test.sh` (32 OK) · `python3 scripts/check_links.py` · `./scripts/validate_w3c.sh vnu.jar`.
7. Validar manualmente nos serviços W3C online e registar *prints* (§7.1).
8. Testar em 3 navegadores e em 375 px (§7.3); navegar só com teclado (Tab/Shift+Tab/Enter).
9. Preencher §7.4 com resultados reais; exportar este relatório para PDF.
10. `docker compose down` e conferir que o ZIP não contém `.env`, `node_modules`, `.git` nem ficheiros em `app/imagens/uploads/`.
11. Copiar o ZIP para a Pen Drive e **abri-lo uma última vez** a partir da Pen Drive.
