<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Integration;

use Mautic\IntegrationsBundle\Exception\IntegrationNotFoundException;
use Mautic\IntegrationsBundle\Helper\IntegrationsHelper;
use Mautic\PluginBundle\Entity\Integration;

/**
 * Runtime gate for the Plugins UI Enabled toggle ({@see Integration::$isPublished})
 * and Features-tab settings.
 */
class Config
{
    public const FEATURE_SETTINGS_INTEGRATION_SUBKEY = 'integration';

    public const FEATURE_ADMIN_FAILURE_ALERTS = 'admin_failure_alerts';

    public const FEATURE_FAILURE_ALERT_EMAILS = 'failure_alert_emails';

    public const FEATURE_HTTP_RUN_TOKEN = 'http_run_token';

    public function __construct(
        private readonly IntegrationsHelper $integrationsHelper,
    ) {
    }

    public function isPublished(): bool
    {
        try {
            return $this->getIntegrationEntity()->getIsPublished();
        } catch (IntegrationNotFoundException) {
            return false;
        }
    }

    /**
     * Default ON when the feature key is missing.
     */
    public function isAdminFailureAlertsEnabled(): bool
    {
        $value = $this->getIntegrationFeature(self::FEATURE_ADMIN_FAILURE_ALERTS);
        if (null === $value) {
            return true;
        }

        return (bool) (int) $value;
    }

    /**
     * @return list<string>
     */
    public function getFailureAlertEmails(): array
    {
        $raw = $this->getIntegrationFeature(self::FEATURE_FAILURE_ALERT_EMAILS);
        if (!\is_string($raw) || '' === trim($raw)) {
            return [];
        }

        $emails = array_map(trim(...), explode(',', $raw));

        return array_values(array_filter($emails, static fn (string $email): bool => '' !== $email));
    }

    public function getHttpRunToken(): ?string
    {
        $token = $this->getIntegrationFeature(self::FEATURE_HTTP_RUN_TOKEN);

        return \is_string($token) && '' !== $token ? $token : null;
    }

    /**
     * Ensure a stable HTTP run token exists and is persisted.
     */
    public function ensureHttpRunToken(): string
    {
        $existing = $this->getHttpRunToken();
        if (null !== $existing) {
            return $existing;
        }

        return $this->regenerateHttpRunToken();
    }

    public function regenerateHttpRunToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $this->setIntegrationFeature(self::FEATURE_HTTP_RUN_TOKEN, $token);

        return $token;
    }

    /**
     * @throws IntegrationNotFoundException
     */
    public function getIntegrationEntity(): Integration
    {
        $integrationObject = $this->integrationsHelper->getIntegration(CronOrchestratorIntegration::NAME);

        return $integrationObject->getIntegrationConfiguration();
    }

    private function getIntegrationFeature(string $key): mixed
    {
        try {
            $settings = $this->getIntegrationEntity()->getFeatureSettings();
        } catch (IntegrationNotFoundException) {
            return null;
        }

        if (!\is_array($settings)) {
            return null;
        }

        $block = $settings[self::FEATURE_SETTINGS_INTEGRATION_SUBKEY] ?? null;
        if (!\is_array($block)) {
            return null;
        }

        return $block[$key] ?? null;
    }

    private function setIntegrationFeature(string $key, mixed $value): void
    {
        $entity = $this->getIntegrationEntity();
        $settings = $entity->getFeatureSettings();
        if (!\is_array($settings)) {
            $settings = [];
        }
        if (!isset($settings[self::FEATURE_SETTINGS_INTEGRATION_SUBKEY]) || !\is_array($settings[self::FEATURE_SETTINGS_INTEGRATION_SUBKEY])) {
            $settings[self::FEATURE_SETTINGS_INTEGRATION_SUBKEY] = [];
        }
        $settings[self::FEATURE_SETTINGS_INTEGRATION_SUBKEY][$key] = $value;
        $entity->setFeatureSettings($settings);
        $this->integrationsHelper->saveIntegrationConfiguration($entity);
    }
}
