<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Service;

use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Mautic\UserBundle\Model\UserModel;
use MauticPlugin\MauticCronOrchestratorBundle\Entity\CronJob;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\Config;
use MauticPlugin\MauticCronOrchestratorBundle\Repository\CronJobRepository;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Sends edge-triggered failure / recovery emails to addresses from Features settings.
 */
final readonly class FailureAlertNotifier
{
    public function __construct(
        private Config $config,
        private UserModel $userModel,
        private TranslatorInterface $translator,
        private EntityManagerInterface $em,
    ) {
    }

    public function notifyJobOutcome(CronJob $job): void
    {
        if (!$this->config->isAdminFailureAlertsEnabled()) {
            return;
        }

        $emails = $this->config->getFailureAlertEmails();
        if ([] === $emails) {
            return;
        }

        $status = (string) $job->getLastRunStatus();
        $isFail = \in_array($status, ['error', 'timeout'], true);

        if ($isFail && !$job->isFailureAlertActive()) {
            $this->send(
                $emails,
                $this->translator->trans('mautic.cron.orchestrator.email.failure.subject', ['%name%' => $job->getName()]),
                $this->translator->trans('mautic.cron.orchestrator.email.failure.body', [
                    '%name%' => $job->getName(),
                    '%command%' => $job->getCommand(),
                    '%status%' => $status,
                    '%time%' => $job->getLastRunAt() instanceof DateTimeInterface ? $job->getLastRunAt()->format('Y-m-d H:i:s') : '-',
                ]),
            );
            $job->setFailureAlertActive(true);
            $this->cronJobRepository()->save($job);

            return;
        }

        if ('success' === $status && $job->isFailureAlertActive()) {
            $this->send(
                $emails,
                $this->translator->trans('mautic.cron.orchestrator.email.recovery.subject', ['%name%' => $job->getName()]),
                $this->translator->trans('mautic.cron.orchestrator.email.recovery.body', [
                    '%name%' => $job->getName(),
                    '%command%' => $job->getCommand(),
                    '%time%' => $job->getLastRunAt() instanceof DateTimeInterface ? $job->getLastRunAt()->format('Y-m-d H:i:s') : '-',
                ]),
            );
            $job->setFailureAlertActive(false);
            $this->cronJobRepository()->save($job);
        }
    }

    /**
     * @param list<string> $emails
     */
    private function send(array $emails, string $subject, string $body): void
    {
        $this->userModel->sendMailToEmailAddresses($emails, $subject, $body);
    }

    private function cronJobRepository(): CronJobRepository
    {
        $repo = $this->em->getRepository(CronJob::class);
        \assert($repo instanceof CronJobRepository);

        return $repo;
    }
}
