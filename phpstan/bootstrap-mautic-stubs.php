<?php

declare(strict_types=1);

if (!defined('MAUTIC_ENV')) {
    define('MAUTIC_ENV', '');
}
if (!defined('MAUTIC_VERSION')) {
    define('MAUTIC_VERSION', '');
}
if (!defined('MAUTIC_TABLE_PREFIX')) {
    define('MAUTIC_TABLE_PREFIX', '');
}

// ../../bin/phpstan already boots Mautic vendor. Stubs are only for standalone CI.
if (class_exists(Mautic\PluginBundle\Bundle\PluginBundleBase::class, true)) {
    return;
}

require_once __DIR__.'/stubs/mautic-stubs.php';
