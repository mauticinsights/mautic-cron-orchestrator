<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Service;

use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Mautic\UserBundle\Entity\User;
use Mautic\UserBundle\Entity\UserRepository;
use Mautic\UserBundle\Model\UserModel;
use MauticPlugin\MauticCronOrchestratorBundle\Entity\CronJob;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\Config;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\CronOrchestratorIntegration;
use MauticPlugin\MauticCronOrchestratorBundle\Repository\CronJobRepository;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Edge-triggered failure / recovery emails when Failure email alerts is enabled.
 * Custom recipients override; empty recipients → all published admin users.
 */
final readonly class FailureAlertNotifier
{
    public function __construct(
        private Config $config,
        private UserModel $userModel,
        private TranslatorInterface $translator,
        private EntityManagerInterface $em,
        private RouterInterface $router,
        private UserRepository $userRepository,
    ) {
    }

    public function notifyJobOutcome(CronJob $job): void
    {
        if (!$this->config->isAdminFailureAlertsEnabled()) {
            return;
        }

        $emails = $this->resolveRecipients();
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
                    '%link%' => $this->pluginSettingsLinkHtml(),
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
                    '%link%' => $this->pluginSettingsLinkHtml(),
                ]),
            );
            $job->setFailureAlertActive(false);
            $this->cronJobRepository()->save($job);
        }
    }

    /**
     * @return list<string>
     */
    private function resolveRecipients(): array
    {
        $configured = $this->config->getFailureAlertEmails();
        if ([] !== $configured) {
            return $configured;
        }

        $emails = [];
        foreach ($this->userRepository->getAllAdminUsers() as $user) {
            if (!$user instanceof User || !$user->isPublished()) {
                continue;
            }
            $email = $user->getEmail();
            if (\is_string($email) && '' !== $email) {
                $emails[] = $email;
            }
        }

        return array_values(array_unique($emails));
    }

    private function pluginSettingsLinkHtml(): string
    {
        $url = $this->router->generate(
            'mautic_integration_config',
            ['integration' => CronOrchestratorIntegration::NAME],
            UrlGeneratorInterface::ABSOLUTE_URL
        );
        $label = $this->translator->trans('mautic.cron.orchestrator.email.plugin_settings_link');

        return '<a href="'.htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'">'
            .htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            .'</a>';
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
