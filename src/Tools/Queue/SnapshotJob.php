<?php

namespace App\Modules\Tools\Queue;

use App\Modules\Tools\Module;
use Colibri\Events\EventsContainer;
use Colibri\Queue\Job;
use Colibri\Utils\Logs\Logger;
use Throwable;

/**
 * Base job for snapshot operations: streams the job log to the user who started it
 * @class
 * @memberof App\Modules\Tools\Queue
 * @extends Job
 * @abstract
 */
abstract class SnapshotJob extends Job
{
    /**
     * Queue name used by snapshot jobs
     * @const string
     * @public
     */
    public const Queue = 'tools-backups';

    /**
     * Marker message that tells the client the operation is finished
     * @const string
     * @public
     */
    public const CompleteMessage = '--complete--';

    /**
     * Sends every log record to the user over Comet when the job has a user and a host
     * @protected
     * @param Logger $logger Job logger
     * @param string $action Comet action name
     * @return void
     */
    protected function streamLog(Logger $logger, string $action): void
    {
        $host = $this->payload->{'host'};
        $user = $this->payload->{'user'};
        if (!$host || !$user) {
            return;
        }

        $comet = Module::Instance()->GetCometClient();
        $logger->HandleEvent(EventsContainer::LogWriten, function ($event, $args) use ($comet, $host, $user, $action) {
            try {
                $comet->SendToUser($host, $user, $action, (object) [
                    'level' => $args->type,
                    'message' => $args->message,
                    'context' => $args->context
                ], false);
            } catch (Throwable $e) {
                // Delivery of progress messages is best effort
            }
        });
    }
}
