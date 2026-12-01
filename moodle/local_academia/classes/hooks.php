<?php
namespace local_academia;

/**
 * Atalho para o painel no menu principal.
 *
 * @package local_academia
 */
class hooks {
    /** Carrega a camada interativa apenas nas páginas das aulas. */
    public static function aula(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $USER;
        if ($PAGE->pagetype !== 'mod-page-view' || !$PAGE->cm
                || !preg_match('/^A120-P-(\d{3})$/', (string)$PAGE->cm->idnumber, $m)) {
            return;
        }
        $arquivo = function (string $nome) {
            return (new \moodle_url('/local/academia/' . $nome,
                ['v' => filemtime(__DIR__ . '/../' . $nome)]))->out(false);
        };
        $dados = new \moodle_url('/local/academia/dados.php', ['cmid' => $PAGE->cm->id]);
        $hook->add_html(\html_writer::empty_tag('link', ['rel' => 'stylesheet', 'href' => $arquivo('aula.css')])
            . \html_writer::tag('script', '', ['src' => $arquivo('aula.js'), 'data-dados' => $dados->out(false),
                'data-aula' => $m[1], 'data-usuario' => $USER->id]));
    }

    /** Atalho para o painel no menu principal. */
    public static function menu(\core\hook\navigation\primary_extend $hook): void {
        if (!isloggedin() || isguestuser()) {
            return;
        }
        // Quando o atalho já está no menu configurado, ele fica na ordem escolhida lá.
        global $CFG;
        if (str_contains((string)($CFG->custommenuitems ?? ''), '/local/academia/index.php')) {
            return;
        }
        $hook->get_primaryview()->add(get_string('menu', 'local_academia'),
            new \moodle_url('/local/academia/index.php'), \navigation_node::TYPE_CUSTOM, null, 'local_academia');
    }
}
