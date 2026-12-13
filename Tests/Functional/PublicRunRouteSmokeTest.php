<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Tests\Functional;

use PHPUnit\Framework\TestCase;

/**
 * Placeholder: full WebTestCase coverage requires Mautic AppTestKernel.
 * Run `composer functional` from plugins/MauticCronOrchestratorBundle inside a Mautic tree.
 */
final class PublicRunRouteSmokeTest extends TestCase
{
    public function testFunctionalSuiteIsWired(): void
    {
        $this->assertDirectoryExists(dirname(__DIR__, 2).'/Controller');
    }
}
