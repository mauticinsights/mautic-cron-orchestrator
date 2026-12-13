<?php

declare(strict_types=1);

namespace Mautic\PluginBundle\Entity;

class Integration
{
    /** @var array<string, mixed> */
    private array $featureSettings = [];

    private bool $isPublished = false;

    public function getIsPublished(): bool
    {
        return $this->isPublished;
    }

    public function setIsPublished(bool $published): void
    {
        $this->isPublished = $published;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFeatureSettings(): array
    {
        return $this->featureSettings;
    }

    /**
     * @param array<string, mixed> $featureSettings
     */
    public function setFeatureSettings(array $featureSettings): void
    {
        $this->featureSettings = $featureSettings;
    }
}
