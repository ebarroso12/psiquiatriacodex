import os
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path


FERRAMENTA = Path(__file__).with_name("banco-questoes.py")
QUESTAO = "::{codigo}::{pergunta} {{\n=Correta\n~B\n~C\n~D\n~E\n}}\n"


class ValidarBancoTest(unittest.TestCase):
    def setUp(self):
        diretorio = tempfile.TemporaryDirectory()
        self.addCleanup(diretorio.cleanup)
        self.pasta = Path(diretorio.name)

    def validar(self):
        return subprocess.run(
            [sys.executable, str(FERRAMENTA), "validar", str(self.pasta)],
            capture_output=True,
            text=True,
            encoding="utf-8",
            env={**os.environ, "PYTHONIOENCODING": "utf-8"},
        )

    def gravar(self, arquivo, codigo, pergunta):
        (self.pasta / arquivo).write_text(
            QUESTAO.format(codigo=codigo, pergunta=pergunta), encoding="utf-8"
        )

    def test_rejeita_pasta_sem_arquivos_do_banco(self):
        resultado = self.validar()
        self.assertEqual(resultado.returncode, 1, resultado.stdout)
        self.assertIn("Nenhum arquivo", resultado.stdout)

    def test_rejeita_arquivo_sem_questoes(self):
        (self.pasta / "N03.gift").write_text("// Sem questoes\n", encoding="utf-8")
        resultado = self.validar()
        self.assertEqual(resultado.returncode, 1, resultado.stdout)
        self.assertIn("N03.gift", resultado.stdout)

    def test_rejeita_codigo_incompativel_com_importador(self):
        self.gravar("N03.gift", "INVALID", "Questao com codigo invalido")
        resultado = self.validar()
        self.assertEqual(resultado.returncode, 1, resultado.stdout)
        self.assertIn("INVALID", resultado.stdout)

    def test_aceita_questoes_validas_dos_dois_lotes(self):
        self.gravar("M03.gift", "B003-01", "Questao do primeiro lote")
        self.gravar("N03.gift", "B003-02", "Questao do segundo lote")
        resultado = self.validar()
        self.assertEqual(resultado.returncode, 0, resultado.stdout)
        self.assertIn("total=2 falhas=0", resultado.stdout)

    def test_rejeita_codigo_repetido_entre_lotes(self):
        self.gravar("M03.gift", "B003-01", "Questao do primeiro lote")
        self.gravar("N03.gift", "B003-01", "Questao do segundo lote")
        resultado = self.validar()
        self.assertEqual(resultado.returncode, 1, resultado.stdout)
        self.assertIn("código repetido: B003-01", resultado.stdout)

    def comparar(self, texto):
        self.gravar("N03.gift", "B003-01", "Questao")
        respostas = self.pasta / "respostas.txt"
        respostas.write_text(texto, encoding="utf-8")
        return subprocess.run(
            [sys.executable, str(FERRAMENTA), "comparar", str(self.pasta), "N03", str(respostas)],
            capture_output=True,
            text=True,
            encoding="utf-8",
            env={**os.environ, "PYTHONIOENCODING": "utf-8"},
        )

    def test_conta_marcacao_explicita_de_duvida(self):
        resultado = self.comparar("B003-01 ?\n")
        self.assertEqual(resultado.returncode, 0, resultado.stderr)
        self.assertIn("revisor=?", resultado.stdout)
        self.assertIn("cobertura=1/1", resultado.stdout)

    def test_rejeita_resposta_duplicada(self):
        resultado = self.comparar("B003-01 A\nB003-01 B\n")
        self.assertEqual(resultado.returncode, 1)
        self.assertIn("Resposta duplicada", resultado.stderr)

    def test_rejeita_resposta_de_outro_modulo(self):
        resultado = self.comparar("B004-01 A\n")
        self.assertEqual(resultado.returncode, 1)
        self.assertIn("IDs fora do módulo", resultado.stderr)


if __name__ == "__main__":
    unittest.main()
