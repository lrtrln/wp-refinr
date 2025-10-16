<?php
if (!defined('WP_CLI') || !WP_CLI) {
    return;
}

require_once __DIR__ . '/inc/Refine.php';
require_once __DIR__ . '/inc/RefineCli.php';

WP_CLI::add_command('refine', '\Refine\RefineCli');
