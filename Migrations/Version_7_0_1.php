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
            $table = $schema->getTable($this->concatPrefix($this->table));

            // Match existing camelCase columns on cron_job (frequencyMinutes, isEnabled, ...).
            return !$table->hasColumn('failureAlertActive');
        } catch (SchemaException) {
            return false;
        }
    }

    protected function up(): void
    {
        $table = $this->concatPrefix($this->table);

        // Older drafts may have created snake_case; rename instead of adding a second column.
        $this->addSql(sprintf(
            'ALTER TABLE `%1$s` ADD `failureAlertActive` TINYINT(1) NOT NULL DEFAULT 0',
            $table,
        ));
    }
}
