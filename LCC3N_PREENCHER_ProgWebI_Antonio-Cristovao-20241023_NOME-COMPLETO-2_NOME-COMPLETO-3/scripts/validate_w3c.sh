#!/usr/bin/env bash
# =============================================================
# Validação automática HTML + CSS com o Nu Html Checker (vnu.jar, o mesmo motor do validator.w3.org/nu).
# Uso:  scripts/validate_w3c.sh <caminho/vnu.jar> [URL_BASE]
# Requer: Java, curl e o stack em execução. vnu.jar: https://github.com/validator/validator/releases
#         (ou:  npm i vnu-jar  → node_modules/vnu-jar/build/dist/vnu.jar)
# Complemento obrigatório: validar também em https://jigsaw.w3.org/css-validator/ (CSS Validation Service).
# =============================================================
VNU="${1:?indique o caminho do vnu.jar}"; BASE="${2:-http://localhost:8080}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"; OUT="$(mktemp -d)"; JAR="$OUT/jar"
EMAIL="${ADMIN_EMAIL:-admin@imetro.ao}"; PASS="${ADMIN_PASS:-Admin@2026}"
slug() { echo "$1" | tr '/?=&' '____'; }

for p in /index.php /cursos.php "/curso.php?slug=ciencia-da-computacao" /noticias.php "/noticias.php?id=1" /contactos.php /admin/login.php; do
  curl -s "$BASE$p" > "$OUT/$(slug "$p").html"
done
T=$(curl -s -c "$JAR" "$BASE/admin/login.php" | grep -o 'name="csrf" value="[^"]*"' | sed 's/.*value="//;s/"//')
curl -s -b "$JAR" -c "$JAR" -o /dev/null -d "csrf=$T&email=$EMAIL&password=$PASS" "$BASE/admin/login.php"
for p in /admin/index.php /admin/noticias.php /admin/noticia_form.php "/admin/noticia_form.php?id=1" /admin/eventos.php /admin/evento_form.php \
         /admin/cursos.php /admin/curso_form.php "/admin/horarios.php?curso=1" /admin/candidaturas.php "/admin/candidaturas.php?id=1" /admin/mensagens.php; do
  curl -s -b "$JAR" "$BASE$p" > "$OUT/$(slug "$p").html"
done
echo "Páginas renderizadas: $(ls "$OUT"/*.html | wc -l)"
java -jar "$VNU" --also-check-css --stdout --format text "$OUT"/*.html "$ROOT"/app/css/*.css 2>&1 | grep -v -i "JAVA_"
echo "(sem mensagens acima de 'Document checking completed.' = 0 erros e 0 avisos)"
rm -rf "$OUT"
