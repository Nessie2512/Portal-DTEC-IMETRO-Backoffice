#!/usr/bin/env bash
# =============================================================
# Teste de fumo end-to-end (curl). Uso:  scripts/smoke_test.sh [URL_BASE]
# Por defeito testa http://localhost:8080 (stack Docker em execução).
# Requer: curl. Cria e remove dados de teste (notícia "ZZ Teste").
# =============================================================
BASE="${1:-http://localhost:8080}"
JAR="$(mktemp)"; TMP="$(mktemp -d)"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@imetro.ao}"; ADMIN_PASS="${ADMIN_PASS:-Admin@2026}"
PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); echo "  [OK]   $1"; }
bad()  { FAIL=$((FAIL+1)); echo "  [FALHA] $1"; }
check() { if [ "$2" = "$3" ]; then ok "$1"; else bad "$1 (esperado $3, obtido $2)"; fi; }
code()  { curl -s -o /dev/null -w '%{http_code}' "$@"; }
token() { curl -s -b "$JAR" -c "$JAR" "$BASE$1" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }

echo "== Páginas públicas =="
for p in /index.php /cursos.php /curso.php?slug=ciencia-da-computacao /noticias.php /noticias.php?id=1 /contactos.php /css/base.css /js/validacao.js /imagens/logo.svg; do
  check "GET $p" "$(code "$BASE$p")" 200
done
check "curso inexistente → 404" "$(code "$BASE/curso.php?slug=nao-existe")" 404
check "notícia em rascunho → 404" "$(code "$BASE/noticias.php?id=5")" 404
check "includes/ bloqueado (Apache)" "$(code "$BASE/includes/config.php")" 403

echo "== Controlo de acesso =="
for p in /admin/index.php /admin/noticias.php /admin/candidaturas.php /admin/cursos.php; do
  check "sem sessão $p → redireciona" "$(code "$BASE$p")" 302
done
T=$(token /admin/login.php)
check "login com password errada não entra" "$(code -b "$JAR" -c "$JAR" -d "csrf=$T&email=$ADMIN_EMAIL&password=errada" "$BASE/admin/login.php")" 200
check "POST sem CSRF é recusado (sem redirecionar)" "$(code -b "$JAR" -c "$JAR" -d "email=$ADMIN_EMAIL&password=$ADMIN_PASS" "$BASE/admin/login.php")" 200
T=$(token /admin/login.php)
check "login correto → 302" "$(code -b "$JAR" -c "$JAR" -d "csrf=$T&email=$ADMIN_EMAIL&password=$ADMIN_PASS" "$BASE/admin/login.php")" 302
check "painel acessível após login" "$(code -b "$JAR" "$BASE/admin/index.php")" 200

echo "== CRUD de notícias (com upload) =="
T=$(token /admin/noticia_form.php)
# PNG válido de 1x1 pixel
printf '\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x01\x00\x00\x00\x01\x08\x06\x00\x00\x00\x1f\x15\xc4\x89\x00\x00\x00\rIDATx\x9cc\xf8\xff\xff?\x00\x05\xfe\x02\xfe\xa7\x9a\xa0\xa0\x00\x00\x00\x00IEND\xaeB`\x82' > "$TMP/ok.png"
echo '<?php echo "pwned"; ?>' > "$TMP/shell.php"
cp "$TMP/shell.php" "$TMP/fake.png"
curl -s -b "$JAR" -c "$JAR" -o /dev/null -F "csrf=$T" -F "titulo=ZZ Teste <script>alert(1)</script>" -F "resumo=Resumo de teste" -F "conteudo=Conteudo de teste" -F "data_publicacao=2026-12-01" -F "publicada=1" -F "imagem=@$TMP/fake.png;type=image/png" "$BASE/admin/noticia_form.php"
check "upload de PHP disfarçado de PNG é rejeitado (notícia não criada)" "$(curl -s "$BASE/noticias.php" | grep -c 'ZZ Teste')" 0
T=$(token /admin/noticia_form.php)
curl -s -b "$JAR" -c "$JAR" -o /dev/null -F "csrf=$T" -F "titulo=ZZ Teste <script>alert(1)</script>" -F "resumo=Resumo de teste" -F "conteudo=Conteudo de teste" -F "data_publicacao=2026-12-01" -F "publicada=1" -F "imagem=@$TMP/ok.png;type=image/png" "$BASE/admin/noticia_form.php"
PUB=$(curl -s "$BASE/noticias.php")
check "notícia criada aparece no portal" "$(echo "$PUB" | grep -c 'ZZ Teste')" 1
check "XSS escapado (sem <script> cru)" "$(echo "$PUB" | grep -c '<script>alert')" 0
IMG=$(echo "$PUB" | grep -o '/imagens/uploads/[a-f0-9]*\.png' | head -1)
check "imagem enviada é servida" "$(code "$BASE$IMG")" 200
ID=$(curl -s -b "$JAR" "$BASE/admin/noticias.php" | grep -B2 'ZZ Teste' | grep -o 'noticia_form.php?id=[0-9]*' | head -1 | grep -o '[0-9]*$')
[ -n "$ID" ] && ok "notícia listada no backoffice (id $ID)" || bad "notícia não listada no backoffice"
T=$(token /admin/noticia_form.php?id=$ID)
curl -s -b "$JAR" -c "$JAR" -o /dev/null -F "csrf=$T" -F "titulo=ZZ Teste editado" -F "resumo=Resumo editado" -F "conteudo=Conteudo editado" -F "data_publicacao=2026-12-01" -F "publicada=1" "$BASE/admin/noticia_form.php?id=$ID"
check "edição reflete-se no portal" "$(curl -s "$BASE/noticias.php?id=$ID" | grep -c 'ZZ Teste editado')" 2
T=$(token /admin/noticias.php)
curl -s -b "$JAR" -c "$JAR" -o /dev/null -d "csrf=$T&acao=remover&id=$ID" "$BASE/admin/noticias.php"
check "remoção: notícia deixa de existir" "$(code "$BASE/noticias.php?id=$ID")" 404

echo "== Candidatura pública → backoffice =="
T=$(token /contactos.php)
curl -s -b "$JAR" -c "$JAR" -o /dev/null --data-urlencode "csrf=$T" -d "form=candidatura&nome=ZZ Candidato Teste&email=zz@example.com&telefone=%2B244923000999&data_nascimento=2004-05-10&curso_id=1&escolaridade=Ensino M%C3%A9dio conclu%C3%ADdo&aceito=1" --data-urlencode "motivacao=Motivacao de teste com mais de vinte caracteres." "$BASE/contactos.php"
CID=$(curl -s -b "$JAR" "$BASE/admin/candidaturas.php" | grep -o 'candidaturas.php?id=[0-9]*' | sort -t= -k2 -nr | head -1 | grep -o '[0-9]*$')
check "candidatura aparece no backoffice" "$(curl -s -b "$JAR" "$BASE/admin/candidaturas.php?id=$CID" | grep -c 'ZZ Candidato Teste')" 2
T=$(token "/admin/candidaturas.php?id=$CID")
curl -s -b "$JAR" -c "$JAR" -o /dev/null -d "csrf=$T&acao=estado&id=$CID&estado=aceite" "$BASE/admin/candidaturas.php"
check "estado alterado para Aceite" "$(curl -s -b "$JAR" "$BASE/admin/candidaturas.php?id=$CID" | grep -c 'Estado: Aceite')" 1
T=$(token "/admin/candidaturas.php?id=$CID")
curl -s -b "$JAR" -c "$JAR" -o /dev/null -d "csrf=$T&acao=remover&id=$CID" "$BASE/admin/candidaturas.php"
check "candidatura de teste removida" "$(curl -s -b "$JAR" "$BASE/admin/candidaturas.php" | grep -c 'ZZ Candidato Teste')" 0
check "validação servidor rejeita e-mail inválido" "$(T=$(token /contactos.php); curl -s -b "$JAR" -c "$JAR" --data-urlencode "csrf=$T" -d "form=candidatura&nome=Abc&email=invalido&telefone=1&data_nascimento=2004-05-10&curso_id=1&escolaridade=Outra" "$BASE/contactos.php" | grep -c 'e-mail válido')" 1

echo "== Logout =="
T=$(token /admin/index.php)
curl -s -b "$JAR" -c "$JAR" -o /dev/null -d "csrf=$T" "$BASE/admin/logout.php"
check "após logout o painel exige login" "$(code -b "$JAR" "$BASE/admin/index.php")" 302

rm -rf "$JAR" "$TMP"
echo; echo "Resultado: $PASS OK, $FAIL falhas"; [ "$FAIL" -eq 0 ]
