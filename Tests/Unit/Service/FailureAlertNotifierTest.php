<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManagerInterface;
use Mautic\UserBundle\Entity\User;
use Mautic\UserBundle\Entity\UserRepository;
use Mautic\UserBundle\Model\UserModel;
use MauticPlugin\MauticCronOrchestratorBundle\Entity\CronJob;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\Config;
use MauticPlugin\MauticCronOrchestratorBundle\Repository\CronJobRepository;
use MauticPlugin\MauticCronOrchestratorBundle\Service\FailureAlertNotifier;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class FailureAlertNotifierTest extends TestCase
{
    public function testFirstFailureSendsToConfiguredRecipients(): void
    {
        $job = $this->jobWithStatus('error', false);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn(['ops@example.com']);

        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->once())
            ->method('sendMailToEmailAddresses')
            ->with(
                ['ops@example.com'],
                'mautic.cron.orchestrator.email.failure.subject',
                $this->callback(static fn (string $body): bool => str_contains($body, '<a href=')
                    && str_contains($body, 'mautic.cron.orchestrator.email.plugin_settings_link')
                    && str_contains($body, '/s/integration/CronOrchestrator/config')),
            );

        $notifier = $this->notifier($config, $userModel, $this->expectingSave($job));
        $notifier->notifyJobOutcome($job);

        $this->assertTrue($job->isFailureAlertActive());
    }

    public function testEmptyRecipientsFallsBackToPublishedAdmins(): void
    {
        $job = $this->jobWithStatus('error', false);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn([]);

        $admin = $this->createMock(User::class);
        $admin->method('isPublished')->willReturn(true);
        $admin->method('getEmail')->willReturn('admin@example.com');

        $unpublished = $this->createMock(User::class);
        $unpublished->method('isPublished')->willReturn(false);
        $unpublished->method('getEmail')->willReturn('hidden@example.com');

        $repo = $this->createMock(UserRepository::class);
        $repo->expects($this->once())->method('getAllAdminUsers')->willReturn([$admin, $unpublished]);

        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->once())
            ->method('sendMailToEmailAddresses')
            ->with(['admin@example.com'], $this->anything(), $this->anything());

        $this->notifier($config, $userModel, $this->expectingSave($job), $repo)->notifyJobOutcome($job);

        $this->assertTrue($job->isFailureAlertActive());
    }

    public function testConfiguredRecipientsDoNotQueryAdmins(): void
    {
        $job = $this->jobWithStatus('error', false);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn(['only@example.com']);

        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->once())
            ->method('sendMailToEmailAddresses')
            ->with(['only@example.com'], $this->anything(), $this->anything());

        $this->notifier($config, $userModel, $this->expectingSave($job))->notifyJobOutcome($job);
    }

    public function testDisabledToggleSendsNothing(): void
    {
        $job = $this->jobWithStatus('error', false);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(false);

        /** @var UserModel&MockObject $userModel */
        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->never())->method('sendMailToEmailAddresses');

        $em = $this->createStub(EntityManagerInterface::class);

        $this->notifier($config, $userModel, $em)->notifyJobOutcome($job);
        $this->assertFalse($job->isFailureAlertActive());
    }

    public function testSecondFailureDoesNotSend(): void
    {
        $job = $this->jobWithStatus('error', true);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn(['ops@example.com']);

        /** @var UserModel&MockObject $userModel */
        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->never())->method('sendMailToEmailAddresses');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('getRepository');

        $this->notifier($config, $userModel, $em)->notifyJobOutcome($job);
    }

    public function testRecoverySendsOnceAndClearsFlag(): void
    {
        $job = $this->jobWithStatus('success', true);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn(['ops@example.com']);

        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->once())
            ->method('sendMailToEmailAddresses')
            ->with(
                ['ops@example.com'],
                'mautic.cron.orchestrator.email.recovery.subject',
                $this->callback(static fn (string $body): bool => str_contains($body, '<a href=')),
            );

        $this->notifier($config, $userModel, $this->expectingSave($job))->notifyJobOutcome($job);

        $this->assertFalse($job->isFailureAlertActive());
    }

    public function testNoAdminsAndNoRecipientsMeansNoSend(): void
    {
        $job = $this->jobWithStatus('error', false);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn([]);

        $repo = $this->createMock(UserRepository::class);
        $repo->expects($this->once())->method('getAllAdminUsers')->willReturn([]);

        /** @var UserModel&MockObject $userModel */
        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->never())->method('sendMailToEmailAddresses');

        $em = $this->createStub(EntityManagerInterface::class);

        $this->notifier($config, $userModel, $em, $repo)->notifyJobOutcome($job);
        $this->assertFalse($job->isFailureAlertActive());
    }

    private function jobWithStatus(string $status, bool $alertActive): CronJob
    {
        $job = new CronJob();
        $job->setName('Segments');
        $job->setCommand('mautic:segments:update');
        $job->setFrequencyMinutes(15);
        $job->setLastRunStatus($status);
        $job->setFailureAlertActive($alertActive);

        return $job;
    }

    private function expectingSave(CronJob $job): EntityManagerInterface
    {
        $repo = $this->createMock(CronJobRepository::class);
        $repo->expects($this->once())->method('save')->with($job);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repo);

        return $em;
    }

    /**
     * @param UserRepository&MockObject $userRepository
     */
    private function notifier(
        Config $config,
        UserModel $userModel,
        EntityManagerInterface $em,
        ?MockObject $userRepository = null,
    ): FailureAlertNotifier {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static function (string $id, array $parameters = []): string {
                if (isset($parameters['%link%'])) {
                    return $id.' '.$parameters['%link%'];
                }

                return $id;
            }
        );

        $router = $this->createMock(RouterInterface::class);
        $router->method('generate')
            ->with(
                'mautic_integration_config',
                ['integration' => 'CronOrchestrator'],
                UrlGeneratorInterface::ABSOLUTE_URL,
            )
            ->willReturn('https://example.test/s/integration/CronOrchestrator/config');

        if (!$userRepository instanceof UserRepository) {
            $userRepository = $this->createMock(UserRepository::class);
            $userRepository->expects($this->never())->method('getAllAdminUsers');
        }

        return new FailureAlertNotifier($config, $userModel, $translator, $em, $router, $userRepository);
    }
}
