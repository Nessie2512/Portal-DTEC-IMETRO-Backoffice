# Portal DTEC / IMETRO + Backoffice (PHP 8.3 · Apache · MySQL 8 · Docker)

Projeto final de **Programação Web I (2026/2027)** — Licenciatura em Ciência da Computação, DTEC / IMETRO.

> **Identificação (preencher antes de entregar):** Turma: `LCC3N` · Período: `________` · Estudantes: `António Cristóvão (n.º 20241023)`, `________`, `________`

## 1. Requisitos
Apenas **Docker Desktop** (Windows/macOS) ou **Docker Engine + Compose v2** (Linux). Não é necessário instalar PHP, Apache ou MySQL.

## 2. Executar (3 comandos)
```bash
cd portal-dtec
cp .env.example .env          # opcional em desenvolvimento; edite as palavras-passe para outro ambiente
docker compose up -d --build  # constrói a imagem e arranca web + db
```
1. **Verificar estado:** `docker compose ps` → `db` deve estar `healthy` e `web` `running`.
2. **Ver logs:** `docker compose logs -f db` (aguarde "ready for connections") e `docker compose logs -f web`.
3. **Aceder:**
   - Portal público: <http://localhost:8080>
   - Backoffice: <http://localhost:8080/admin/login.php>
4. **Parar** (mantém dados): `docker compose down`
5. **Parar e apagar TODOS os dados** (BD + uploads) para repetir o seed: `docker compose down -v`

> A 1.ª arranque demora ~30–60 s (download das imagens + inicialização do MySQL). O `web` só arranca depois de o `db` estar *healthy* (`depends_on: condition: service_healthy`) e a aplicação ainda repete a ligação até 10 vezes — por isso não há erros de resolução de host nem *race conditions*.
> Se a porta 8080 estiver ocupada: `WEB_PORT=8081 docker compose up -d --build`.

## 3. ⚠️ Credenciais de demonstração (aviso de segurança)
| Item | Valor de desenvolvimento |
|---|---|
| Administrador | `admin@imetro.ao` / `Admin@2026` |
| MySQL (utilizador da app) | `portal` / `portal_dev_pass` |
| MySQL root | `root_dev_pass` |

Estes valores existem **só para demonstração académica** e estão visíveis no `docker-compose.yml` (valores por defeito) e no `database.sql` (hash bcrypt do administrador). **Nunca** os use em produção: crie um `.env` (não incluído no ZIP) com palavras-passe próprias e gere novo hash com `php -r 'echo password_hash("NovaPass", PASSWORD_DEFAULT);'`. O ficheiro `.env` real está no `.dockerignore` e **não deve** ser incluído no ZIP.

## 4. Estrutura
```
portal-dtec/
├── Dockerfile                 # PHP 8.3 + Apache + pdo_mysql
├── docker-compose.yml         # serviços web + db, rede interna, volumes, healthcheck
├── .env.example  .dockerignore
├── database.sql               # esquema + seed (montado em /docker-entrypoint-initdb.d/)
├── docker/                    # php.ini (sessões seguras, uploads) e apache-portal.conf (cabeçalhos, pastas protegidas)
├── app/                       # raiz web (/var/www/html)
│   ├── index.php cursos.php curso.php noticias.php contactos.php     # portal público
│   ├── admin/                 # backoffice (login, painel, CRUD, candidaturas, mensagens)
│   ├── includes/              # config, db (PDO), helpers (XSS, CSRF, upload), auth, layouts — NÃO servido pelo Apache
│   ├── css/  (base, layout, components, admin)   js/ (jquery, validacao.js, admin.js)
│   └── imagens/ (logo, hero, uploads/ ← volume Docker)
├── scripts/                   # smoke_test.sh · validate_w3c.sh · check_links.py · gerar_zip.sh
└── docs/RELATORIO_TECNICO.md  # relatório (exportar para PDF)
```

## 5. Testes automáticos (com o stack a correr)
```bash
./scripts/smoke_test.sh                 # 32 verificações end-to-end (acesso, CRUD, upload, XSS, CSRF…)
python3 scripts/check_links.py          # ligações quebradas
./scripts/validate_w3c.sh vnu.jar       # Nu Html Checker (HTML+CSS) — requer Java e vnu.jar
```
Validação oficial adicional (manual): <https://validator.w3.org/nu/> e <https://jigsaw.w3.org/css-validator/>.

## 6. Resolução de problemas
| Sintoma | Causa / solução |
|---|---|
| `web` reinicia / "Serviço indisponível" | BD ainda a iniciar → aguarde; `docker compose logs db` |
| Alterei `database.sql` e nada mudou | O init só corre com volume novo: `docker compose down -v && docker compose up -d --build` |
| Upload falha | Imagem > 2 MB ou formato fora de JPEG/PNG/WebP |
| Porta 8080 ocupada | `WEB_PORT=8081 docker compose up -d` |
