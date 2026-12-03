<?php
// Publica os arquivos de /opt/academia/conteudo/material na seção "Material para baixar" do curso das aulas.
// Reexecutável: recursos existentes recebem o arquivo novo.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once(__DIR__ . '/lib_academia.php');
require_once($CFG->libdir . '/filelib.php');
\core\session\manager::set_user(get_admin());

$pasta = '/opt/academia/conteudo/material';
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
$secao = 15;

$itens = [
    'Guia-de-estudo.pdf' => 'Guia de estudo: ordem das aulas e capítulos do Tratado (PDF)',
    'Conferencia-nas-fontes.pdf' => 'Conferência nas fontes: o que foi corrigido e o que falta confirmar (PDF)',
    'Guia-antipsicoticos.pdf' => 'Antipsicóticos: guia completo (PDF)',
    'Revisao-rapida.pdf' => 'Revisão rápida: pontos-chave (PDF)',
    'Caderno-de-questoes.pdf' => 'Caderno de questões (PDF)',
    'Gabarito-comentado.pdf' => 'Gabarito comentado (PDF)',
    'flashcards-anki.csv' => 'Flashcards para importar no Anki (CSV)',
    'Apostila-completa.pdf' => 'Apostila completa, 120 aulas (PDF)',
];
foreach ($DB->get_records_menu('course_sections', ['course' => $curso->id], 'section', 'section, name') as $n => $nome) {
    if ($n >= 1 && $n <= 14) {
        $itens[sprintf('Apostila-M%02d.pdf', $n)] = sprintf('Apostila do módulo M%02d (PDF)', $n);
    }
}

$fs = get_file_storage();
foreach ($itens as $arquivo => $titulo) {
    $caminho = "$pasta/$arquivo";
    if (!is_readable($caminho)) {
        cli_error("Arquivo ausente: $arquivo");
    }
    $rascunho = file_get_unused_draft_itemid();
    $dados = ['component' => 'user', 'filearea' => 'draft', 'itemid' => $rascunho, 'filepath' => '/',
        'filename' => $arquivo, 'contextid' => context_user::instance($USER->id)->id];
    $fs->create_file_from_pathname($dados, $caminho);
    [$cmid, $nova] = academia_modulo($curso, 'A120-MAT-' . $arquivo, ['modulename' => 'resource',
        'section' => $secao, 'name' => $titulo, 'files' => $rascunho, 'display' => RESOURCELIB_DISPLAY_AUTO,
        'showsize' => 1, 'showtype' => 0, 'showdate' => 1, 'printintro' => 0, 'filterfiles' => 0]);
    if (!$nova) {
        $contexto = context_module::instance($cmid);
        $fs->delete_area_files($contexto->id, 'mod_resource', 'content', 0);
        $novo = ['contextid' => $contexto->id, 'component' => 'mod_resource', 'filearea' => 'content',
            'itemid' => 0, 'filepath' => '/', 'filename' => $arquivo, 'sortorder' => 1];
        $fs->create_file_from_pathname($novo, $caminho);
        $id = $DB->get_field('course_modules', 'instance', ['id' => $cmid]);
        $DB->execute('UPDATE {resource} SET revision = revision + 1, timemodified = ? WHERE id = ?', [time(), $id]);
    }
    mtrace(($nova ? 'criado     ' : 'atualizado ') . $arquivo);
}
$DB->set_field('course_sections', 'name', 'Material para baixar',
    ['course' => $curso->id, 'section' => $secao]);
rebuild_course_cache($curso->id, true);

$prontos = 0;
foreach (array_keys($itens) as $arquivo) {
    $cmid = $DB->get_field('course_modules', 'id', ['course' => $curso->id, 'idnumber' => 'A120-MAT-' . $arquivo]);
    $arquivos = $fs->get_area_files(context_module::instance($cmid)->id, 'mod_resource', 'content', 0, 'id', false);
    $unico = reset($arquivos);
    $prontos += (int)(count($arquivos) === 1 && (int)$unico->get_filesize() === filesize("$pasta/$arquivo"));
}
if ($prontos !== count($itens)) {
    cli_error("Conferência falhou: $prontos de " . count($itens));
}
mtrace("MATERIAL_OK $prontos");
