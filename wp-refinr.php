<?php

/*
Plugin Name:  Wp Refinr
Plugin URI:   https://lrtrln.fr
Description:  Refine is a must-use plugin that centralises a large collection of WordPress cleanup and hardening tweaks.
Version:      1.0.0
Author URI:   https://lrtrln.fr
Text Domain:  lrtrln
License:      GPL
Requires PHP: 8.1
 */

if (!defined('ABSPATH') && (!defined('WP_CLI') || !WP_CLI)) {
    exit;
}

// Autoload every PHP file located in the inc/ directory (non-namespaced).
$incDir = __DIR__ . '/inc';

if (is_dir($incDir)) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($incDir, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            require_once $file->getPathname();
        }
    }
}

// Bootstrap the plugin by instantiating the main Cleanity service once.
if (function_exists('add_action')) {
    add_action('plugins_loaded', static function () {
        if (!class_exists('\Refine\Refine')) {
            return;
        }

        \Refine\Refine::bootstrap();
    });
}
