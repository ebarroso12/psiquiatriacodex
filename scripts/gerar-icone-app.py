"""Desenha os ícones do app (letra psi sobre fundo petróleo). uso: gerar-icone-app.py pasta_de_saida
Gera icone-192.png, icone-512.png (cantos arredondados) e icone-mascara-512.png (fundo total, para ícone adaptável do Android)."""
import os
import sys

from PIL import Image, ImageDraw

PETROLEO = (11, 47, 61, 255)
BORDA = (15, 92, 116, 255)
AMBAR = (242, 180, 87, 255)
L = 1024


def letra(d):
    esp = 112
    d.arc((224, 40, 800, 704), start=0, end=180, fill=AMBAR, width=esp)
    for x in (224, 800 - esp):
        d.rectangle((x, 232, x + esp - 1, 374), fill=AMBAR)
        d.rectangle((x - 34, 216, x + esp + 33, 272), fill=AMBAR)
    d.rectangle((512 - esp // 2, 176, 512 + esp // 2, 840), fill=AMBAR)
    d.rectangle((512 - 128, 160, 512 + 128, 216), fill=AMBAR)
    d.rectangle((512 - 164, 808, 512 + 164, 868), fill=AMBAR)


def normal():
    img = Image.new("RGBA", (L, L), (0, 0, 0, 0))
    d = ImageDraw.Draw(img)
    d.rounded_rectangle((24, 24, L - 24, L - 24), radius=220, fill=PETROLEO, outline=BORDA, width=28)
    letra(d)
    return img


def mascara():
    img = Image.new("RGBA", (L, L), PETROLEO)
    glifo = Image.new("RGBA", (L, L), (0, 0, 0, 0))
    letra(ImageDraw.Draw(glifo))
    glifo = glifo.resize((int(L * 0.62), int(L * 0.62)), Image.LANCZOS)
    img.alpha_composite(glifo, ((L - glifo.width) // 2, (L - glifo.height) // 2))
    return img


saida = sys.argv[1]
os.makedirs(saida, exist_ok=True)
n = normal()
n.resize((512, 512), Image.LANCZOS).save(os.path.join(saida, "icone-512.png"))
n.resize((192, 192), Image.LANCZOS).save(os.path.join(saida, "icone-192.png"))
mascara().resize((512, 512), Image.LANCZOS).save(os.path.join(saida, "icone-mascara-512.png"))
