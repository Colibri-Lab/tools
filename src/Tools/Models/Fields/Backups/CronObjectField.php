<?php

namespace App\Modules\Tools\Models\Fields\Backups;

use Colibri\Data\Storages\Fields\ObjectField;

# region Uses:
use App\Modules\Tools\Models\Fields\Backups\CronDayEnum;
use App\Modules\Tools\Models\Fields\Backups\CronDayofweekEnum;
use App\Modules\Tools\Models\Fields\Backups\CronHourEnum;
use App\Modules\Tools\Models\Fields\Backups\CronMinuteEnum;
use App\Modules\Tools\Models\Fields\Backups\CronMonthEnum;
use Colibri\Data\Storages\Fields\ValueField;
# endregion Uses;

/**
 * Cron job field
 * @class
 * @extends ObjectField
 * 
 * region Properties:
 * @property CronMinuteEnum|string|null $minute Минута
 * @property CronHourEnum|string|null $hour Час
 * @property CronDayEnum|string|null $day День
 * @property CronMonthEnum|string|null $month Месяц
 * @property CronDayofweekEnum|string|null $dayofweek День недели
 * endregion Properties;
 */
class CronObjectField extends ObjectField
{
    /**
     * Json schema for the cron job field
     * @public
     * @const
     * @var array
     */
    public const JsonSchema = [
        'type' => 'object',
        'required' => [
            # region SchemaRequired:

			# endregion SchemaRequired;
        ],
        'properties' => [
            # region SchemaProperties:
			'minute' => [ 'oneOf' => [ [ 'type' => 'null' ], CronMinuteEnum::JsonSchema ] ], 
			'hour' => [ 'oneOf' => [ [ 'type' => 'null' ], CronHourEnum::JsonSchema ] ], 
			'day' => [ 'oneOf' => [ [ 'type' => 'null' ], CronDayEnum::JsonSchema ] ], 
			'month' => [ 'oneOf' => [ [ 'type' => 'null' ], CronMonthEnum::JsonSchema ] ], 
			'dayofweek' => [ 'oneOf' => [ [ 'type' => 'null' ], CronDayofweekEnum::JsonSchema ] ], 
			# endregion SchemaProperties;
        ]
    ];
}
