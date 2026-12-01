#!/usr/bin/env bash
# =============================================================
# Gera o ZIP de entrega (Pen Drive). Edite as 3 variáveis abaixo.
# NÃO inclui: .env real, uploads de teste, .git, node_modules.
# Uso (a partir da raiz do projeto):  ./scripts/gerar_zip.sh
# =============================================================
TURMA="LCC3N"
PERIODO="PREENCHER"                       # ex.: Noturno / Pos-Laboral
ALUNOS=("Antonio-Cristovao-20241023" "NOME-COMPLETO-2" "NOME-COMPLETO-3")   # nomes completos (sem espaços: use hífen)

set -e
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"
NOME="${TURMA}_${PERIODO}_ProgWebI_$(IFS=_; echo "${ALUNOS[*]}")"
DEST="$(mktemp -d)/${NOME}"
mkdir -p "$DEST"
rsync -a --exclude='.env' --exclude='.git' --exclude='*.zip' --exclude='app/imagens/uploads/*' \
      --include='app/imagens/uploads/.gitkeep' "$RAIZ"/ "$DEST"/ 2>/dev/null || cp -r "$RAIZ"/. "$DEST"/
mkdir -p "$DEST/app/imagens/uploads"; touch "$DEST/app/imagens/uploads/.gitkeep"
rm -f "$DEST/.env"
# Ficheiro de identificação obrigatório (Turma, Período, Nome completo dos estudantes)
{
  echo "Instituto Superior Politécnico Metropolitano de Angola (IMETRO) — DTEC"
  echo "Disciplina: Programação Web I (2026/2027) — Projeto final"
  echo "Turma: ${TURMA}"
  echo "Período: ${PERIODO}"
  echo "Estudantes:"
  for a in "${ALUNOS[@]}"; do echo "  - ${a//-/ }"; done
} > "$DEST/LEIAME_IDENTIFICACAO.txt"
# Garante que nenhum .env real seguiu por engano
if find "$DEST" -name '.env' -o -name '*.sql.gz' -o -name '*.dump' | grep -q .; then
  echo "AVISO: ficheiro com possíveis segredos/dados no pacote — verifique antes de entregar."; fi
( cd "$(dirname "$DEST")" && zip -qr "$RAIZ/../${NOME}.zip" "$NOME" )
echo "ZIP criado: $(cd "$RAIZ/.." && pwd)/${NOME}.zip"
