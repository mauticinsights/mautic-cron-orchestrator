<?php

declare(strict_types=1);

use PHPUnit\Framework\Assert;

require_once __DIR__.'/Support/CronOrchestratorAcceptanceTrait.php';

/**
 * E2E: Cron Orchestrator Features tab — UI, validation, Save / Save & Close / Cancel, URL actions.
 */
final class CronOrchestratorFeaturesConfigCest
{
    use CronOrchestratorAcceptanceTrait;

    public function _before(AcceptanceTester $I): void
    {
        $this->loginAsAdmin($I);
    }

    public function featuresTabLayoutAndUrlActions(AcceptanceTester $I): void
    {
        $this->openCronConfig($I);
        $this->ensurePluginPublished($I);
        $this->openFeaturesTab($I);

        $I->seeElement('#integration_config_featureSettings_integration_admin_failure_alerts_label');
        $I->seeElement(self::EMAILS_FIELD);
        $I->seeElement(self::HTTP_URL_FIELD);
        $I->seeElement('#cron-orchestrator-regenerate-hash');
        $I->seeElement('#cron-orchestrator-copy-url');
        $I->see('Regenerate hash', '#cron-orchestrator-regenerate-hash');
        $I->see('Copy to clipboard', '#cron-orchestrator-copy-url');
        $I->see('or all admin users if that field is empty');
        $I->see('Leave empty to email every published admin user');

        $before = (string) $I->grabValueFrom(self::HTTP_URL_FIELD);
        Assert::assertNotSame('', $before);
        Assert::assertStringContainsString('/cron-orchestrator/run/', $before);

        $I->click('#cron-orchestrator-regenerate-hash');
        $I->waitForJS(
            'return document.querySelector(".cron-orchestrator-http-run-url").value !== '.json_encode($before).';',
            AcceptanceTester::TIMEOUT
        );
        $after = (string) $I->grabValueFrom(self::HTTP_URL_FIELD);
        Assert::assertNotSame($before, $after);
        Assert::assertStringContainsString('/cron-orchestrator/run/', $after);

        $I->executeJS('window.__cronCopyOk = false;');
        $I->executeJS(
            'var orig = document.execCommand.bind(document);'
            .'document.execCommand = function(cmd){'
            .'  if (cmd === "copy") { window.__cronCopyOk = true; return true; }'
            .'  return orig(cmd);'
            .'};'
        );
        $I->click('#cron-orchestrator-copy-url');
        $I->waitForJS('return window.__cronCopyOk === true;', AcceptanceTester::TIMEOUT);
        $selected = $I->executeJS(
            'var i = document.querySelector(".cron-orchestrator-http-run-url");'
            .'return i ? i.value.substring(i.selectionStart, i.selectionEnd) : "";'
        );
        Assert::assertSame($after, $selected);
    }

    public function invalidEmailsAreRejectedOnSave(AcceptanceTester $I): void
    {
        $this->openCronConfig($I);
        $this->openFeaturesTab($I);
        $this->setFailureAlertsEnabled($I, true);
        $this->fillEmailsField($I, 'not-an-email');

        $I->click('#integration_config_buttons_apply');
        $I->waitForElementVisible('form[name="integration_config"]', AcceptanceTester::TIMEOUT);
        $I->seeElement('.has-error');
        $I->see('not-an-email');

        $this->openCronConfig($I);
        $this->openFeaturesTab($I);
        $I->dontSeeInField(self::EMAILS_FIELD, 'not-an-email');
    }

    public function savePersistsRecipients(AcceptanceTester $I): void
    {
        $this->openCronConfig($I);
        $this->openFeaturesTab($I);
        $this->setFailureAlertsEnabled($I, true);
        $this->fillEmailsField($I, 'ops@example.com, alerts@example.com');
        $this->saveCronConfig($I);

        // Fresh navigation verifies DB persistence (avoids post-Apply DOM flake).
        $this->openCronConfig($I);
        $this->openFeaturesTab($I);
        $I->seeInField(self::EMAILS_FIELD, 'ops@example.com, alerts@example.com');
    }

    public function saveAndClosePersistsAndLeavesConfig(AcceptanceTester $I): void
    {
        $this->openCronConfig($I);
        $this->openFeaturesTab($I);
        $this->setFailureAlertsEnabled($I, true);
        $this->fillEmailsField($I, 'close@example.com');
        $this->saveAndCloseCronConfig($I);
        $I->dontSeeElement('form[name="integration_config"]');

        $this->openCronConfig($I);
        $this->openFeaturesTab($I);
        $I->seeInField(self::EMAILS_FIELD, 'close@example.com');
    }

    public function cancelDiscardsUnsavedChanges(AcceptanceTester $I): void
    {
        $this->openCronConfig($I);
        $this->openFeaturesTab($I);
        $before = (string) $I->grabValueFrom(self::EMAILS_FIELD);
        $draft = 'discarded-'.uniqid('', false).'@example.com';
        $this->fillEmailsField($I, $draft);
        $this->cancelCronConfig($I);
        $I->dontSeeElement('form[name="integration_config"]');

        $this->openCronConfig($I);
        $this->openFeaturesTab($I);
        $I->seeInField(self::EMAILS_FIELD, $before);
        $I->dontSeeInField(self::EMAILS_FIELD, $draft);
    }
}
