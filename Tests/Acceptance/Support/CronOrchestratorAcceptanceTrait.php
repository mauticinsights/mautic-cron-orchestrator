<?php

declare(strict_types=1);

trait CronOrchestratorAcceptanceTrait
{
    private const CONFIG_URL = '/s/integration/CronOrchestrator/config';

    private const EMAILS_FIELD = '[name="integration_config[featureSettings][integration][failure_alert_emails]"]';

    private const HTTP_URL_FIELD = '.cron-orchestrator-http-run-url';

    protected function loginAsAdmin(AcceptanceTester $I): void
    {
        $username = $_ENV['MAUTIC_ADMIN_USERNAME'] ?? 'admin';
        $password = $_ENV['MAUTIC_ADMIN_PASSWORD'] ?? 'Maut1cR0cks!';
        if ('mautic' === $password) {
            $password = 'Maut1cR0cks!';
        }
        // restart:true opens about:blank; cookies need a same-origin page first.
        $I->amOnPage('/s/login');
        $I->login($username, $password);
    }

    protected function openCronConfig(AcceptanceTester $I): void
    {
        // JS navigation avoids WebDriver full page-load waits that flake with Chrome renderer timeouts.
        $I->executeJS('window.location.assign('.json_encode(self::CONFIG_URL).');');
        $I->waitForJS(
            'return document.readyState === "complete"'
            .' && !!document.querySelector(\'form[name="integration_config"]\');',
            AcceptanceTester::TIMEOUT
        );
        $I->waitForElementVisible('form[name="integration_config"]', AcceptanceTester::TIMEOUT);
    }

    protected function openFeaturesTab(AcceptanceTester $I): void
    {
        $I->click('#features-tab a');
        $I->waitForElementVisible(self::HTTP_URL_FIELD, AcceptanceTester::TIMEOUT);
    }

    protected function setFailureAlertsEnabled(AcceptanceTester $I, bool $enabled): void
    {
        $inputId = $enabled
            ? 'integration_config_featureSettings_integration_admin_failure_alerts_1'
            : 'integration_config_featureSettings_integration_admin_failure_alerts_0';
        $I->executeJS(
            'var input = document.getElementById('.json_encode($inputId).');'
            .'if (input && !input.checked) { input.click(); input.dispatchEvent(new Event("change", { bubbles: true })); }'
            .'if (window.mQuery) { mQuery(input).trigger("change"); }'
        );
    }

    protected function fillEmailsField(AcceptanceTester $I, string $value): void
    {
        $I->executeJS(
            'var el = document.querySelector('.json_encode(self::EMAILS_FIELD).');'
            .'if (!el) { throw new Error("emails field missing"); }'
            .'el.value = '.json_encode($value).';'
            .'el.dispatchEvent(new Event("input", { bubbles: true }));'
            .'el.dispatchEvent(new Event("change", { bubbles: true }));'
        );
    }

    protected function ensurePluginPublished(AcceptanceTester $I): void
    {
        $I->executeJS(
            'var input = document.getElementById("integration_config_isPublished_1");'
            .'if (input && !input.checked) { input.click(); input.dispatchEvent(new Event("change", { bubbles: true })); }'
        );
    }

    protected function saveCronConfig(AcceptanceTester $I): void
    {
        // JS click avoids WebDriver hanging on a stalled Apply navigation.
        $I->executeJS('document.getElementById("integration_config_buttons_apply").click();');
        $I->waitForJS(
            'return document.readyState === "complete"'
            .' && !!document.querySelector(\'form[name="integration_config"]\');',
            AcceptanceTester::TIMEOUT
        );
        $I->waitForElementVisible('form[name="integration_config"]', AcceptanceTester::TIMEOUT);
    }

    protected function saveAndCloseCronConfig(AcceptanceTester $I): void
    {
        $I->executeJS('document.getElementById("integration_config_buttons_save").click();');
        $I->waitForElementNotVisible('form[name="integration_config"]', AcceptanceTester::TIMEOUT);
    }

    protected function cancelCronConfig(AcceptanceTester $I): void
    {
        $I->executeJS('document.getElementById("integration_config_buttons_cancel").click();');
        $I->waitForElementNotVisible('form[name="integration_config"]', AcceptanceTester::TIMEOUT);
    }
}
