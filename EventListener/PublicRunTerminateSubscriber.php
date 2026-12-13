<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\EventListener;

use MauticPlugin\MauticCronOrchestratorBundle\Controller\PublicRunController;
use MauticPlugin\MauticCronOrchestratorBundle\Model\CronOrchestratorModel;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * After public HTTP run returns 202, finish the FastCGI response then run due jobs.
 */
final readonly class PublicRunTerminateSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private CronOrchestratorModel $orchestrator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::TERMINATE => ['onTerminate', 0],
        ];
    }

    public function onTerminate(TerminateEvent $event): void
    {
        if (!$event->getRequest()->attributes->get(PublicRunController::REQUEST_ATTR_RUN_AFTER_RESPONSE)) {
            return;
        }

        if (\function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        ignore_user_abort(true);
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');

        $this->orchestrator->runDueJobs();
    }
}
