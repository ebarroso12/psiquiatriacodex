<?php
// Aplica a identidade visual ao tema Boost. Reverte se o CSS não compilar. Reexecutável.
// uso: aplicar_tema.php [remover]
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/outputlib.php');
\core\session\manager::set_user(get_admin());

$remover = ($argv[1] ?? '') === 'remover';
$anterior = ['scss' => (string)get_config('theme_boost', 'scss'),
    'brandcolor' => (string)get_config('theme_boost', 'brandcolor')];
$novo = $remover ? ['scss' => '', 'brandcolor' => '']
    : ['scss' => file_get_contents(__DIR__ . '/tema.scss'), 'brandcolor' => '#12546b'];
$gravar = function (array $valores) {
    foreach ($valores as $nome => $valor) {
        set_config($nome, $valor, 'theme_boost');
    }
    theme_reset_all_caches();
};
$gravar($novo);
try {
    $compilador = new \core_scss();
    $tema = \core\output\theme_config::load('boost');
    $compilador->prepend_raw_scss($tema->get_pre_scss_code());
    // Mesma ordem do Moodle: variáveis, estilo principal e, por último, o extra.
    $principal = $tema->scss;
    $compilador->append_raw_scss(is_callable($principal) ? $principal($tema) : '');
    $compilador->append_raw_scss($tema->get_extra_scss_code());
    $compilador->setImportPaths([$CFG->dirroot . '/theme/boost/scss']);
    $css = $compilador->to_css();
    if (!$remover && !str_contains($css, '.path-mod-page')) {
        throw new \moodle_exception('Estilos da Academia ausentes no CSS compilado.');
    }
} catch (\Throwable $e) {
    $gravar($anterior);
    cli_error('Tema revertido. Falha ao compilar: ' . $e->getMessage());
}
// Script do índice lateral e da página do curso (indice.js), no rodapé adicional, entre marcadores próprios.
$rodape = preg_replace('~<!--academia-indice-->.*?<!--/academia-indice-->~s', '', (string)get_config('core', 'additionalhtmlfooter'));
if (!$remover) {
    $rodape = trim($rodape . "
<!--academia-indice--><script>
" . file_get_contents(__DIR__ . '/indice.js')
        . "
</script><!--/academia-indice-->");
}
set_config('additionalhtmlfooter', trim($rodape));
// A aba de competências não é usada neste curso.
set_config('enabled', 0, 'core_competency');
set_config('loginpasswordtoggle', 1);
purge_all_caches();
mtrace(json_encode(['tema' => $remover ? 'padrao' : 'academia', 'css_bytes' => strlen($css)]));
