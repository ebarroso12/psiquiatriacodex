# Situação em 29/11/2026

Moodle 5.3.1 no servidor autorizado, acessível apenas ao proxy reverso. Sem rota pública e sem DNS.
Com o DNS criado: `bash scripts/publicar.sh IPV4_DO_SERVIDOR`, que recusa a publicação se o DNS não conferir.

## Verificado
- Importação: 28 cursos, 100 semanas e 300 sessões. Reexecução criou zero itens.
- `teste_aceitacao.php`: 13 de 13 (ensaio local e servidor).
- `teste-http.sh`: 17 de 17 (ensaio local e servidor, antes da publicação).
- Estrutura do banco conferida. pt_br, America/Sao_Paulo, cadastro público desativado, matrícula manual e por coorte.
- Cron a cada minuto e backup diário agendados. Um backup restaurado em banco isolado.
- Serviços anteriores comparados com a linha de base: rotas do proxy sem alteração.

## Pendente
- DNS do subdomínio, rota no proxy, certificado TLS e verificação externa.
- Navegação em celular real (verificada apenas a marcação `viewport`).
- SMTP (envio de e-mail desligado) e e-mail real do administrador.
- Cópia externa cifrada e recorrente dos backups. Há uma cópia manual fora do servidor.
- Flashcards (H5P) e painel de desempenho além dos relatórios nativos.
- Revisão clínica de todo o conteúdo.

## Conteúdo acadêmico

| Item | Meta | Produzido | Revisado | Importado | Publicado |
| --- | --- | --- | --- | --- | --- |
| Questões comentadas | 3.000 | 50 | 0 | 50 (ocultas) | 0 |
| Casos fictícios | 200 | 5 | 0 | 5 (ocultos) | 0 |
| Resumos de estudo | 100 semanas | 5 | 0 | 5 (ocultos) | 0 |
| Apostilas | 28 cursos | 0 | 0 | modelo vazio | 0 |
| Videoaulas | a definir | 0 | 0 | modelo | 0 |
| Fichas da farmacoteca | a definir | 0 | 0 | glossário vazio | 0 |
| Roteiros de sessão | 300 | 300 | 0 | 300 | 0 |

Os cursos estão ocultos aos alunos até a revisão clínica.
