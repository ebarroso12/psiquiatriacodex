<?php
defined('MOODLE_INTERNAL') || die();

$observers = [
    ['eventname' => '\core\event\user_deleted', 'callback' => '\local_academia\observer::usuario_excluido'],
];
