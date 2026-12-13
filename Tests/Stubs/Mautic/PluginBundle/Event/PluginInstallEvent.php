<?php

declare(strict_types=1);

namespace Mautic\PluginBundle\Event;

use Doctrine\ORM\Mapping\ClassMetadata;
use Mautic\PluginBundle\Entity\Plugin;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Mirrors Mautic 7 PluginInstallEvent for standalone unit CI.
 */
class PluginInstallEvent extends Event
{
    /**
     * @param array<class-string, ClassMetadata>|null $metadata
     */
    public function __construct(
        private readonly Plugin $plugin,
        private readonly ?array $metadata = null,
        private readonly ?bool $installedSchema = null,
    ) {
    }

    public function getPlugin(): Plugin
    {
        return $this->plugin;
    }

    /**
     * @return array<class-string, ClassMetadata>|null
     */
    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function getInstalledSchema(): ?bool
    {
        return $this->installedSchema;
    }

    public function checkContext(string $pluginName): bool
    {
        return $pluginName === $this->plugin->getName();
    }
}
