<?php

namespace App\Modules\Tools\Utils;

use Colibri\App;
use Colibri\IO\FileSystem\Directory;
use Colibri\IO\FileSystem\File;
use Colibri\Utils\Logs\Logger;
use DateTime;
use InvalidArgumentException;
use RuntimeException;

/**
 * System snapshot archives: creation, listing, restoring and schedule calculation
 * @class
 * @memberof App\Modules\Tools\Utils
 * @extends Object
 */
class Snapshots
{
    /**
     * Archive file extension
     * @const string
     * @public
     */
    public const Extension = '.tar.gz';

    /**
     * Allowed archive file name pattern
     * @const string
     * @public
     */
    public const NamePattern = '/^[\w.\-]+\.tar\.gz$/';

    /**
     * Default archive name template
     * @const string
     * @public
     */
    public const DefaultTemplate = 'snapshot-[[date]]';

    /**
     * Manifest file name inside the archive
     * @const string
     * @public
     */
    public const Manifest = 'manifest.json';

    /**
     * Returns the absolute path to the archives directory, creating it when absent
     * @public
     * @static
     * @return string
     */
    public static function Path(): string
    {
        $path = App::$appRoot . App::$config->Query('runtime', 'runtime/')->GetValue() . 'backups/';
        if (!Directory::Exists($path)) {
            Directory::Create($path, true, '777');
        }
        return $path;
    }

    /**
     * Returns the list of archives sorted from newest to oldest
     * @public
     * @static
     * @return array
     */
    public static function List(): array
    {
        $ret = [];
        foreach (glob(self::Path() . '*' . self::Extension) ?: [] as $file) {
            $name = basename($file);
            if (!preg_match(self::NamePattern, $name)) {
                continue;
            }
            $ret[] = [
                'name' => $name,
                'size' => filesize($file),
                'date' => date('Y-m-d H:i:s', filemtime($file))
            ];
        }
        usort($ret, fn ($a, $b) => strcmp($b['date'], $a['date']) ?: strcmp($b['name'], $a['name']));
        return $ret;
    }

    /**
     * Validates an archive name and returns its absolute path
     * @public
     * @static
     * @param string|null $name Archive file name
     * @throws InvalidArgumentException When the name is invalid or the file does not exist
     * @return string
     */
    public static function Resolve(?string $name): string
    {
        $name = (string) $name;
        if (!preg_match(self::NamePattern, $name) || basename($name) !== $name) {
            throw new InvalidArgumentException('Invalid archive name', 400);
        }
        $path = realpath(self::Path() . $name);
        if (!$path || !is_file($path) || dirname($path) . '/' !== realpath(self::Path()) . '/') {
            throw new InvalidArgumentException('Archive not found', 404);
        }
        return $path;
    }

    /**
     * Deletes an archive
     * @public
     * @static
     * @param string|null $name Archive file name
     * @return void
     */
    public static function Delete(?string $name): void
    {
        File::Delete(self::Resolve($name));
    }

    /**
     * Creates a snapshot archive and returns its file name
     * @public
     * @static
     * @param Logger $logger Logger for progress messages
     * @param string|null $template Archive name template, [[date]] is replaced by the current date, [[index]] by the archive number
     * @throws RuntimeException When a database dump or archiving fails
     * @return string
     */
    public static function Create(Logger $logger, ?string $template = null): string
    {
        $runtimePath = self::Path();
        $name = str_replace(
            ['[[date]]', '[[index]]'],
            [date('Y-m-d-H-i-s'), (string)(count(self::List()) + 1)],
            $template ?: self::DefaultTemplate
        );
        $name = trim(preg_replace('/[^\w.\-]+/', '-', $name), '-.') ?: 'snapshot-' . date('Y-m-d-H-i-s');
        while (File::Exists($runtimePath . $name . self::Extension)) {
            $name .= '-' . substr(md5(microtime()), 0, 4);
        }

        $workPath = $runtimePath . $name . '/';
        if (Directory::Exists($workPath)) {
            self::_remove($workPath);
        }
        Directory::Create($workPath, true, '777');

        try {
            $logger->info('Starting snapshot ' . $name);

            $logger->info('Copying configuration, resources and composer files');
            self::_copy(App::$appRoot . 'config/', $workPath . 'config/');
            self::_copy(App::$webRoot . 'res/', $workPath . 'web/res/');
            foreach (['composer.json', 'composer.lock'] as $composerFile) {
                if (File::Exists(App::$appRoot . $composerFile)) {
                    self::_copy(App::$appRoot . $composerFile, $workPath . $composerFile);
                }
            }
            foreach (App::$moduleManager->list as $module) {
                if (method_exists($module, 'Backup')) {
                    $logger->debug('Exporting module ' . get_class($module));
                    $module->Backup($logger, $workPath);
                }
            }

            $databases = self::_dumpDatabases($logger, $workPath . 'databases/');

            File::Write($workPath . self::Manifest, json_encode([
                'version' => 1,
                'created' => date('Y-m-d H:i:s'),
                'host' => gethostname(),
                'databases' => $databases
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), true, '666');

            $logger->info('Compressing archive');
            exec(
                'tar -czf ' . escapeshellarg($runtimePath . $name . self::Extension) .
                ' -C ' . escapeshellarg($runtimePath) . ' ' . escapeshellarg($name) . ' 2>&1',
                $output,
                $code
            );
            if ($code !== 0) {
                File::Exists($runtimePath . $name . self::Extension) && File::Delete($runtimePath . $name . self::Extension);
                throw new RuntimeException('Archiving failed: ' . implode(' ', $output));
            }
        } finally {
            self::_remove($workPath);
        }

        $logger->info('Snapshot ' . $name . self::Extension . ' created');
        return $name . self::Extension;
    }

    /**
     * Restores databases and resources from an archive
     * @public
     * @static
     * @param Logger $logger Logger for progress messages
     * @param string $name Archive file name
     * @throws RuntimeException When the archive cannot be extracted or a database import fails
     * @return void
     */
    public static function Restore(Logger $logger, string $name): void
    {
        $archive = self::Resolve($name);
        $workPath = self::Path() . '.restore-' . md5(microtime()) . '/';
        Directory::Create($workPath, true, '777');

        try {
            $logger->info('Extracting ' . $name);
            exec('tar -xzf ' . escapeshellarg($archive) . ' -C ' . escapeshellarg($workPath) . ' 2>&1', $output, $code);
            if ($code !== 0) {
                throw new RuntimeException('Extraction failed: ' . implode(' ', $output));
            }

            $root = glob($workPath . '*', GLOB_ONLYDIR)[0] ?? null;
            if (!$root || !File::Exists($root . '/' . self::Manifest)) {
                throw new RuntimeException('Archive has no manifest: it was created by an older version and cannot be restored automatically');
            }
            $root .= '/';
            $manifest = json_decode(File::Read($root . self::Manifest));

            $current = [];
            foreach (self::_databases($logger) as $database) {
                $current[$database->database] = $database;
            }

            foreach ($manifest->databases ?? [] as $dump) {
                $target = $current[$dump->database] ?? null;
                if (!$target) {
                    $logger->warning('Database ' . $dump->database . ' is not configured anymore, skipped');
                    continue;
                }
                $file = $root . $dump->file;
                if (!File::Exists($file)) {
                    throw new RuntimeException('Dump ' . $dump->file . ' is missing in the archive');
                }
                $logger->info('Importing database ' . $dump->database);
                self::_runWithCredentials(
                    $target,
                    fn (string $defaults) => 'mysql --defaults-extra-file=' . escapeshellarg($defaults) . ' ' .
                        escapeshellarg($target->database) . ' < ' . escapeshellarg($file) . ' 2>&1'
                );
            }

            if (Directory::Exists($root . 'web/res/')) {
                $logger->info('Restoring web resources');
                self::_copy($root . 'web/res/', App::$webRoot . 'res/');
            }

            $logger->notice('Configuration and composer files are kept in the archive only and are not restored automatically');
        } finally {
            self::_remove($workPath);
        }

        $logger->info('Restore of ' . $name . ' complete');
    }

    /**
     * Calculates the next run date of a cron schedule
     * @public
     * @static
     * @param object|null $cron Cron fields minute, hour, day, month, dayofweek ('*' or a number)
     * @param DateTime|null $from Date to calculate from, the current time by default
     * @return DateTime|null
     */
    public static function NextRun(?object $cron, ?DateTime $from = null): ?DateTime
    {
        if (!$cron) {
            return null;
        }

        $fields = [];
        foreach (['minute', 'hour', 'day', 'month', 'dayofweek'] as $key) {
            $value = $cron->$key ?? null;
            if (is_object($value)) {
                $value = $value->value ?? null;
            }
            if ($value === null || $value === '' || $value === '*') {
                $fields[$key] = null;
            } else {
                $fields[$key] = (int) $value;
            }
        }

        $start = $from ? clone $from : new DateTime('now');
        $start->setTime((int) $start->format('H'), (int) $start->format('i'))->modify('+1 minute');

        $day = (clone $start)->setTime(0, 0);
        for ($i = 0; $i < 400; $i++, $day->modify('+1 day')) {
            if ($fields['month'] !== null && (int) $day->format('n') !== $fields['month']) {
                continue;
            }
            $dayMatches = $fields['day'] === null || (int) $day->format('j') === $fields['day'];
            $dowMatches = $fields['dayofweek'] === null || (int) $day->format('w') === $fields['dayofweek'];
            if ($fields['day'] !== null && $fields['dayofweek'] !== null) {
                $matches = $dayMatches || $dowMatches;
            } else {
                $matches = $dayMatches && $dowMatches;
            }
            if (!$matches) {
                continue;
            }

            $hours = $fields['hour'] !== null ? [$fields['hour']] : range(0, 23);
            $minutes = $fields['minute'] !== null ? [$fields['minute']] : range(0, 59);
            foreach ($hours as $hour) {
                foreach ($minutes as $minute) {
                    $candidate = (clone $day)->setTime($hour, $minute);
                    if ($candidate >= $start) {
                        return $candidate;
                    }
                }
            }
        }

        return null;
    }

    /**
     * Returns the unique MySQL databases of the configured access points
     * @private
     * @ignore
     * @static
     * @param Logger $logger Logger for skipped connections
     * @return array
     */
    private static function _databases(Logger $logger): array
    {
        $config = App::$dataAccessPoints->accesspoints;
        $connections = (array) ($config->connections ?? []);
        $ret = [];
        foreach ((array) ($config->points ?? []) as $pointName => $point) {
            $point = (object) $point;
            $connection = (object) ($connections[$point->connection ?? ''] ?? []);
            if (($connection->type ?? '') !== 'mysql' || empty($point->database)) {
                $logger->debug('Access point ' . $pointName . ' is not a MySQL database, skipped');
                continue;
            }
            $key = ($connection->host ?? '') . ':' . ($connection->port ?? '') . ':' . ($connection->user ?? '') . ':' . $point->database;
            if (isset($ret[$key])) {
                $ret[$key]->points[] = $pointName;
                continue;
            }
            $ret[$key] = (object) [
                'connection' => $point->connection,
                'host' => $connection->host ?? 'localhost',
                'port' => $connection->port ?? 3306,
                'user' => $connection->user ?? '',
                'password' => $connection->password ?? '',
                'database' => $point->database,
                'points' => [$pointName]
            ];
        }
        return array_values($ret);
    }

    /**
     * Dumps all configured MySQL databases and returns manifest entries
     * @private
     * @ignore
     * @static
     * @param Logger $logger Logger for progress messages
     * @param string $path Destination directory
     * @return array
     */
    private static function _dumpDatabases(Logger $logger, string $path): array
    {
        Directory::Create($path, true, '777');

        $queue = (array) App::$config->Query('queue', [])->AsArray();
        $queueDatabase = null;
        if (!empty($queue['access-point'])) {
            $points = (array) (App::$dataAccessPoints->accesspoints->points ?? []);
            $queuePoint = $points[$queue['access-point']] ?? null;
            $queueDatabase = $queuePoint ? (((object) $queuePoint)->database ?? null) : null;
        }

        $ret = [];
        foreach (self::_databases($logger) as $database) {
            $logger->info('Dumping database ' . $database->database);

            $ignore = '';
            if ($database->database === $queueDatabase) {
                foreach ((array) ($queue['storages'] ?? []) as $table) {
                    $ignore .= ' --ignore-table=' . escapeshellarg($database->database . '.' . $table);
                }
            }

            self::_runWithCredentials(
                $database,
                fn (string $defaults) => 'mysqldump --defaults-extra-file=' . escapeshellarg($defaults) .
                    ' --single-transaction --routines --triggers --no-tablespaces' . $ignore .
                    ' --result-file=' . escapeshellarg($path . $database->database . '.sql') .
                    ' ' . escapeshellarg($database->database) . ' 2>&1'
            );

            $ret[] = [
                'database' => $database->database,
                'connection' => $database->connection,
                'points' => $database->points,
                'file' => 'databases/' . $database->database . '.sql',
                'size' => filesize($path . $database->database . '.sql')
            ];
        }
        return $ret;
    }

    /**
     * Copies a file or a directory tree preserving symbolic links, so dangling links do not break the copy
     * @private
     * @ignore
     * @static
     * @param string $from Source file or directory (directories end with a slash)
     * @param string $to Target file or directory (directories end with a slash)
     * @throws RuntimeException When copying fails
     * @return void
     */
    private static function _copy(string $from, string $to): void
    {
        if (str_ends_with($from, '/')) {
            Directory::Create($to, true, '777');
            $command = 'cp -a ' . escapeshellarg($from . '.') . ' ' . escapeshellarg($to) . ' 2>&1';
        } else {
            $command = 'cp -a ' . escapeshellarg($from) . ' ' . escapeshellarg($to) . ' 2>&1';
        }
        exec($command, $output, $code);
        if ($code !== 0) {
            throw new RuntimeException('Copying ' . $from . ' failed: ' . implode(' ', $output));
        }
    }

    /**
     * Removes a working directory without following symbolic links
     * @private
     * @ignore
     * @static
     * @param string $path Directory path
     * @return void
     */
    private static function _remove(string $path): void
    {
        if (file_exists($path) || is_link($path)) {
            exec('rm -rf ' . escapeshellarg(rtrim($path, '/')));
        }
    }

    /**
     * Runs a MySQL client command with credentials passed through a temporary defaults file
     * @private
     * @ignore
     * @static
     * @param object $database Database connection data
     * @param callable $command Builds the command from the defaults file path
     * @throws RuntimeException When the command fails
     * @return void
     */
    private static function _runWithCredentials(object $database, callable $command): void
    {
        $defaults = tempnam(sys_get_temp_dir(), 'snap');
        chmod($defaults, 0600);
        file_put_contents(
            $defaults,
            "[client]\n" .
            'user="' . addcslashes((string) $database->user, '"\\') . "\"\n" .
            'password="' . addcslashes((string) $database->password, '"\\') . "\"\n" .
            'host="' . addcslashes((string) $database->host, '"\\') . "\"\n" .
            'port=' . (int) $database->port . "\n"
        );

        try {
            exec($command($defaults), $output, $code);
        } finally {
            unlink($defaults);
        }

        if ($code !== 0) {
            throw new RuntimeException('Database ' . $database->database . ': ' . implode(' ', $output));
        }
    }
}
