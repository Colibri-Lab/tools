<?php

namespace App\Modules\Tools\Models;

use Colibri\Data\Storages\Models\DataRow as BaseModelDataRow;
use App\Modules\Tools\Queue\BackupJob;
use App\Modules\Tools\Utils\Snapshots;
use Colibri\Queue\Manager;
use Colibri\Utils\ExtendedObject;
use Colibri\Utils\Logs\Logger;
# region Uses:
use App\Modules\Tools\Models\Fields\Backups\CronObjectField;
use App\Modules\Tools\Models\Fields\Backups\StatusEnum;
use Colibri\Data\Storages\Fields\DateTimeField;
use Colibri\Data\Storages\Fields\ObjectField;
use Colibri\Data\Storages\Fields\ValueField;
# endregion Uses;

/**
 * Representation of a row in the backup storage table
 * @class
 * @extends BaseModelDataRow
 * 
 * region Properties:
 * @property int $id ID of the row
 * @property DateTimeField $datecreated Creation date of the row
 * @property DateTimeField $datemodified Last modification date of the row
 * @property DateTimeField $datedeleted Deletion date of the row (if soft delete is enabled)
 * @property StatusEnum|string|null $status Статус
 * @property bool|null $running Запущено
 * @property string|null $name Наименование
 * @property CronObjectField|null $cron Запись в CRON
 * @property string|null $file Шаблон названия файла
 * endregion Properties;
 */
class Backup extends BaseModelDataRow
{

	/**
	 * Json schema for the backup object field
	 * @public
	 * @const
	 * @var array
	 */
	public const JsonSchema = [
		'type' => 'object',
		'required' => [
			'id',
			'datecreated',
			'datemodified',
			# region SchemaRequired:

			# endregion SchemaRequired;
		],
		'properties' => [
			'id' => ['type' => 'integer'],
			'datecreated' => ['type' => 'string', 'format' => 'db-date-time'],
			'datemodified' => ['type' => 'string', 'format' => 'db-date-time'],
			# region SchemaProperties:
			'status' => [ 'oneOf' => [ [ 'type' => 'null' ], StatusEnum::JsonSchema ] ], 
			'running' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => ['boolean','number'], 'enum' => [true, false, 0, 1],] ] ],
			'name' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', 'maxLength' => 255, ] ] ],
			'cron' => [  'oneOf' => [ CronObjectField::JsonSchema, [ 'type' => 'null'] ] ],
			'file' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', 'maxLength' => 255, ] ] ],
			# endregion SchemaProperties;
		]
	];

	# region Consts:
	/** 
     * Остановлено
     * @const string
     * @public
     */
	public const StatusPaused = 'paused';
	/** 
     * Включено
     * @const string
     * @public
     */
	public const StatusStarted = 'started';
	# endregion Consts;


	/**
	 * Creates a snapshot archive using this schedule's file name template
	 * @public
	 * @param Logger $logger Logger for progress messages
	 * @return string Archive file name
	 */
	public function Run(Logger $logger): string
	{
		return Snapshots::Create($logger, $this->file);
	}

	/**
	 * Recreates the queued scheduled job of this schedule according to its status and cron entry
	 * @public
	 * @return string|null Date of the next run or null when the schedule is not active
	 */
	public function Schedule(): ?string
	{
		$this->Unschedule();

		if ($this->status?->value !== self::StatusStarted) {
			return null;
		}

		$next = Snapshots::NextRun($this->cron);
		if (!$next) {
			return null;
		}

		$date = $next->format('Y-m-d H:i:s');
		BackupJob::Enqueue($this, null, null, $date);
		return $date;
	}

	/**
	 * Removes queued scheduled jobs of this schedule
	 * @public
	 * @return void
	 */
	public function Unschedule(): void
	{
		if (!$this->id) {
			return;
		}
		$jobs = Manager::Instance()->FindJobInQueue(
			BackupJob::Queue,
			BackupJob::class,
			ExtendedObject::class,
			['backup' => (int) $this->id, 'scheduled' => true]
		) ?? [];
		foreach ($jobs as $job) {
			$job->Delete();
		}
	}

	/**
	 * Returns the date of the next queued scheduled run
	 * @public
	 * @return string|null
	 */
	public function NextRunDate(): ?string
	{
		if (!$this->id) {
			return null;
		}
		$reader = Manager::Instance()->FindJobInQueue(
			BackupJob::Queue,
			BackupJob::class,
			ExtendedObject::class,
			['backup' => (int) $this->id, 'scheduled' => true]
		);
		if (!$reader) {
			return null;
		}
		$job = Manager::Instance()->GetJobById((int) $reader[0]->id);
		return $job ? ((string) $job->datestart ?: null) : null;
	}

}
