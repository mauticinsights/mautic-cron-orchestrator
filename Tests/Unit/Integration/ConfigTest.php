<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Tests\Unit\Integration;

use Mautic\IntegrationsBundle\Exception\IntegrationNotFoundException;
use Mautic\IntegrationsBundle\Helper\IntegrationsHelper;
use Mautic\IntegrationsBundle\Integration\Interfaces\IntegrationInterface;
use Mautic\PluginBundle\Entity\Integration;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\Config;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\CronOrchestratorIntegration;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function testIsPublishedTrueWhenIntegrationEnabled(): void
    {
        $entity = $this->createMock(Integration::class);
        $entity->method('getIsPublished')->willReturn(true);

        $integration = $this->createMock(IntegrationInterface::class);
        $integration->method('getIntegrationConfiguration')->willReturn($entity);

        $helper = $this->createMock(IntegrationsHelper::class);
        $helper->method('getIntegration')
            ->with(CronOrchestratorIntegration::NAME)
            ->willReturn($integration);

        $this->assertTrue((new Config($helper))->isPublished());
    }

    public function testIsPublishedFalseWhenIntegrationDisabled(): void
    {
        $entity = $this->createMock(Integration::class);
        $entity->method('getIsPublished')->willReturn(false);

        $integration = $this->createMock(IntegrationInterface::class);
        $integration->method('getIntegrationConfiguration')->willReturn($entity);

        $helper = $this->createMock(IntegrationsHelper::class);
        $helper->method('getIntegration')->willReturn($integration);

        $this->assertFalse((new Config($helper))->isPublished());
    }

    public function testIsPublishedFalseWhenIntegrationMissing(): void
    {
        $helper = $this->createMock(IntegrationsHelper::class);
        $helper->method('getIntegration')
            ->willThrowException(new IntegrationNotFoundException('missing'));

        $this->assertFalse((new Config($helper))->isPublished());
    }

    public function testAdminFailureAlertsDefaultOnWhenUnset(): void
    {
        $entity = new Integration();
        $entity->setFeatureSettings([]);

        $integration = $this->createMock(IntegrationInterface::class);
        $integration->method('getIntegrationConfiguration')->willReturn($entity);

        $helper = $this->createMock(IntegrationsHelper::class);
        $helper->method('getIntegration')->willReturn($integration);

        $this->assertTrue((new Config($helper))->isAdminFailureAlertsEnabled());
    }

    public function testGetFailureAlertEmailsParsesCommaList(): void
    {
        $entity = new Integration();
        $entity->setFeatureSettings([
            Config::FEATURE_SETTINGS_INTEGRATION_SUBKEY => [
                Config::FEATURE_FAILURE_ALERT_EMAILS => 'a@example.com, b@example.com, ',
            ],
        ]);

        $integration = $this->createMock(IntegrationInterface::class);
        $integration->method('getIntegrationConfiguration')->willReturn($entity);

        $helper = $this->createMock(IntegrationsHelper::class);
        $helper->method('getIntegration')->willReturn($integration);

        $this->assertSame(['a@example.com', 'b@example.com'], (new Config($helper))->getFailureAlertEmails());
    }

    public function testRegenerateHttpRunTokenPersistsNewValue(): void
    {
        $entity = new Integration();
        $entity->setFeatureSettings([
            Config::FEATURE_SETTINGS_INTEGRATION_SUBKEY => [
                Config::FEATURE_HTTP_RUN_TOKEN => 'old-token',
            ],
        ]);

        $integration = $this->createMock(IntegrationInterface::class);
        $integration->method('getIntegrationConfiguration')->willReturn($entity);

        $helper = $this->createMock(IntegrationsHelper::class);
        $helper->method('getIntegration')->willReturn($integration);
        $helper->expects($this->once())->method('saveIntegrationConfiguration')->with($entity);

        $config = new Config($helper);
        $new = $config->regenerateHttpRunToken();

        $this->assertNotSame('old-token', $new);
        $this->assertSame($new, $config->getHttpRunToken());
        $this->assertSame(64, strlen($new));
    }
}
