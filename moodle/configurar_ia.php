<?php
// Configura (ou testa) a IA que explica as anotações. A chave é lida da entrada padrão e fica só no banco do site.
// uso: echo CHAVE | php configurar_ia.php gemini|openai|claude [modelo]   grava e testa
//      php configurar_ia.php testar                                        só testa
//      php configurar_ia.php desligar                                      apaga a chave
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');

$acao = $argv[1] ?? '';
if ($acao === 'desligar') {
    unset_config('ia_chave', 'local_academia');
    echo "IA desligada: chave apagada.\n";
    exit(0);
}
if ($acao !== 'testar') {
    if (!isset(\local_academia\ia::MODELOS[$acao])) {
        cli_error('uso: configurar_ia.php gemini|openai|claude [modelo] (chave na entrada padrão) | testar | desligar');
    }
    $chave = trim((string)stream_get_contents(STDIN));
    if (strlen($chave) < 20) {
        cli_error('Chave não recebida na entrada padrão.');
    }
    set_config('ia_provedor', $acao, 'local_academia');
    set_config('ia_chave', $chave, 'local_academia');
    $modelo = $argv[2] ?? '';
    if ($modelo !== '') {
        set_config('ia_modelo', $modelo, 'local_academia');
    } else {
        unset_config('ia_modelo', 'local_academia');
    }
}
echo 'Provedor: ' . \local_academia\ia::provedor() . ' | modelo: '
    . (get_config('local_academia', 'ia_modelo') ?: \local_academia\ia::MODELOS[\local_academia\ia::provedor()]) . "\n";
try {
    $r = \local_academia\ia::chamar('Responda só com a palavra: ok', 'ok?', 50);
    echo 'Teste: ' . substr($r, 0, 80) . "\n";
} catch (moodle_exception $e) {
    echo 'FALHOU: ' . $e->getMessage() . ' | ' . ($e->debuginfo ?? '') . "\n";
    exit(1);
}
