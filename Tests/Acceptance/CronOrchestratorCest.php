<?php

declare(strict_types=1);

require_once __DIR__.'/Support/CronOrchestratorAcceptanceTrait.php';

/**
 * Smoke acceptance coverage for Cron Orchestrator admin UI.
 */
final class CronOrchestratorCest
{
    use CronOrchestratorAcceptanceTrait;

    public function _before(AcceptanceTester $I): void
    {
        $this->loginAsAdmin($I);
    }

    public function cronIndexIsReachable(AcceptanceTester $I): void
    {
        $I->amOnPage('/s/cron');
        $I->seeElement('body');
        $I->seeElement('#app-content');
    }
}
