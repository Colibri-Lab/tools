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
 * Restores the system from a snapshot archive after taking a safety snapshot
 * Payload: name (archive file name), host, user
 * @class
 * @memberof App\Modules\Tools\Queue
 * @extends SnapshotJob
 */
class RestoreJob extends SnapshotJob
{
    /**
     * Restoring is never retried automatically
     * @var int
     * @protected
     * @static
     */
    protected static $maxAttempts = 0;

    /**
     * Comet action name used for the restore log
     * @const string
     * @public
     */
    public const Action = 'backup-restore';

    /**
     * Name template of the safety snapshot taken before restoring
     * @const string
     * @public
     */
    public const SafetyTemplate = 'before-restore-[[date]]';

    /**
     * Registers a restore job in the queue
     * @public
     * @static
     * @param string $name Archive file name
     * @param string|null $host Domain of the user who receives the log
     * @param string|null $user Comet GUID of the user who receives the log
     * @return bool
     */
    public static function Enqueue(string $name, ?string $host, ?string $user): bool
    {
        $job = self::Create(new ExtendedObject([
            'name' => $name,
            'host' => $host,
            'user' => $user
        ]), self::Queue);
        return $job->Add();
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
        $this->streamLog($logger, self::Action);

        $success = false;
        try {
            $name = (string) $this->payload->{'name'};
            Snapshots::Resolve($name);

            $logger->info('Creating a safety snapshot of the current state');
            $safety = Snapshots::Create($logger, self::SafetyTemplate);

            Snapshots::Restore($logger, $name);
            App::$dataAccessPoints->ReopenAll();

            $this->_resetSchedules($logger);

            $this->Commit(['restored' => $name, 'safety' => $safety]);
            $success = true;
        } catch (Throwable $e) {
            $logger->error('Restore failed: ' . $e->getMessage());
            $this->Fail($e, true);
        }

        $logger->info(self::CompleteMessage);
        return $success;
    }

    /**
     * Resets running flags and recreates scheduled jobs from the restored schedules
     * @private
     * @ignore
     * @param Logger $logger Queue logger
     * @return void
     */
    private function _resetSchedules(Logger $logger): void
    {
        foreach (Backups::LoadAll() as $backup) {
            /** @var Backup $backup */
            try {
                if ($backup->running) {
                    $backup->running = false;
                    $backup->Save();
                }
                $backup->Schedule();
            } catch (Throwable $e) {
                $logger->warning('Schedule ' . $backup->id . ' was not restored: ' . $e->getMessage());
            }
        }
    }
}
