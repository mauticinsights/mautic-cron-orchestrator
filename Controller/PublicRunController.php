<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Controller;

use Mautic\CoreBundle\Controller\CommonController;
use MauticPlugin\MauticCronOrchestratorBundle\Integration\Config;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public HTTP trigger for runDueJobs (same as mautic:cron:run without --job).
 * Responds 202 immediately; work runs on kernel.terminate.
 */
class PublicRunController extends CommonController
{
    public const REQUEST_ATTR_RUN_AFTER_RESPONSE = '_cron_orchestrator_run_after_response';

    public function runAction(Request $request, Config $config, string $token): Response
    {
        if (!$config->isPublished()) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        $expected = $config->getHttpRunToken();
        if (null === $expected || !hash_equals($expected, $token)) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        $request->attributes->set(self::REQUEST_ATTR_RUN_AFTER_RESPONSE, true);

        return new JsonResponse(['status' => 'accepted'], Response::HTTP_ACCEPTED, [
            'Connection' => 'close',
        ]);
    }
}
