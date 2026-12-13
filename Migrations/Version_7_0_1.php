<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\SchemaException;
use Mautic\IntegrationsBundle\Migration\AbstractMigration;

final class Version_7_0_1 extends AbstractMigration
{
    private string $table = 'cron_job';

    protected function isApplicable(Schema $schema): bool
    {
        try {
            return !$schema->getTable($this->concatPrefix($this->table))->hasColumn('failure_alert_active');
        } catch (SchemaException) {
            return false;
        }
    }

    protected function up(): void
    {
        $this->addSql(sprintf(
            'ALTER TABLE `%s` ADD `failure_alert_active` TINYINT(1) NOT NULL DEFAULT 0',
            $this->concatPrefix($this->table),
        ));
    }
}
