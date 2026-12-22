<?php

namespace App\Modules\Tools\Models;

use Colibri\Data\DataAccessPoint;
use Colibri\Data\SqlClient\IDataReader;
use Colibri\Data\Storages\Storages;
use Colibri\Data\Storages\Storage;
use Colibri\Utils\Logs\Logger;
use Colibri\Data\Storages\Models\DataTable as BaseModelDataTable;
use App\Modules\Tools\Models\Theme;
use Colibri\App;

/**
 * Representation of the themes storage table
 * @class
 * @extends BaseModelDataTable
 * 
 * @method Theme[] getIterator()
 * @method Theme _createDataRowObject()
 * @method Theme _read()
 * @method Theme offsetGet(mixed $offset)
 * 
 */
class Themes extends BaseModelDataTable
{

    /**
     * Constructor
     * @param DataAccessPoint $point access point
     * @param IDataReader|null $reader reader
     * @param string|\Closure $returnAs return as class
     * @param Storage|null $storage storage
     * @return void 
     * @public
     */
    public function __construct(DataAccessPoint $point, IDataReader $reader = null, string $returnAs = 'Theme', Storage|null $storage = null)
    {
        parent::__construct($point, $reader, $returnAs, $storage);
    }


    /**
     * Creates a model by storage name
     * @param int $page page
     * @param int $pagesize page size
     * @param string $filter filter string
     * @param string $order sort order
     * @param array $params query parameters
     * @return Themes
     * @public
     * @static
     */
    public static function LoadByFilter(int $page = -1, int $pagesize = 20, ?string $filter = null, ?string $order = null, array $params = [], bool $calculateAffected = true): ? Themes
    {
        $storage = Storages::Instance()->Load('themes', 'tools');
        return parent::_loadByFilter($storage, $page, $pagesize, $filter, $order, $params, $calculateAffected);
    }

    /**
     * Create table by any filters
     * @param int $page page
     * @param int $pagesize page size
     * @param ?array $filtersArray filters array|object
     * @param string $sortField sort field
     * @param string $sortOrder sort order, default asc
     * @return ?Themes
     * @public
     * @static
     */
    public static function LoadBy(
        int $page = -1, 
        int $pagesize = 20, 
        ?string $searchTerm = null,
        ?array $filtersArray = null,
        ?string $sortField = null,
        string $sortOrder = 'asc'
    ) : ?Themes
    {
        $storage = Storages::Instance()->Load('themes', 'tools');
        [$filter, $order, $params] = $storage->accessPoint->ProcessFilters($storage, $searchTerm, $filtersArray, $sortField, $sortOrder);
        return parent::_loadByFilter($storage, $page, $pagesize, $filter, $order, $params);
    }

    /**
     * Loads without filter
     * @param int $page page
     * @param int $pagesize page size
     * @return Themes
     * @public
     * @static
     */
    public static function LoadAll(int $page = -1, int $pagesize = 20, bool $calculateAffected = false): ? Themes
    {
        return self::LoadByFilter($page, $pagesize, null, null, [], $calculateAffected);
    }

    /**
     * Loads all themes for a specific domain
     * @param string $domain The domain to filter themes by
     * @return Themes|null Returns a Themes object containing all themes for the specified domain, or null if none found
     * @public
     * @static
     */
    public static function LoadByDomain(string $domain): ? Themes
    {
        return self::LoadByFilter(1, 1000, '{domain}=[[domain:string]]', null, ['domain' => $domain], false);
    }

    /**
     * Returns the model by ID
     * @param int $id ID of the row
     * @return Theme|null
     * @public
     * @static
     */
    public static function LoadById(int $id): Theme|null
    {
        $table = self::LoadByFilter(1, 1, '{id}=[[id:integer]]', null, ['id' => $id], false);
        return $table && $table->Count() > 0 ? $table->First() : null;
    }

    /**
     * Returns the selected theme of the domain, or its current theme when none is selected
     * or the selected theme does not exist
     * @param string $domain The domain to get the current theme for
     * @param string|null $selectedTheme Name of the theme to load instead of the current one
     * @param bool $useCookie Whether the "theme" cookie overrides the selected theme name
     * @return Theme|null
     * @public
     * @static
     */
    public static function LoadCurrent(string $domain, ?string $selectedTheme = null, bool $useCookie = false): Theme|null
    {
        if ($useCookie) {
            $selectedTheme = App::$request->cookie->{'theme'} ?? $selectedTheme;
        }
        $filter = '{domain}=[[domain:string]]';
        $params = ['domain' => $domain];
        if ($selectedTheme) {
            $table = self::LoadByFilter(1, 1, $filter . ' and {name}=[[name:string]]', null, $params + ['name' => $selectedTheme], false);
            if ($table && $table->Count() > 0) {
                return $table->First();
            }
            // The selected theme may no longer exist (for example, light and dark themes were merged
            // into one theme with dark values): fall back to the current theme of the domain.
        }
        $table = self::LoadByFilter(1, 1, $filter . ' and {current}=1', null, $params, false);
        return $table && $table->Count() > 0 ? $table->First() : null;
    }

    /**
     * Creates an empty theme model
     * @return Theme
     * @public
     * @static
     */
    public static function LoadEmpty(): Theme
    {
        $table = self::LoadByFilter(-1, 20, 'false', null, [], false);
        return $table->CreateEmptyRow();
    }

    /**
     * Deletes all rows by a list of IDs
     * @param int[] $ids IDs of the rows
     * @return bool
     * @public
     * @static
     */
    public static function DeleteAllByIds(array $ids): bool
    {
        return self::DeleteAllByFilter('{id} in (' . implode(',', $ids) . ')');
    }

    /**
     * Deletes all rows by a filter
     * @param string $filter Filter, allows the use of elements like {field}
     * @return bool
     * @public
     * @static
     */
    public static function DeleteAllByFilter(string $filter): bool
    {
        $storage = Storages::Instance()->Load('themes', 'tools');
        return self::DeleteByFilter($storage, $filter);
    }

    /**
     * Migrates legacy theme variables and adds newly registered defaults.
     *
     * @param Logger|null $logger Logger for logging
     * @return bool Whether all themes were migrated successfully.
     * @public
     * @static
     */
    public static function DataMigrate(? Logger $logger = null): bool
    {
        $themes = self::LoadAll();
        if ($themes === null) {
            $logger?->error('Unable to load themes for theme variable migration.');
            return false;
        }

        foreach ($themes as $theme) {
            $changed = $theme->MigrateLegacyVars();
            $added = $theme->AddMissingVars();
            if (!$changed && $added === 0) {
                continue;
            }

            $result = $theme->Save(true);
            if ($result !== true) {
                $error = is_object($result) && isset($result->error)
                    ? (string) $result->error
                    : 'Save returned an unsuccessful result.';
                $logger?->error(sprintf(
                    'Unable to migrate variables for theme "%s": %s',
                    $theme->name,
                    $error
                ));
                return false;
            }
        }

        return true;
    }

}