<?php
namespace local_academia;

/**
 * Atalho para o painel no menu principal.
 *
 * @package local_academia
 */
class hooks {
    public static function menu(\core\hook\navigation\primary_extend $hook): void {
        if (!isloggedin() || isguestuser()) {
            return;
        }
        $hook->get_primaryview()->add(get_string('menu', 'local_academia'),
            new \moodle_url('/local/academia/index.php'), \navigation_node::TYPE_CUSTOM, null, 'local_academia');
    }
}
