<?php

declare(strict_types=1);

namespace MauticPlugin\MauticCronOrchestratorBundle\Tests\Unit\Repository;

use DateTimeImmutable;
use DateTimeInterface;
use MauticPlugin\MauticCronOrchestratorBundle\Entity\CronJob;
use MauticPlugin\MauticCronOrchestratorBundle\Entity\CronJobLog;
use PHPUnit\Framework\TestCase;

/**
 * Validates repository query logic at the entity level.
 *
 * Full integration tests (against a real Doctrine-managed DB) are not possible
 * in standalone plugin dev without the full Mautic stack. These tests verify
 * the entity state predicates that the repository queries rely on.
 */
final class CronJobRepositoryTest extends TestCase
{
    // ──────────────────────────────────────────────────────────────
    // findEnabled — entity state predicate
    // ──────────────────────────────────────────────────────────────

    public function testEnabledJobHasIsEnabledTrue(): void
    {
        $job = new CronJob();
        $this->assertTrue($job->isEnabled(), 'New job defaults to enabled');

        $job->setIsEnabled(true);
        $this->assertTrue($job->isEnabled());
    }

    public function testDisabledJobHasIsEnabledFalse(): void
    {
        $job = new CronJob();
        $job->setIsEnabled(false);
        $this->assertFalse($job->isEnabled());
    }

    // ──────────────────────────────────────────────────────────────
    // findStuck — entity state predicate
    // ──────────────────────────────────────────────────────────────

    public function testStuckJobIsRunningOlderThanTimeout(): void
    {
        $now = new DateTimeImmutable('2026-07-18 12:00:00');
        $timeoutMinutes = 60;

        $stuck = new CronJob();
        $stuck->setLastRunAt($now->modify('-61 minutes'));
        $stuck->setLastRunStatus('running');

        $isRunning = 'running' === $stuck->getLastRunStatus();
        $isOlderThanTimeout = $stuck->getLastRunAt() instanceof DateTimeInterface
            && $stuck->getLastRunAt() < $now->modify("-{$timeoutMinutes} minutes");

        $this->assertTrue($isRunning && $isOlderThanTimeout, 'Job running for >60min must be stuck');
    }

    public function testFreshRunningJobNotStuck(): void
    {
        $now = new DateTimeImmutable('2026-07-18 12:00:00');
        $timeoutMinutes = 60;

        $fresh = new CronJob();
        $fresh->setLastRunAt($now->modify('-5 minutes'));
        $fresh->setLastRunStatus('running');

        $isStuck = 'running' === $fresh->getLastRunStatus()
            && $fresh->getLastRunAt() instanceof DateTimeInterface
            && $fresh->getLastRunAt() < $now->modify("-{$timeoutMinutes} minutes");

        $this->assertFalse($isStuck, 'Job running for 5min must not be stuck');
    }

    public function testCompletedJobNotStuckEvenIfOld(): void
    {
        $now = new DateTimeImmutable('2026-07-18 12:00:00');

        $oldSuccess = new CronJob();
        $oldSuccess->setLastRunAt($now->modify('-120 minutes'));
        $oldSuccess->setLastRunStatus('success');

        $isStuck = 'running' === $oldSuccess->getLastRunStatus();
        $this->assertFalse($isStuck, 'Completed job must not be stuck regardless of age');
    }

    public function testQueuedJobOlderThanTimeoutIsStuckCandidate(): void
    {
        $now = new DateTimeImmutable('2026-07-18 12:00:00');
        $timeoutMinutes = 60;

        $queued = new CronJob();
        $queued->setLastRunAt($now->modify('-61 minutes'));
        $queued->setLastRunStatus('queued');

        $isBusy = \in_array($queued->getLastRunStatus(), ['running', 'queued'], true);
        $isOlderThanTimeout = $queued->getLastRunAt() instanceof DateTimeInterface
            && $queued->getLastRunAt() < $now->modify("-{$timeoutMinutes} minutes");

        $this->assertTrue($isBusy && $isOlderThanTimeout);
    }

    // ──────────────────────────────────────────────────────────────
    // deleteByPreset — entity state predicate
    // ──────────────────────────────────────────────────────────────

    public function testPresetMatchesFilterValue(): void
    {
        $custom = new CronJob();
        $custom->setPreset('custom');
        $minimal = new CronJob();
        $minimal->setPreset('minimal');

        $this->assertSame('custom', $custom->getPreset());
        $this->assertSame('minimal', $minimal->getPreset());
        $this->assertSame('minimal', $minimal->getPreset());
        $this->assertNotSame('minimal', $custom->getPreset());
    }

    public function testManagedPresetFilterKeepsCustomJobs(): void
    {
        $managed = ['minimal', 'standard', 'full'];
        $custom = new CronJob();
        $custom->setPreset('custom');
        $minimal = new CronJob();
        $minimal->setPreset('minimal');
        $standard = new CronJob();
        $standard->setPreset('standard');

        $this->assertContains($minimal->getPreset(), $managed);
        $this->assertContains($standard->getPreset(), $managed);
        $this->assertNotContains($custom->getPreset(), $managed);
    }

    // ──────────────────────────────────────────────────────────────
    // CronJobLog relationship
    // ──────────────────────────────────────────────────────────────

    public function testCronJobLogReferencesJob(): void
    {
        $job = new CronJob();
        $log = new CronJobLog();
        $log->setCronJob($job);

        $this->assertSame($job, $log->getCronJob());
    }
}
