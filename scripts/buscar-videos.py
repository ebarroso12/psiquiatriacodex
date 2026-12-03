"""Para cada aula, escolhe vídeos reais no YouTube a partir das buscas já indicadas no texto.

uso: python scripts/buscar-videos.py caminho/das/aulas videos.json

A escolha usa título, canal e duração. Ninguém assistiu aos vídeos. Cada endereço é conferido
pelo serviço oEmbed do YouTube. Reexecutável: aulas já presentes no arquivo são mantidas.
"""
import html
import json
import re
import sys
import time
import unicodedata
import urllib.parse
import urllib.request
from pathlib import Path

AULAS = Path(sys.argv[1])
SAIDA = Path(sys.argv[2])
AGENTE = {"User-Agent": "Mozilla/5.0 (estudo-pessoal)", "Accept-Language": "pt-BR,pt;q=0.9",
          "Cookie": "CONSENT=YES+1"}
CONFIAVEIS = ("abp", "psiquiatria", "usp", "unifesp", "ufrj", "ufmg", "ufrgs", "unicamp", "faculdade",
              "universidade", "ipq", "hospital", "residencia", "medicina", "medico", "sanar", "estrategia",
              "medway", "medcel", "ministerio da saude", "fiocruz", "cremesp", "conselho", "dr.", "dra.",
              "prof", "neuro", "unasus", "telessaude", "einstein", "sirio")
VAZIAS = set("de da do das dos e em no na para com por um uma os as o a ou aula sobre".split())


def simples(texto):
    return unicodedata.normalize("NFKD", texto).encode("ascii", "ignore").decode().lower()


def abrir(url):
    with urllib.request.urlopen(urllib.request.Request(url, headers=AGENTE), timeout=30) as r:
        return r.read().decode("utf-8", "replace")


def percorrer(no):
    if isinstance(no, dict):
        if "videoRenderer" in no:
            yield no["videoRenderer"]
        for valor in no.values():
            yield from percorrer(valor)
    elif isinstance(no, list):
        for valor in no:
            yield from percorrer(valor)


def minutos(texto):
    partes = [int(x) for x in texto.split(":")]
    total = 0
    for p in partes:
        total = total * 60 + p
    return total / 60


def buscar(consulta):
    pagina = abrir("https://www.youtube.com/results?hl=pt&gl=BR&search_query=" + urllib.parse.quote(consulta))
    achado = re.search(r"var ytInitialData = (\{.*?\});</script>", pagina, re.S)
    if not achado:
        raise RuntimeError("página de busca sem dados")
    termos = {t for t in re.findall(r"[a-z0-9]{3,}", simples(consulta)) if t not in VAZIAS}
    for posicao, v in enumerate(percorrer(json.loads(achado.group(1)))):
        duracao = v.get("lengthText", {}).get("simpleText")
        if not duracao or "videoId" not in v:
            continue
        titulo = "".join(r["text"] for r in v.get("title", {}).get("runs", []))
        canal = "".join(r["text"] for r in v.get("ownerText", {}).get("runs", []))
        comum = sum(t[:6] in simples(titulo) for t in termos)
        tempo = minutos(duracao)
        if not 6 <= tempo <= 180 or comum < min(2, len(termos)):
            continue
        nota = comum * 3 + sum(c in simples(canal) for c in CONFIAVEIS) * 2 + (tempo >= 15) - posicao * 0.2
        yield {"id": v["videoId"], "titulo": titulo, "canal": canal, "duracao": duracao, "nota": round(nota, 2)}


def existe(video):
    url = "https://www.youtube.com/watch?v=" + video["id"]
    try:
        abrir("https://www.youtube.com/oembed?format=json&url=" + urllib.parse.quote(url, safe=""))
        return True
    except OSError:
        return False


resultado = json.loads(SAIDA.read_text(encoding="utf-8")) if SAIDA.exists() else {}
usados = {v["id"] for lista in resultado.values() for v in lista}
for arquivo in sorted(AULAS.glob("M*/aula-*.html")):
    numero = str(int(arquivo.stem.split("-")[1]))
    if resultado.get(numero):
        continue
    texto = arquivo.read_text(encoding="utf-8")
    consultas = [urllib.parse.unquote_plus(html.unescape(q))
                 for q in re.findall(r"youtube\.com/results\?search_query=([^\"'&]+)", texto)]
    candidatos = {}
    for consulta in consultas:
        # Segunda tentativa com a consulta mais curta quando a completa não traz nada relevante.
        for tentativa in (consulta, " ".join(consulta.split()[:3])):
            try:
                achados = list(buscar(tentativa))
            except (OSError, RuntimeError, ValueError) as erro:
                print("aula", numero, "erro:", erro, flush=True)
                achados = []
            time.sleep(0.6)
            for v in achados:
                if v["id"] not in usados and v["nota"] > candidatos.get(v["id"], {"nota": -99})["nota"]:
                    candidatos[v["id"]] = v
            if achados:
                break
    escolhidos, canais = [], set()
    for v in sorted(candidatos.values(), key=lambda x: -x["nota"]):
        if v["canal"] in canais or not existe(v):
            continue
        escolhidos.append(v)
        canais.add(v["canal"])
        usados.add(v["id"])
        if len(escolhidos) == 4:
            break
    resultado[numero] = escolhidos
    SAIDA.write_text(json.dumps(resultado, ensure_ascii=False, indent=1), encoding="utf-8")
    print(f"aula {numero}: {len(escolhidos)} vídeos", flush=True)
print("aulas", len(resultado), "videos", sum(map(len, resultado.values())),
      "sem video", [n for n, v in resultado.items() if not v])
