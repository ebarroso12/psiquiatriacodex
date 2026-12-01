"""Aplica correções propostas pela conferência nas fontes.

uso: python scripts/aplicar-correcoes.py aulas banco completas arquivo.json [--aplicar]

Cada correção traz o trecho antigo exato, o novo, o motivo e a fonte. Sem --aplicar, só confere.
Trechos do aprofundamento são corrigidos também no arquivo de origem em "completas".
"""
import json
import re
import sys
from pathlib import Path

aulas, banco, completas, entrada = map(Path, sys.argv[1:5])
gravar = "--aplicar" in sys.argv
dados = json.loads(entrada.read_text(encoding="utf-8"))
feitas, recusadas, notas = 0, [], {}
for c in dados.get("correcoes", []):
    rel, antigo, novo = c["arquivo"], c["antigo"], c["novo"]
    alvo = banco / rel.split("/", 1)[1] if rel.startswith("banco/") else aulas / rel
    if not alvo.is_file() or not c.get("fonte") or antigo == novo:
        recusadas.append((rel, "arquivo ou fonte ausente", antigo[:60]))
        continue
    texto = alvo.read_text(encoding="utf-8")
    if texto.count(antigo) != 1:
        recusadas.append((rel, f"trecho ocorre {texto.count(antigo)} vezes", antigo[:60]))
        continue
    if gravar:
        alvo.write_text(texto.replace(antigo, novo), encoding="utf-8", newline="")
        origem = completas / alvo.name
        if alvo.suffix == ".html" and origem.is_file():
            extra = origem.read_text(encoding="utf-8")
            if extra.count(antigo) == 1:
                origem.write_text(extra.replace(antigo, novo), encoding="utf-8", newline="")
        if alvo.suffix == ".html":
            notas.setdefault(alvo, []).append(c["motivo"].strip().rstrip("."))
    feitas += 1
for alvo, motivos in notas.items():
    texto = alvo.read_text(encoding="utf-8").rstrip()
    resumo = "; ".join(motivos).replace("<", "&lt;")
    texto += f"\n<p><small><strong>Conferido nas fontes em 29/11 a 01/12/2026 (IA):</strong> {resumo}.</small></p>\n"
    alvo.write_text(texto, encoding="utf-8", newline="")
if gravar:
    pendentes = {}
    for n in dados.get("nao_confirmado", []):
        if n.get("arquivo", "").endswith(".html") and (aulas / n["arquivo"]).is_file():
            pendentes.setdefault(aulas / n["arquivo"], []).append(n.get("trecho", "").strip().rstrip("."))
    # Aulas cujos itens foram todos confirmados perdem a nota.
    for n in dados.get("confirmado", []):
        alvo = aulas / n.get("arquivo", "")
        if alvo.suffix == ".html" and alvo.is_file() and alvo not in pendentes:
            pendentes[alvo] = []
    for alvo, itens in pendentes.items():
        texto = re.sub(r"\n<p><small><strong>A confirmar:.*?</p>\n?", "\n", alvo.read_text(encoding="utf-8")).rstrip()
        lista = "; ".join(itens).replace("<", "&lt;")
        if itens:
            texto += f"\n<p><small><strong>A confirmar:</strong> não foi possível conferir em fonte: {lista}.</small></p>\n"
        else:
            texto += "\n"
        alvo.write_text(texto, encoding="utf-8", newline="")
graus = [c.get("gravidade") for c in dados.get("correcoes", [])]
print(f"{entrada.stem}: {'aplicadas' if gravar else 'aplicáveis'}={feitas} recusadas={len(recusadas)} "
      f"alta={graus.count('alta')} media={graus.count('media')} baixa={graus.count('baixa')} "
      f"nao_confirmado={len(dados.get('nao_confirmado', []))}")
for r in recusadas:
    print("  RECUSADA", *r)
