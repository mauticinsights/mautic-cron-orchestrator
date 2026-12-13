<?php

declare(strict_types=1);

namespace Mautic\IntegrationsBundle\Integration\Interfaces;

interface ConfigFormFeatureSettingsInterface
{
    public function getFeatureSettingsConfigFormName(): string;
}
