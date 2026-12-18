<?php

namespace App\Modules\Tools\Models\Fields\Themes;

use Colibri\Data\Storages\Fields\ObjectField;

# region Uses:
use App\Modules\Tools\Models\Fields\Themes\VarsTypeEnum;
use Colibri\Data\Storages\Fields\ValueField;
# endregion Uses;

/**
 * Represents a theme variable.
 *
 * @class
 * @memberof App\Modules\Tools\Models\Fields\Themes
 * @extends ObjectField
 * @property string|null $name Variable name.
 * @property ValueField|string|null $type Variable type.
 * @property string|null $group Variable group.
 * @property string|null $light Light-mode value.
 * @property string|null $dark Dark-mode value.
 * @property string|null $value Legacy variable value.
 */
class VarsObjectField extends ObjectField
{
    /**
     * Json schema for the vars object field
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
			'name' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', 'maxLength' => 255, ] ] ],
			'group' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', 'maxLength' => 255, ] ] ],
			'type' => [ 'oneOf' => [ [ 'type' => 'null' ], VarsTypeEnum::JsonSchema ] ],
			'light' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', ] ] ],
			'dark' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', ] ] ],
			'value' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', ] ] ],
			# endregion SchemaProperties;
        ]
    ];
}
