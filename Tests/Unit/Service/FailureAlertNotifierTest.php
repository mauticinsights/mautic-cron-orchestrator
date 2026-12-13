<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Tests\Unit\Service;

use Doctrine\ORM\EntityManagerInterface;
use Mautic\UserBundle\Model\UserModel;
use MauticPlugin\MauticCronOrchestratorBundle\Entity\CronJob;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\Config;
use MauticPlugin\MauticCronOrchestratorBundle\Repository\CronJobRepository;
use MauticPlugin\MauticCronOrchestratorBundle\Service\FailureAlertNotifier;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

final class FailureAlertNotifierTest extends TestCase
{
    public function testFirstFailureSendsEmailAndSetsFlag(): void
    {
        $job = new CronJob();
        $job->setName('Segments');
        $job->setCommand('mautic:segments:update');
        $job->setFrequencyMinutes(15);
        $job->setLastRunStatus('error');
        $job->setFailureAlertActive(false);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn(['ops@example.com']);

        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->once())
            ->method('sendMailToEmailAddresses')
            ->with(['ops@example.com'], $this->anything(), $this->anything());

        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $repo = $this->createMock(CronJobRepository::class);
        $repo->expects($this->once())->method('save')->with($job);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repo);

        (new FailureAlertNotifier($config, $userModel, $translator, $em))->notifyJobOutcome($job);

        $this->assertTrue($job->isFailureAlertActive());
    }

    public function testSecondFailureDoesNotSend(): void
    {
        $job = new CronJob();
        $job->setName('Segments');
        $job->setCommand('mautic:segments:update');
        $job->setFrequencyMinutes(15);
        $job->setLastRunStatus('error');
        $job->setFailureAlertActive(true);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn(['ops@example.com']);

        /** @var UserModel&MockObject $userModel */
        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->never())->method('sendMailToEmailAddresses');

        $translator = $this->createStub(TranslatorInterface::class);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('getRepository');

        (new FailureAlertNotifier($config, $userModel, $translator, $em))->notifyJobOutcome($job);
    }

    public function testRecoverySendsOnceAndClearsFlag(): void
    {
        $job = new CronJob();
        $job->setName('Segments');
        $job->setCommand('mautic:segments:update');
        $job->setFrequencyMinutes(15);
        $job->setLastRunStatus('success');
        $job->setFailureAlertActive(true);

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn(['ops@example.com']);

        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->once())->method('sendMailToEmailAddresses');

        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $repo = $this->createMock(CronJobRepository::class);
        $repo->expects($this->once())->method('save');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repo);

        (new FailureAlertNotifier($config, $userModel, $translator, $em))->notifyJobOutcome($job);

        $this->assertFalse($job->isFailureAlertActive());
    }

    public function testNoEmailsMeansNoSend(): void
    {
        $job = new CronJob();
        $job->setName('Segments');
        $job->setCommand('mautic:segments:update');
        $job->setFrequencyMinutes(15);
        $job->setLastRunStatus('error');

        $config = $this->createMock(Config::class);
        $config->method('isAdminFailureAlertsEnabled')->willReturn(true);
        $config->method('getFailureAlertEmails')->willReturn([]);

        /** @var UserModel&MockObject $userModel */
        $userModel = $this->createMock(UserModel::class);
        $userModel->expects($this->never())->method('sendMailToEmailAddresses');

        $translator = $this->createStub(TranslatorInterface::class);
        $em = $this->createStub(EntityManagerInterface::class);

        (new FailureAlertNotifier($config, $userModel, $translator, $em))->notifyJobOutcome($job);

        $this->assertFalse($job->isFailureAlertActive());
    }
}
