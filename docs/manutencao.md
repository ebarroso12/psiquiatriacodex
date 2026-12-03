# Manutenção e reversão

Todos os comandos rodam no servidor, na raiz do projeto.

## Instalar ou atualizar
1. Copiar `deploy/.env.example` para `deploy/.env` (modo 600) e preencher.
2. `bash scripts/instalar.sh`. A senha inicial do administrador fica em `/root/academia/admin-credenciais.txt`.
3. Antes de atualizar a versão do Moodle: backup, restauração testada e ensaio em ambiente restrito.

## Publicar
`bash scripts/publicar.sh IPV4_DO_SERVIDOR` confere o DNS, cria a rota, exige certificado válido e redirecionamento, e remove a rota se falhar. Depois, rodar `scripts/teste-http.sh` contra o endereço público.

## Agendamento
Arquivo em `/etc/cron.d/` com caminho absoluto: `scripts/cron.sh` a cada minuto e `scripts/backup.sh` diariamente, em horário sem conflito com outras rotinas.

## Backup e restauração
- `bash scripts/backup.sh` liga o modo de manutenção, salva banco, `moodledata` e `.env`, gera `SHA256SUMS` e mantém as 7 cópias mais recentes.
- `bash scripts/testar-restauracao.sh <pasta>` restaura em banco isolado, sem rede, e confere contagens.
- As cópias no próprio servidor não protegem contra perda do servidor. Manter cópia cifrada externa.
- Restauração real: parar o serviço `moodle`, importar `banco.sql.gz` em banco vazio, extrair `moodledata.tar.gz` no volume vazio, repor `.env` e subir o projeto.

## Reversão
1. Remover apenas o arquivo de rota da Academia no proxy e o registro DNS do subdomínio.
2. Remover o arquivo de agendamento da Academia.
3. `docker compose -f deploy/compose.yaml stop`. Não usar `down -v`.

## Material de estudo
- `php /opt/academia/cli/liberar_estudo.php usuario D01,D02` (senha pelo stdin) libera o material e matricula. Não usar com terceiros antes da revisão clínica.
- `python scripts/gerar-apostila.py saida.html` junta o material em um único arquivo.

- `python scripts/gerar-material.py conteudo/importado-120-aulas PASTA` gera apostilas em PDF, caderno de questões, gabarito, revisão rápida, guia de estudo e flashcards (requer playwright com Chromium). A correspondência aula e capítulo fica em `conteudo/leitura-tratado.csv`.
- Copiar a saída para `conteudo/material/` no servidor e rodar `php /opt/academia/cli/publicar_material.php`.

- `python scripts/buscar-videos.py AULAS videos.json` e `python scripts/inserir-videos.py AULAS videos.json` escolhem e inserem vídeos.
- `python scripts/juntar-completas.py AULAS PASTA` insere o aprofundamento de cada aula (arquivos no repositório privado).

- Banco de questões: `scripts/banco-questoes.py` (validar, cegar, comparar), arquivos em `conteudo/banco/` no servidor e `php /opt/academia/cli/importar_banco.php`.

## Identidade visual
`php /opt/academia/cli/aplicar_tema.php` aplica `moodle/tema.scss` e reverte se não compilar. Com o argumento `remover`, volta ao tema padrão.
