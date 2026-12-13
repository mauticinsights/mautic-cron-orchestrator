<?php

declare(strict_types=1);

$mauticRoot = dirname(__DIR__, 3);
$pluginDir = dirname(__DIR__);
$pluginVendor = $pluginDir.'/vendor/autoload.php';
$mauticVendor = $mauticRoot.'/vendor/autoload.php';

$kernelClass = getenv('KERNEL_CLASS') ?: ($_ENV['KERNEL_CLASS'] ?? $_SERVER['KERNEL_CLASS'] ?? null);
$isFunctional = null !== $kernelClass && '' !== $kernelClass;

// Prefer Mautic root autoload when present (composer all / ddev). Plugin vendor is for
// standalone GitHub CI only.
if (file_exists($mauticVendor) && is_dir($mauticRoot.'/app')) {
    include_once $mauticVendor;
} elseif (file_exists($pluginVendor)) {
    include_once $pluginVendor;
} else {
    throw new RuntimeException('Composer autoload not found.');
}

// Unit suite against Mautic classmap: strip final from core events so PHPUnit can mock them.
// Load via Composer when available; otherwise the committed copy under Tests/Support.
if (!$isFunctional) {
    if (!class_exists(DG\BypassFinals::class, true)) {
        require_once __DIR__.'/Support/BypassFinals/NativeWrapper.php';
        require_once __DIR__.'/Support/BypassFinals/MutatingWrapper.php';
        require_once __DIR__.'/Support/BypassFinals.php';
    }
    if (class_exists(DG\BypassFinals::class, false)) {
        DG\BypassFinals::enable();
    }
}

$kernelDir = $mauticRoot.'/app';
if (is_dir($kernelDir)) {
    $_SERVER['KERNEL_DIR'] = $kernelDir;
    $_ENV['KERNEL_DIR'] = $kernelDir;
}
