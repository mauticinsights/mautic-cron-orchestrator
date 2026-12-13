<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Tests\Functional;

use Mautic\CoreBundle\Test\MauticMysqlTestCase;
use Mautic\IntegrationsBundle\Helper\IntegrationsHelper;
use Mautic\PluginBundle\Entity\Integration;
use Mautic\PluginBundle\Entity\Plugin;
use Mautic\UserBundle\Entity\Role;
use Mautic\UserBundle\Entity\User;
use MauticPlugin\MauticCronOrchestratorBundle\Entity\CronJob;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\Config;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\CronOrchestratorIntegration;
use MauticPlugin\MauticCronOrchestratorBundle\Service\FailureAlertNotifier;

final class FailureAlertNotifierFunctionalTest extends MauticMysqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePluginPublished();
    }

    public function testConfiguredRecipientsAreUsedAndAdminsAreNot(): void
    {
        $this->configureAlerts(true, 'ops@example.com');
        $job = $this->persistJob('error', false);

        $this->notifier()->notifyJobOutcome($job);

        $this->assertTrue($job->isFailureAlertActive());
        $raw = $this->singleMessage();
        $this->assertStringContainsString('ops@example.com', $raw);
        $this->assertStringNotContainsString('admin@yoursite.com', $raw);
        $this->assertStringContainsString('/s/integration/CronOrchestrator/config', $raw);
    }

    public function testEmptyRecipientsEmailPublishedAdminsOnly(): void
    {
        $this->createUser('opsadmin', 'ops-admin@example.com', true, true);
        $this->createUser('hiddenadmin', 'hidden-admin@example.com', true, false);
        $this->configureAlerts(true, '');

        $this->notifier()->notifyJobOutcome($this->persistJob('error', false));

        $raw = $this->singleMessage();
        $this->assertStringContainsString('admin@yoursite.com', $raw);
        $this->assertStringContainsString('ops-admin@example.com', $raw);
        $this->assertStringNotContainsString('hidden-admin@example.com', $raw);
        $this->assertStringContainsString('/s/integration/CronOrchestrator/config', $raw);
    }

    public function testDisabledToggleSendsNoMail(): void
    {
        $this->configureAlerts(false, 'ops@example.com');

        $this->notifier()->notifyJobOutcome($this->persistJob('error', false));

        $this->assertSame([], self::getMailerMessages());
    }

    public function testFailureThenRecoveryIsEdgeTriggered(): void
    {
        $this->configureAlerts(true, 'ops@example.com');
        $job = $this->persistJob('error', false);

        $notifier = $this->notifier();
        $notifier->notifyJobOutcome($job);
        $this->assertCount(1, self::getMailerMessages());

        $job->setLastRunStatus('error');
        $notifier->notifyJobOutcome($job);
        $this->assertCount(1, self::getMailerMessages());

        $job->setLastRunStatus('success');
        $notifier->notifyJobOutcome($job);
        $this->assertFalse($job->isFailureAlertActive());
        $this->assertCount(2, self::getMailerMessages());
        $this->assertStringContainsString('/s/integration/CronOrchestrator/config', $this->singleMessage(1));
    }

    private function ensurePluginPublished(): void
    {
        $plugin = $this->em->getRepository(Plugin::class)->findOneBy(['bundle' => 'MauticCronOrchestratorBundle']);
        if (!$plugin instanceof Plugin) {
            $plugin = new Plugin();
            $plugin->setName(CronOrchestratorIntegration::DISPLAY_NAME);
            $plugin->setBundle('MauticCronOrchestratorBundle');
            $this->em->persist($plugin);
        }

        $integration = $this->em->getRepository(Integration::class)->findOneBy([
            'name' => CronOrchestratorIntegration::NAME,
        ]);
        if (!$integration instanceof Integration) {
            $integration = new Integration();
            $integration->setPlugin($plugin);
            $integration->setName(CronOrchestratorIntegration::NAME);
            $this->em->persist($integration);
        }

        $integration->setIsPublished(true);
        $this->em->flush();
    }

    private function configureAlerts(bool $enabled, string $emails): void
    {
        /** @var IntegrationsHelper $helper */
        $helper = self::getContainer()->get(IntegrationsHelper::class);
        $entity = $helper->getIntegration(CronOrchestratorIntegration::NAME)->getIntegrationConfiguration();
        $entity->setIsPublished(true);
        $entity->setFeatureSettings([
            Config::FEATURE_SETTINGS_INTEGRATION_SUBKEY => [
                Config::FEATURE_ADMIN_FAILURE_ALERTS => $enabled ? '1' : '0',
                Config::FEATURE_FAILURE_ALERT_EMAILS => $emails,
            ],
        ]);
        $helper->saveIntegrationConfiguration($entity);
    }

    private function persistJob(string $status, bool $alertActive): CronJob
    {
        $job = new CronJob();
        $job->setName('Segments');
        $job->setCommand('mautic:segments:update');
        $job->setFrequencyMinutes(15);
        $job->setLastRunStatus($status);
        $job->setFailureAlertActive($alertActive);
        $this->em->persist($job);
        $this->em->flush();

        return $job;
    }

    private function createUser(string $username, string $email, bool $admin, bool $published): void
    {
        $role = $this->em->getRepository(Role::class)->findOneBy(['isAdmin' => $admin]);
        $this->assertInstanceOf(Role::class, $role);

        $user = new User();
        $user->setFirstName('Test');
        $user->setLastName($username);
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword('test');
        $user->setRole($role);
        $user->setIsPublished($published);
        $this->em->persist($user);
        $this->em->flush();
    }

    private function notifier(): FailureAlertNotifier
    {
        $notifier = self::getContainer()->get(FailureAlertNotifier::class);
        $this->assertInstanceOf(FailureAlertNotifier::class, $notifier);

        return $notifier;
    }

    private function singleMessage(int $index = 0): string
    {
        $messages = self::getMailerMessages();
        $this->assertArrayHasKey($index, $messages);

        return $messages[$index]->toString();
    }
}
