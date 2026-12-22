<?php

namespace App\Modules\Tools\Queue;

use App\Modules\Tools\Models\Backup;
use App\Modules\Tools\Models\Backups;
use App\Modules\Tools\Utils\Snapshots;
use Colibri\App;
use Colibri\Utils\ExtendedObject;
use Colibri\Utils\Logs\Logger;
use Throwable;

/**
 * Creates a system snapshot archive, manually or by a schedule
 * Payload: backup (schedule id or null), file (name template), host, user, scheduled
 * @class
 * @memberof App\Modules\Tools\Queue
 * @extends SnapshotJob
 */
class BackupJob extends SnapshotJob
{
    /**
     * Maximum attempts to create the snapshot
     * @var int
     * @protected
     * @static
     */
    protected static $maxAttempts = 3;

    /**
     * Delay between attempts in seconds
     * @const int
     * @public
     */
    public const RetryDelay = 60;

    /**
     * Registers a snapshot job in the queue
     * @public
     * @static
     * @param Backup|null $backup Schedule to run or null for a manual snapshot
     * @param string|null $host Domain of the user who receives the log
     * @param string|null $user Comet GUID of the user who receives the log
     * @param string|null $startDate Start date (Y-m-d H:i:s), now when null
     * @return bool
     */
    public static function Enqueue(?Backup $backup, ?string $host, ?string $user, ?string $startDate = null): bool
    {
        $job = self::Create(new ExtendedObject([
            'backup' => $backup?->id,
            'file' => $backup?->file,
            'host' => $host,
            'user' => $user,
            'scheduled' => $startDate !== null
        ]), self::Queue);
        return $job->Add($startDate);
    }

    /**
     * Comet action name used for this job's log
     * @public
     * @static
     * @param int|null $backupId Schedule id
     * @return string
     */
    public static function Action(?int $backupId): string
    {
        return 'backup-' . ($backupId ?: 'manual');
    }

    /**
     * Handles the job routine
     * @public
     * @param Logger $logger Queue logger
     * @return bool
     */
    public function Handle(Logger $logger): bool
    {
        App::$dataAccessPoints->ReopenAll();

        $backupId = (int) $this->payload->{'backup'} ?: null;
        $scheduled = (bool) $this->payload->{'scheduled'};
        $backup = $backupId ? Backups::LoadById($backupId) : null;

        if ($backupId && !$backup) {
            $logger->info('Backup schedule ' . $backupId . ' does not exist anymore');
            $this->Commit(['skipped' => true]);
            return true;
        }

        if ($scheduled && ($backup->status?->value ?? $backup->status) !== Backup::StatusStarted) {
            $logger->info('Backup schedule ' . $backupId . ' is paused');
            $this->Commit(['skipped' => true]);
            return true;
        }

        $this->streamLog($logger, self::Action($backupId));

        $this->_setRunning($backup, true);
        $success = false;
        $finished = true;
        try {
            $file = Snapshots::Create($logger, $this->payload->{'file'} ?: $backup?->file);
            $this->Commit(['file' => $file]);
            $success = true;
        } catch (Throwable $e) {
            $logger->error('Snapshot failed: ' . $e->getMessage());
            $isLast = $this->IsLastAttempt();
            $this->Fail($e, $isLast);
            if (!$isLast) {
                $finished = false;
                $logger->warning('The snapshot will be retried in ' . self::RetryDelay . ' seconds');
                $this->Rollback(self::RetryDelay);
            }
        } finally {
            $this->_setRunning($backup, false);
        }

        if ($finished && $scheduled && $backup) {
            $backup->Schedule();
        }

        $logger->info(self::CompleteMessage);
        return $success;
    }

    /**
     * Updates the running flag of a schedule
     * @private
     * @ignore
     * @param Backup|null $backup Schedule
     * @param bool $running Running state
     * @return void
     */
    private function _setRunning(?Backup $backup, bool $running): void
    {
        if (!$backup) {
            return;
        }
        try {
            $backup->running = $running;
            $backup->Save();
        } catch (Throwable $e) {
            // The running flag is informational only
        }
    }
}
