<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Helper\CoreParametersHelper;
use Mautic\PluginBundle\Entity\Plugin;
use Mautic\PluginBundle\Event\PluginInstallEvent;
use Mautic\PluginBundle\PluginEvents;
use MauticPlugin\MauticCronOrchestratorBundle\EventListener\PluginInstallSubscriber;
use MauticPlugin\MauticCronOrchestratorBundle\Model\CronOrchestratorModel;
use PHPUnit\Framework\TestCase;

final class PluginInstallSubscriberTest extends TestCase
{
    public function testSubscribesToPluginInstall(): void
    {
        $events = PluginInstallSubscriber::getSubscribedEvents();
        $this->assertArrayHasKey(PluginEvents::ON_PLUGIN_INSTALL, $events);
    }

    public function testSeedsDefaultPresetForThisBundle(): void
    {
        $model = $this->createMock(CronOrchestratorModel::class);
        $model->expects($this->once())->method('seedPreset')->with('minimal');

        $plugin = new Plugin();
        $plugin->setBundle('MauticCronOrchestratorBundle');

        $parameters = $this->createMock(CoreParametersHelper::class);
        $parameters->method('get')->with('cron_orchestrator_default_preset', 'standard')->willReturn('minimal');

        $subscriber = new PluginInstallSubscriber($model, $parameters);
        $subscriber->onPluginInstall(new PluginInstallEvent($plugin, null, null));
    }

    public function testIgnoresOtherPlugins(): void
    {
        $model = $this->createMock(CronOrchestratorModel::class);
        $model->expects($this->never())->method('seedPreset');

        $plugin = new Plugin();
        $plugin->setBundle('SomeOtherBundle');

        $parameters = $this->createMock(CoreParametersHelper::class);
        $parameters->expects($this->never())->method('get');

        $subscriber = new PluginInstallSubscriber($model, $parameters);
        $subscriber->onPluginInstall(new PluginInstallEvent($plugin, null, null));
    }

    public function testFallsBackToStandardForInvalidPreset(): void
    {
        $model = $this->createMock(CronOrchestratorModel::class);
        $model->expects($this->once())->method('seedPreset')->with('standard');

        $plugin = new Plugin();
        $plugin->setBundle('MauticCronOrchestratorBundle');

        $parameters = $this->createMock(CoreParametersHelper::class);
        $parameters->method('get')->with('cron_orchestrator_default_preset', 'standard')->willReturn('bogus');

        $subscriber = new PluginInstallSubscriber($model, $parameters);
        $subscriber->onPluginInstall(new PluginInstallEvent($plugin, null, null));
    }
}
