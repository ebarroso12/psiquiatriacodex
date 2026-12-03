"""Junta resumos, questões e casos em um único HTML para leitura e revisão.

uso: python scripts/gerar-apostila.py caminho/de/saida.html
"""
import html
import re
import sys
from pathlib import Path

raiz = Path(__file__).resolve().parent.parent / "conteudo"


def questoes(arquivo):
    texto = arquivo.read_text(encoding="utf-8")
    blocos = re.findall(r"^::(\S+?)::\s*(.*?)\{\n(.*?)^\}", texto, re.M | re.S)
    saida = []
    for numero, (codigo, enunciado, corpo) in enumerate(blocos, 1):
        corpo, _, geral = corpo.partition("####")
        opcoes = []
        for linha in corpo.strip().splitlines():
            marca, resto = linha[0], linha[1:]
            opcao, _, comentario = resto.partition("#")
            opcoes.append((marca == "=", opcao, comentario))
        # A ordem rotaciona para a resposta certa não ficar sempre na primeira posição.
        giro = (numero * 3) % len(opcoes)
        opcoes = opcoes[giro:] + opcoes[:giro]
        letras = "ABCDE"
        itens = "".join(f"<li>{html.escape(o)}</li>" for _, o, _ in opcoes)
        comentarios = "".join(
            f"<li><b>{letras[i]}{' (correta)' if certa else ''}.</b> {html.escape(c)}</li>"
            for i, (certa, _, c) in enumerate(opcoes))
        saida.append(
            f"<p><b>{numero}.</b> {html.escape(enunciado.strip())} <small>{codigo}</small></p>"
            f"<ol type='A'>{itens}</ol><details><summary>Ver resposta comentada</summary>"
            f"<ul>{comentarios}</ul><p><small>{html.escape(geral.strip())}</small></p></details>")
    return len(blocos), "".join(saida)


semanas = sorted({(a.parent.name, a.stem.split("-")[1]) for a in raiz.glob("D*/*-[0-9][0-9].*")})
indice, partes, total = [], [], 0
for disciplina, semana in semanas:
    pasta = raiz / disciplina
    ancora = f"{disciplina}-{semana}"
    indice.append(f"<li><a href='#{ancora}'>{disciplina} · semana {int(semana)}</a></li>")
    parte = [f"<section id='{ancora}'><h2>{disciplina} · semana {int(semana)}</h2>"]
    resumo = pasta / f"resumo-{semana}.html"
    if resumo.exists():
        parte.append(resumo.read_text(encoding="utf-8"))
    quiz = pasta / f"semana-{semana}.gift"
    if quiz.exists():
        n, texto = questoes(quiz)
        total += n
        parte.append("<h3>Questões</h3>" + texto)
    caso = pasta / f"caso-{semana}.html"
    if caso.exists():
        parte.append("<h3>Caso clínico</h3>" + caso.read_text(encoding="utf-8"))
    partes.append("".join(parte) + "</section><p><a href='#topo'>Voltar ao índice</a></p>")

documento = f"""<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1"><title>Academia · material de estudo</title>
<style>body{{font-family:system-ui,sans-serif;max-width:46rem;margin:2rem auto;padding:0 1rem;line-height:1.6}}
h2{{border-top:3px solid #1f5f8b;padding-top:1rem}}details{{background:#f1f5f9;color:#111;padding:.5rem 1rem;border-radius:.4rem}}
table{{border-collapse:collapse}}td,th{{border:1px solid #999;padding:.3rem .6rem;text-align:left}}</style></head>
<body><h1 id="topo">Material de estudo</h1>
<p><strong>Rascunho gerado com IA, sem revisão clínica. Conferir nas fontes antes de aplicar com pacientes.</strong></p>
<p>{len(semanas)} semanas, {total} questões.</p><ul>{''.join(indice)}</ul>{''.join(partes)}</body></html>"""
Path(sys.argv[1]).write_text(documento, encoding="utf-8")
print(f"semanas={len(semanas)} questoes={total}")
