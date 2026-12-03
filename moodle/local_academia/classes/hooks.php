<?php
namespace local_academia;

/**
 * Atalho para o painel no menu principal.
 *
 * @package local_academia
 */
class hooks {
    /** Link do manifesto do app (instalar no celular) e cor da barra. Vale também para a tela de login. */
    public static function cabecalho(\core\hook\output\before_standard_head_html_generation $hook): void {
        $base = new \moodle_url('/local/academia/');
        $hook->add_html(
            \html_writer::empty_tag('link', ['rel' => 'manifest', 'href' => $base->out(false) . 'manifest.json'])
            . \html_writer::empty_tag('meta', ['name' => 'theme-color', 'content' => '#0b2f3d'])
            . \html_writer::empty_tag('link', ['rel' => 'apple-touch-icon', 'href' => $base->out(false) . 'pix/icone-192.png']));
    }

    /** Botões Atualizar e Instalar app, em todas as páginas; mais a camada interativa nas aulas. */
    public static function aula(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $USER;
        $app = function (string $nome) {
            return (new \moodle_url('/local/academia/' . $nome,
                ['v' => filemtime(__DIR__ . '/../' . $nome)]))->out(false);
        };
        $hook->add_html(\html_writer::empty_tag('link', ['rel' => 'stylesheet', 'href' => $app('app.css')])
            . \html_writer::tag('script', '', ['src' => $app('app.js')]));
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
            . \html_writer::empty_tag('link', ['rel' => 'stylesheet', 'href' => $arquivo('notas.css')])
            . \html_writer::tag('script', '', ['src' => $arquivo('aula.js'), 'data-dados' => $dados->out(false),
                'data-aula' => $m[1], 'data-usuario' => $USER->id])
            . \html_writer::tag('script', '', ['src' => $arquivo('notas.js'),
                'data-notas' => (new \moodle_url('/local/academia/notas.php', ['cmid' => $PAGE->cm->id]))->out(false),
                'data-ia' => (new \moodle_url('/local/academia/ia.php', ['cmid' => $PAGE->cm->id]))->out(false),
                'data-ia-ativa' => \local_academia\ia::configurada() ? '1' : '0',
                'data-aula' => $m[1], 'data-usuario' => $USER->id, 'data-titulo' => $PAGE->cm->name]));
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
