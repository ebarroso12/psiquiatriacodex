"""Coloca nas aulas os vídeos escolhidos por buscar-videos.py. Reexecutável.

uso: python scripts/inserir-videos.py caminho/das/aulas videos.json
"""
import html
import json
import re
import sys
from pathlib import Path

AULAS = Path(sys.argv[1])
videos = json.loads(Path(sys.argv[2]).read_text(encoding="utf-8"))
SECAO = re.compile(r"<h3>Vídeos[^<]*</h3>.*?(?=<h3>|<p><small><strong>Revisão|\Z)", re.S)
alteradas = 0
for arquivo in sorted(AULAS.glob("M*/aula-*.html")):
    texto = arquivo.read_text(encoding="utf-8")
    lista = videos.get(str(int(arquivo.stem.split("-")[1])), [])
    atual = SECAO.search(texto)
    if not lista or not atual:
        print("sem alteração:", arquivo.name)
        continue
    buscas = re.findall(r"<a href=\"(https://www\.youtube\.com/results[^\"]+)\">(.*?)</a>", atual.group(0))
    itens = "".join(
        f"<li><a href=\"https://www.youtube.com/watch?v={v['id']}\" target=\"_blank\" rel=\"noopener\">"
        f"{html.escape(v['titulo'])}</a> · {html.escape(v['canal'])} · {v['duracao']}</li>" for v in lista)
    mais = " · ".join(f"<a href=\"{u}\">{t}</a>" for u, t in buscas)
    nova = (f"<h3>Vídeos</h3><ul>{itens}</ul><p><small>Escolhidos automaticamente por título, canal e "
            "duração; o conteúdo não foi assistido nem revisado. Confira o que ouvir com a aula.</small></p>"
            + (f"<p><small>Buscar mais: {mais}</small></p>" if mais else "") + "\n")
    novo = texto[:atual.start()] + nova + texto[atual.end():]
    if novo != texto:
        arquivo.write_text(novo, encoding="utf-8", newline="")
        alteradas += 1
print("aulas com vídeos atualizados:", alteradas)
