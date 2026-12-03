"""Gera a videoteca HTML e o instalador Moodle a partir do índice e do catálogo privado."""

import argparse
import base64
import csv
import html
import json
import re
from collections import defaultdict
from pathlib import Path

DESTAQUES = {
    "FDb5CWPnYPE": ("O papel da psicopatologia nos diagnósticos psiquiátricos", "Psiquiatria FMUSP"),
    "R88EuGPthlU": ("Emergências psiquiátricas e risco de suicídio", "TelessaúdeRS"),
}
MANOLE = (
    ("Clínica Psiquiátrica", "Entrevista, psicopatologia, transtornos clínicos e emergências",
     "https://www.manole.com.br/curso-de-clinica-psiquiatrica/p"),
    ("Psiquiatria em 12 tópicos", "Psicofarmacologia, humor, ansiedade, TOC e dependência química",
     "https://www.manole.com.br/curso-de-psiquiatria-em-12-topicos-3-edicao/p"),
    ("Transtornos psicóticos no ciclo da vida", "Psicoses e primeiro episódio",
     "https://www.manole.com.br/curso-transtornos-psicoticos-no-ciclo-da-vida/p"),
    ("Programação de Clínica Psiquiátrica (2019)", "Ementa pública de entrevista e exame do estado mental",
     "https://clinicapsiquiatrica.manoleeducacao.com.br/2019/programacao.html"),
)


def link(url, label):
    return f'<a href="{html.escape(url, quote=True)}" target="_blank" rel="noopener noreferrer">{html.escape(label)}</a>'


def main():
    cli = argparse.ArgumentParser(description=__doc__)
    cli.add_argument("indice", type=Path)
    cli.add_argument("catalogo", type=Path)
    cli.add_argument("destino", type=Path)
    args = cli.parse_args()
    with args.indice.open(encoding="utf-8-sig", newline="") as arquivo:
        aulas = list(csv.DictReader(arquivo))
    catalogo = json.loads(args.catalogo.read_text(encoding="utf-8-sig"))
    if [int(aula["aula"]) for aula in aulas] != list(range(1, 121)):
        raise SystemExit("O índice precisa incluir as 120 aulas em ordem.")

    modulos = defaultdict(list)
    total = 0
    for aula in aulas:
        numero = aula["aula"]
        videos = catalogo.get(numero)
        if not videos:
            raise SystemExit(f"Aula {numero} sem vídeos.")
        ids = set()
        links = []
        for video in videos:
            id_video = video["id"]
            if not re.fullmatch(r"[A-Za-z0-9_-]{11}", id_video) or id_video in ids:
                raise SystemExit(f"ID de vídeo inválido ou repetido na aula {numero}.")
            ids.add(id_video)
            video_link = link("https://www.youtube.com/watch?v=" + id_video, video["titulo"])
            detalhes = html.escape(f'{video["canal"]} · {video["duracao"]}')
            links.append(f"<li>{video_link} <small>{detalhes}</small></li>")
        total += len(links)
        modulos[(int(aula["modulo"]), aula["nome_modulo"])].append(
            f'<details><summary>Aula {int(numero):03d} · {html.escape(aula["titulo"])}</summary>'
            f'<ul>{"".join(links)}</ul></details>'
        )
    if sorted(n for n, _ in modulos) != list(range(1, 15)):
        raise SystemExit("O índice precisa incluir os 14 módulos.")

    destaques = "".join(
        f'<li>{link("https://www.youtube.com/watch?v=" + id_video, titulo)} · {html.escape(canal)}</li>'
        for id_video, (titulo, canal) in DESTAQUES.items()
    )
    manole = "".join(f"<li>{link(url, titulo)} · {html.escape(tema)}</li>" for titulo, tema, url in MANOLE)
    secoes = "".join(
        f'<section><h3>M{num:02d} · {html.escape(nome)}</h3>{"".join(lista)}</section>'
        for (num, nome), lista in sorted(modulos.items())
    )
    conteudo = (
        '<div class="acad-videoteca"><p>Escolha a aula pelo módulo e abra os vídeos no YouTube.</p>'
        '<p>Os links por aula foram selecionados por título, canal e duração. '
        'Use os vídeos como complemento e confira condutas nas referências da aula.</p>'
        f'<h2>Seleção institucional</h2><ul>{destaques}</ul>'
        f'<h2>Vídeos por módulo e aula</h2>{secoes}'
        f'<h2>Manole</h2><p>Programas e ementas nos sites oficiais. '
        f'Para consultar as aulas de um curso adquirido, entre pela plataforma da Manole.</p><ul>{manole}</ul></div>'
    )
    template = Path(__file__).resolve().parent.parent / "moodle" / "publicar_videoteca.php"
    instalador = template.read_text(encoding="utf8").replace(
        "__ACADEMIA_VIDEOTECA_BASE64__", base64.b64encode(conteudo.encode("utf8")).decode("ascii")
    )
    args.destino.mkdir(parents=True, exist_ok=True)
    (args.destino / "publicar-videoteca.php").write_text(instalador, encoding="utf8")
    (args.destino / "videoteca.html").write_text(
        '<!doctype html><html lang="pt-BR"><meta charset="utf-8">'
        '<meta name="viewport" content="width=device-width, initial-scale=1">'
        '<title>Videoteca da Academia</title><main><h1>Videoteca da Academia</h1>'
        + conteudo + "</main></html>", encoding="utf8"
    )
    print(f"{len(modulos)} modulos, {len(aulas)} aulas, {total} links por aula.")


if __name__ == "__main__":
    main()
