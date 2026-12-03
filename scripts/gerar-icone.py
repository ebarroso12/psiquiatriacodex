"""Desenha o ícone da Academia (letra psi sobre fundo petróleo). uso: gerar-icone.py saida.ico [previa.png]"""
import sys

from PIL import Image, ImageDraw

PETROLEO = (11, 47, 61, 255)
BORDA = (15, 92, 116, 255)
AMBAR = (242, 180, 87, 255)
L = 1024

img = Image.new("RGBA", (L, L), (0, 0, 0, 0))
d = ImageDraw.Draw(img)
d.rounded_rectangle((24, 24, L - 24, L - 24), radius=220, fill=PETROLEO, outline=BORDA, width=28)
# A letra é desenhada com formas, sem depender de fonte instalada, e com traço grosso para o tamanho pequeno.
esp = 112
d.arc((224, 40, 800, 704), start=0, end=180, fill=AMBAR, width=esp)
for x in (224, 800 - esp):
    d.rectangle((x, 232, x + esp - 1, 374), fill=AMBAR)
    d.rectangle((x - 34, 216, x + esp + 33, 272), fill=AMBAR)
d.rectangle((512 - esp // 2, 176, 512 + esp // 2, 840), fill=AMBAR)
d.rectangle((512 - 128, 160, 512 + 128, 216), fill=AMBAR)
d.rectangle((512 - 164, 808, 512 + 164, 868), fill=AMBAR)

img.resize((256, 256), Image.LANCZOS).save(
    sys.argv[1], format="ICO", sizes=[(s, s) for s in (16, 24, 32, 48, 64, 128, 256)])
if len(sys.argv) > 2:
    img.resize((256, 256), Image.LANCZOS).save(sys.argv[2])
