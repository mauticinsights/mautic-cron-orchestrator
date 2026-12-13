<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withCache(__DIR__.'/.rector-cache')
    ->withPaths([
        __DIR__.'/Command',
        __DIR__.'/Config',
        __DIR__.'/Controller',
        __DIR__.'/Entity',
        __DIR__.'/EventListener',
        __DIR__.'/Form',
        __DIR__.'/Integration',
        __DIR__.'/Migrations',
        __DIR__.'/Model',
        __DIR__.'/Repository',
        __DIR__.'/Service',
        __DIR__.'/Tests/Unit',
        __DIR__.'/Tests/Functional',
    ])
    ->withSkip([
        __DIR__.'/vendor',
        __DIR__.'/Tests/Acceptance',
        __DIR__.'/Tests/Stubs',
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
    )
    ->withPhpSets()
    ->withImportNames(removeUnusedImports: true);
