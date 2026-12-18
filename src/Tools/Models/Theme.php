<?php

namespace App\Modules\Tools\Models;

# region Uses:
use App\Modules\Tools\Models\Fields\Themes\MixinsArrayField;
use App\Modules\Tools\Models\Fields\Themes\VarsArrayField;
use Colibri\Data\Storages\Fields\ArrayField;
use Colibri\Data\Storages\Fields\DateTimeField;
# endregion Uses;
use Colibri\Data\Storages\Models\DataRow as BaseModelDataRow;
use Colibri\App;
use Colibri\Common\VariableHelper;
use Colibri\IO\FileSystem\File;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Value\SassMap;
use ScssPhp\ScssPhp\Value\SassString;
use ScssPhp\ScssPhp\Value\Value;

/**
 * Representation of a row in the theme storage table
 * @class
 * @memberof App\Modules\Tools\Models
 * @extends BaseModelDataRow
 *
 * region Properties:
 * @property int $id ID of the row
 * @property DateTimeField $datecreated Creation date of the row
 * @property DateTimeField $datemodified Last modification date of the row
 * @property DateTimeField $datedeleted Deletion date of the row (if soft delete is enabled)
 * @property string|null $name Наименование
 * @property string|null $desc Описание темы
 * @property string|null $domain Ключ домена
 * @property bool|null $current Текущая
 * @property VarsArrayField|null $vars Переменные
 * @property MixinsArrayField|null $mixins Mixin-ы
 * endregion Properties;
 */
class Theme extends BaseModelDataRow
{
    /**
     * Cached theme token definitions.
     *
     * @var array<string, object>|null
     * @private
     * @ignore
     */
    private static ?array $_defaultVars = null;

    /**
     * Source path for the cached theme token definitions.
     *
     * @var string|null
     * @private
     * @ignore
     */
    private static ?string $_defaultVarsPath = null;

    /**
     * Modification time for the cached theme token definitions.
     *
     * @var int|null
     * @private
     * @ignore
     */
    private static ?int $_defaultVarsModified = null;

    /**
     * Json schema for the theme object field
     * @public
     * @const array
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
			'name' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', 'maxLength' => 255, ] ] ],
			'desc' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', 'maxLength' => 255, ] ] ],
			'domain' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => 'string', 'maxLength' => 255, ] ] ],
			'current' => [ 'oneOf' => [ [ 'type' => 'null'], ['type' => ['boolean','number'], 'enum' => [true, false, 0, 1],] ] ],
			'vars' => [  'oneOf' => [ VarsArrayField::JsonSchema, [ 'type' => 'null'] ] ],
			'mixins' => [  'oneOf' => [ MixinsArrayField::JsonSchema, [ 'type' => 'null'] ] ],
			# endregion SchemaProperties;
        ]
    ];

    # region Consts:

	# endregion Consts;

    /**
     * Reads the default Colibri.UI theme variables from the Sass registry.
     *
     * @return array<string, object> Default variable records indexed by name.
     * @public
     * @static
     */
    public static function GetDefaultVars(): array
    {
        $registryPath = App::$appRoot . 'vendor/colibri/ui/src/.0.tokens.scss';
        if (!is_file($registryPath)) {
            throw new \RuntimeException('The Colibri.UI theme variables registry does not exist.');
        }

        clearstatcache(true, $registryPath);
        $modified = filemtime($registryPath);
        if ($modified === false) {
            throw new \RuntimeException('Unable to inspect the Colibri.UI theme variables registry.');
        }

        if (
            self::$_defaultVars !== null
            && self::$_defaultVarsPath === $registryPath
            && self::$_defaultVarsModified === $modified
        ) {
            return self::$_defaultVars;
        }

        $source = file_get_contents($registryPath);
        if ($source === false) {
            throw new \RuntimeException('Unable to read the Colibri.UI theme variables registry.');
        }

        $registry = [];
        $compiler = new Compiler();
        $compiler->registerFunction(
            'colibri-theme-export',
            static function (array $arguments) use (&$registry): Value {
                if (!isset($arguments[0]) || !($arguments[0] instanceof SassMap)) {
                    throw new \UnexpectedValueException('The Colibri.UI theme variables registry must be a Sass map.');
                }

                $convert = static function (Value $value) use (&$convert): mixed {
                    if ($value instanceof SassString) {
                        return $value->getText();
                    }

                    if ($value instanceof SassMap) {
                        $items = [];
                        foreach ($value->getContents() as $key => $item) {
                            if (!($key instanceof SassString)) {
                                throw new \UnexpectedValueException('Theme variable registry keys must be strings.');
                            }
                            $items[$key->getText()] = $convert($item);
                        }
                        return $items;
                    }

                    return $value->toCssString();
                };

                $registry = $convert($arguments[0]);
                return new SassString('', true);
            },
            ['tokens']
        );
        $compiler->compileString($source . "\n\$token-export: colibri-theme-export(\$colibri-theme-tokens);\n");

        if (!is_array($registry)) {
            throw new \UnexpectedValueException('The Colibri.UI theme variables registry has an invalid format.');
        }

        $vars = [];
        foreach ($registry as $name => $token) {
            if (
                !is_array($token)
                || !isset($token['type'], $token['group'], $token['light'])
                || !is_string($token['type'])
                || !is_string($token['group'])
                || !is_string($token['light'])
            ) {
                throw new \UnexpectedValueException(sprintf('Theme variable "%s" has invalid registry data.', $name));
            }

            $dark = $token['dark'] ?? $token['light'];
            if (!is_string($dark)) {
                throw new \UnexpectedValueException(sprintf('Theme variable "%s" has an invalid dark value.', $name));
            }

            $vars[$name] = (object) [
                'name' => $name,
                'type' => $token['type'],
                'group' => $token['group'],
                'light' => $token['light'],
                'dark' => $dark,
                'value' => null
            ];
        }

        self::$_defaultVars = $vars;
        self::$_defaultVarsPath = $registryPath;
        self::$_defaultVarsModified = $modified;

        return $vars;
    }

    /**
     * Adds default variables that are not already present in the theme.
     *
     * @return int Number of variables added.
     * @public
     */
    public function AddMissingVars(): int
    {
        $defaults = self::GetDefaultVars();
        $vars = [];
        $existingNames = [];

        foreach ($this->vars ?? [] as $var) {
            if (!is_object($var)) {
                throw new \UnexpectedValueException('A theme variable must be an object.');
            }

            $name = $var->name ?? null;
            if (!is_string($name) || $name === '') {
                throw new \UnexpectedValueException('A theme variable must have a name.');
            }

            $vars[] = self::_normalizeVariable($var, (array) ($defaults[$name] ?? []));
            $existingNames[$name] = true;
        }

        $added = 0;
        foreach ($defaults as $name => $var) {
            if (isset($existingNames[$name])) {
                continue;
            }

            $vars[] = $var;
            $existingNames[$name] = true;
            $added++;
        }

        $this->vars = $vars;
        return $added;
    }

    /**
     * Migrates legacy variable values to the light and dark fields.
     *
     * @return bool Whether any legacy variable was changed.
     * @public
     */
    public function MigrateLegacyVars(): bool
    {
        $defaults = self::GetDefaultVars();
        $vars = [];
        $changed = false;

        foreach ($this->vars ?? [] as $var) {
            if (!is_object($var)) {
                throw new \UnexpectedValueException('A theme variable must be an object.');
            }

            $name = $var->name ?? null;
            if (!is_string($name) || $name === '') {
                throw new \UnexpectedValueException('A theme variable must have a name.');
            }

            $normalized = self::_normalizeVariable($var, (array) ($defaults[$name] ?? []));
            foreach (['name', 'type', 'group', 'light', 'dark', 'value'] as $property) {
                if (($var->{$property} ?? null) !== $normalized->{$property}) {
                    $changed = true;
                    break;
                }
            }
            $vars[] = $normalized;
        }

        if ($changed) {
            $this->vars = $vars;
        }

        return $changed;
    }

    /**
     * Generates a SCSS file for the theme, caching it if it already exists and is up to date
     * @return string path to the generated SCSS file
     * @public
     */
    public function Generate(): string
    {
        $cachePath = 'res/themes/';
        $cacheName = $this->domain . '.' . $this->name . '.scss';
        $filePath = App::$webRoot . $cachePath . $cacheName;
        $formatMarker = '/* colibri-theme-format: 3 */';

        $file = new File($filePath);
        if (File::Exists($filePath)) {
            $cachedContent = file_get_contents($filePath);
            if (
                $cachedContent !== false
                && str_contains($cachedContent, $formatMarker)
                && $file->attributes->modified >= $this->datemodified->getTimestamp()
            ) {
                return $filePath;
            }
        }

        $fileData = [];
        $fileData[] = $formatMarker;
        $fileData[] = '$theme: "'.$this->domain . '-' . $this->name.'";';
        foreach($this->mixins as $mixin) {
            $params = [];
            foreach($mixin->params as $param) {
                $params[] = $param->name;
            }
            $fileData[] = '@mixin '.$mixin->name.(!empty($params) ?
                '('.implode(', ', $params).')' : '').'{'."\n".$mixin->value."\n".'}';
        }

        $lightDeclarations = [];
        $darkDeclarations = [];
        foreach ($this->vars ?? [] as $var) {
            $name = $var->name ?? null;
            if (!is_string($name) || $name === '') {
                throw new \UnexpectedValueException('A theme variable must have a name.');
            }

            $lightValue = $var->light ?? $var->value;
            if ($lightValue === null) {
                continue;
            }

            $darkValue = $var->dark ?? $lightValue;
            $fileData[] = '$' . $name . ': ' . $lightValue . ';';
            $lightDeclarations[] = '--' . $name . ': ' . $lightValue . ';';
            $darkDeclarations[] = '--' . $name . ': ' . $darkValue . ';';
        }

        if ($lightDeclarations) {
            $fileData[] = ':root,' . "\n" . 'body {' . "\n" . implode("\n", $lightDeclarations) . "\n}";
            $fileData[] = 'body.prefer-dark {' . "\n" . implode("\n", $darkDeclarations) . "\n}";
        }

        File::Write($filePath, implode("\n", $fileData));
        return $filePath;
    }

    /**
     * Imports theme data from an object, setting variables and mixins accordingly
     * @param object $themeData The theme data object containing vars and mixins
     * @return \Colibri\Data\SqlClient\QueryInfo|bool result of the save operation
     * @public
     */
    public function Import(object $themeData): \Colibri\Data\SqlClient\QueryInfo|bool
    {

        $vars = [];
        foreach($themeData as $key => $data) {
            if($key === 'mixins') {
                $mixins = [];
                foreach($data as $mixinName => $mixinData) {
                    $mixins[] = (object)['name' => $mixinName, 'value' => VariableHelper::ToString($mixinData, ';'."\n", ': ', false), 'params' => []];
                }
                $this->mixins = $mixins;
            } elseif($key === 'vars') {
                foreach($data as $varKey => $var) {
                    if (is_object($var) || is_array($var)) {
                        $variable = (object) $var;
                        $name = $variable->name ?? $varKey;
                        $light = $variable->light ?? $variable->value ?? null;
                        $dark = $variable->dark ?? $light;
                        $type = $variable->type ?? null;
                        $group = $variable->group ?? 'custom';
                    } else {
                        if (!is_scalar($var)) {
                            throw new \InvalidArgumentException(sprintf('Imported theme variable "%s" must have a scalar value.', $varKey));
                        }
                        $name = $varKey;
                        $light = (string) $var;
                        $dark = $light;
                        $type = null;
                        $group = 'custom';
                    }

                    if (!is_string($name) || !is_scalar($light) || !is_scalar($dark)) {
                        throw new \InvalidArgumentException(sprintf('Imported theme variable "%s" has invalid data.', $varKey));
                    }

                    $light = (string) $light;
                    $dark = (string) $dark;
                    if ($type === null) {
                        $type = str_contains($light, '#') || str_contains($light, 'rgb') ? 'color' : 'value';
                    }
                    if (is_object($type) && isset($type->value)) {
                        $type = $type->value;
                    }

                    $vars[] = (object) [
                        'name' => $name,
                        'type' => $type,
                        'group' => is_string($group) ? $group : 'custom',
                        'light' => $light,
                        'dark' => $dark,
                        'value' => null
                    ];
                }
            }
        }

        $this->vars = $vars;
        $this->AddMissingVars();
        return $this->Save();

    }

    /**
     * Normalizes a theme variable and converts any legacy value field.
     *
     * @param object $variable Theme variable to normalize.
     * @param array $default Default metadata for a registered variable.
     * @return object Normalized theme variable.
     * @private
     * @ignore
     * @static
     */
    private static function _normalizeVariable(object $variable, array $default = []): object
    {
        $legacyValue = $variable->value ?? null;
        if (is_array($legacyValue) && array_key_exists('value', $legacyValue)) {
            $legacyValue = $legacyValue['value'];
        } elseif (is_object($legacyValue) && isset($legacyValue->value)) {
            $legacyValue = $legacyValue->value;
        }

        $lightValue = $variable->light ?? $legacyValue ?? $default['light'] ?? '';
        if (is_array($lightValue) && array_key_exists('value', $lightValue)) {
            $lightValue = $lightValue['value'];
        } elseif (is_object($lightValue) && isset($lightValue->value)) {
            $lightValue = $lightValue->value;
        }

        $darkValue = $variable->dark ?? $lightValue;
        if (is_array($darkValue) && array_key_exists('value', $darkValue)) {
            $darkValue = $darkValue['value'];
        } elseif (is_object($darkValue) && isset($darkValue->value)) {
            $darkValue = $darkValue->value;
        }

        $type = $variable->type ?? $default['type'] ?? 'value';
        if (is_object($type) && isset($type->value)) {
            $type = $type->value;
        }

        return (object) [
            'name' => $variable->name,
            'type' => $type,
            'group' => $variable->group ?? $default['group'] ?? 'custom',
            'light' => is_scalar($lightValue) ? (string) $lightValue : '',
            'dark' => is_scalar($darkValue) ? (string) $darkValue : '',
            'value' => null
        ];
    }

}
