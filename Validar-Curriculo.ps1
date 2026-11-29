param([string]$Fonte = (Join-Path $PSScriptRoot 'Academia_Digital_Psiquiatria_Projeto/academia'))
$ErrorActionPreference = 'Stop'
$semanas = @(Import-Csv (Join-Path $Fonte 'Matriz_100_semanas.csv') -Delimiter ';' -Encoding UTF8)
$sessoes = @(Import-Csv (Join-Path $Fonte 'Plano_300_sessoes.csv') -Delimiter ';' -Encoding UTF8)
if (($semanas.Semana -join ',') -ne ((1..100) -join ',') -or
    ($sessoes.'Sessão' -join ',') -ne ((1..300) -join ',')) { throw 'Sequência curricular inválida.' }
$grupos = $semanas | Group-Object 'Código'
$codigos = @(1..24 | ForEach-Object { 'D{0:D2}' -f $_ }) + @(1..4 | ForEach-Object { 'C{0:D2}' -f $_ })
if (Compare-Object $codigos $grupos.Name) { throw 'Códigos curriculares divergentes.' }
foreach ($grupo in $grupos) {
    $esperado = if ($grupo.Name -like 'D*') { 4 } else { 1 }
    if ($grupo.Count -ne $esperado -or @($grupo.Group.Disciplina | Select-Object -Unique).Count -ne 1) {
        throw "Disciplina divergente em $($grupo.Name)."
    }
}
foreach ($semana in $semanas) {
    $itens = @($sessoes | Where-Object Semana -eq $semana.Semana)
    if (($itens.Modalidade -join ',') -ne 'Fundamentos,Aplicação,Avaliação' -or $semana.Horas -ne '6') {
        throw "Distribuição inválida na semana $($semana.Semana)."
    }
    foreach ($sessao in $itens) {
        if ($sessao.'Código' -ne $semana.'Código' -or $sessao.Tema -ne $semana.Tema -or $sessao.'Duração minutos' -ne '120') {
            throw "Dados divergentes na sessão $($sessao.'Sessão')."
        }
    }
}
$questoes = ($semanas | Measure-Object 'Meta questões' -Sum).Sum
$casos = ($semanas | Measure-Object 'Meta casos' -Sum).Sum
if ($questoes -ne 3000 -or $casos -ne 200) { throw 'Metas editoriais divergentes.' }
[ordered]@{ disciplinas = 24; complementares = 4; semanas = $semanas.Count; sessoes = $sessoes.Count
    horas = ($semanas | Measure-Object Horas -Sum).Sum; meta_questoes = $questoes; meta_casos = $casos } | ConvertTo-Json
