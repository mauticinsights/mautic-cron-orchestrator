<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Tests\Acceptance;

/**
 * Smoke acceptance coverage for Cron Orchestrator admin UI.
 * Requires published plugin + admin session (Mautic Codeception support).
 */
class CronOrchestratorCest
{
    public function cronIndexIsReachable(object $I): void
    {
        $I->amOnPage('/s/cron');
        $I->seeElement('body');
    }
}
