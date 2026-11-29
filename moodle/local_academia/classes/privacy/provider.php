<?php
namespace local_academia\privacy;

/**
 * O plugin não armazena dados pessoais.
 *
 * @package local_academia
 */
class provider implements \core_privacy\local\metadata\null_provider {
    public static function get_reason(): string {
        return 'privacy:metadata';
    }
}
