# Academia Digital de Psiquiatria

Projeto independente de formação continuada em psiquiatria. A matriz acadêmica prevê 24 disciplinas, quatro semanas complementares, 100 semanas, 300 sessões e 600 horas.

As metas de 3.000 questões e 200 casos clínicos fictícios correspondem à produção editorial. O calendário de 100 semanas organiza fundamentos, aplicação e avaliação em três sessões semanais de duas horas.

## Código e operação

- `Academia_Digital_Psiquiatria_Projeto/academia/` contém a matriz e o plano de sessões.
- `deploy/` contém a configuração Compose do Moodle e do banco. `moodle/` contém o plugin, importadores, tema e testes de aceitação.
- `scripts/` contém automação de instalação, backup, restauração e validação.
- [Situação registrada](docs/situacao.md) e [manutenção e reversão](docs/manutencao.md) descrevem implantação e operação.

## Validação

Em PowerShell 7, execute `pwsh -NoProfile -File ./Validar-Curriculo.ps1`. Em ambiente com Docker Compose, execute `docker compose -f deploy/compose.yaml config --no-env-resolution --no-interpolate --quiet` para conferir a configuração sem iniciar serviços. O workflow de validação executa essas verificações e valida sintaxe de PHP, Python e Bash em PRs.

Os testes de integração requerem uma instância Moodle isolada com dados fictícios. Antes de qualquer intervenção em produção, valide inventário, linha de base, backup e restauração conforme o guia de manutenção.

## Conteúdo e privacidade

O material editorial privado e os livros de referência ficam em armazenamento restrito. Use vinhetas fictícias e registre fontes, versão e revisão de conteúdo. O projeto é de formação continuada para estudo individual.
