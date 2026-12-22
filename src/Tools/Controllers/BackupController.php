<?php

namespace App\Modules\Tools\Controllers;

use App\Modules\Security\Module as SecurityModule;
use App\Modules\Tools\Models\Backups;
use App\Modules\Tools\Queue\BackupJob;
use App\Modules\Tools\Queue\RestoreJob;
use App\Modules\Tools\Utils\Snapshots;
use Colibri\App;
use Colibri\Exceptions\ApplicationErrorException;
use Colibri\Exceptions\BadRequestException;
use App\Modules\Tools\Exceptions\NotFoundException;
use Colibri\Exceptions\PermissionDeniedException;
use Colibri\Exceptions\ValidationException;
use Colibri\IO\FileSystem\File;
use Colibri\Web\Controller as WebController;
use Colibri\Web\RequestCollection;
use InvalidArgumentException;

/**
 * System snapshots controller: schedules, archives, manual runs and restoring
 * @class
 * @memberof App\Modules\Tools\Controllers
 * @extends WebController
 */
class BackupController extends WebController
{
    /**
     * List of snapshot schedules with their next run date
     * @param RequestCollection $get
     * @param RequestCollection $post
     * @param mixed|null $payload
     * @return object
     * @public
     */
    public function List(RequestCollection $get, RequestCollection $post, mixed $payload = null): object
    {
        $this->_checkPermission('tools.backups');

        $backupsArray = [];
        foreach (Backups::LoadAll() as $backup) {
            $row = $backup->ToArray(true);
            $row['nextrun'] = $backup->NextRunDate();
            $backupsArray[] = $row;
        }
        return $this->Finish(200, 'ok', $backupsArray);
    }

    /**
     * Deletes a snapshot schedule and its queued runs
     * @param RequestCollection $get
     * @param RequestCollection $post
     * @param mixed|null $payload
     * @return object
     * @public
     */
    public function Delete(RequestCollection $get, RequestCollection $post, mixed $payload = null): object
    {
        $this->_checkPermission('tools.backups.remove');

        $id = $post->{'backup'};
        if (!$id) {
            throw new BadRequestException('Bad request', 400);
        }

        $backup = Backups::LoadById((int) $id);
        if (!$backup) {
            throw new NotFoundException('Backup not found', 404);
        }
        $backup->Unschedule();
        $backup->Delete();

        return $this->Finish(200, 'ok');
    }

    /**
     * Saves a snapshot schedule and queues its next run
     * @param RequestCollection $get
     * @param RequestCollection $post
     * @param mixed|null $payload
     * @throws InvalidArgumentException
     * @return object
     * @public
     */
    public function Save(RequestCollection $get, RequestCollection $post, mixed $payload = null): object
    {
        $id = $post->{'id'};
        $this->_checkPermission('tools.backups' . ($id ? '.edit' : '.add'));

        if ($id) {
            $backup = Backups::LoadById((int) $id);
            if (!$backup) {
                throw new NotFoundException('Backup not found', 404);
            }
        } else {
            $backup = Backups::LoadEmpty();
            $backup->running = false;
        }

        $accessPoint = $backup->Storage()->accessPoint;
        $accessPoint->Begin();

        try {

            $backup->name = $post->{'name'};
            $backup->cron = $post->{'cron'};
            $backup->file = $post->{'file'};
            $backup->status = $post->{'status'};

            if (($res = $backup->Save(true)) !== true) {
                throw new InvalidArgumentException($res->error, 400);
            }

        } catch (InvalidArgumentException $e) {
            $accessPoint->Rollback();
            throw new BadRequestException($e->getMessage(), 400, $e);
        } catch (ValidationException $e) {
            $accessPoint->Rollback();
            throw new ApplicationErrorException($e->getMessage(), 500, $e);
        } catch (\Throwable $e) {
            $accessPoint->Rollback();
            throw new ApplicationErrorException($e->getMessage(), 500, $e);
        }

        $accessPoint->Commit();

        $row = $backup->ToArray(true);
        $row['nextrun'] = $backup->Schedule();

        return $this->Finish(200, 'ok', $row);
    }

    /**
     * Queues a snapshot right now, by a schedule template or with the default name
     * @param RequestCollection $get
     * @param RequestCollection $post
     * @param mixed|null $payload
     * @return object
     * @public
     */
    public function Run(RequestCollection $get, RequestCollection $post, mixed $payload = null): object
    {
        $this->_checkPermission('tools.backups.add');

        $backup = null;
        $id = $post->{'backup'};
        if ($id) {
            $backup = Backups::LoadById((int) $id);
            if (!$backup) {
                throw new NotFoundException('Backup not found', 404);
            }
        }

        if (!BackupJob::Enqueue($backup, $this->_requester(), $this->_userGuid())) {
            throw new ApplicationErrorException('Can not add a job to the queue', 500);
        }

        return $this->Finish(200, 'ok', ['action' => BackupJob::Action($backup?->id)]);
    }

    /**
     * List of snapshot archives
     * @param RequestCollection $get
     * @param RequestCollection $post
     * @param mixed|null $payload
     * @return object
     * @public
     */
    public function Files(RequestCollection $get, RequestCollection $post, mixed $payload = null): object
    {
        $this->_checkPermission('tools.backups');
        return $this->Finish(200, 'ok', Snapshots::List());
    }

    /**
     * Downloads a snapshot archive
     * @param RequestCollection $get
     * @param RequestCollection $post
     * @param mixed|null $payload
     * @return object
     * @public
     */
    public function Download(RequestCollection $get, RequestCollection $post, mixed $payload = null): object
    {
        $this->_checkPermission('tools.backups');

        $name = $post->{'name'} ?? $get->{'name'};
        $path = $this->_resolve($name);

        return $this->Finish(200, $name, base64_encode(File::Read($path)), 'utf-8', ['Content-Type' => 'application/gzip']);
    }

    /**
     * Deletes a snapshot archive
     * @param RequestCollection $get
     * @param RequestCollection $post
     * @param mixed|null $payload
     * @return object
     * @public
     */
    public function DeleteFile(RequestCollection $get, RequestCollection $post, mixed $payload = null): object
    {
        $this->_checkPermission('tools.backups.remove');

        $name = $post->{'name'};
        $this->_resolve($name);
        Snapshots::Delete($name);

        return $this->Finish(200, 'ok');
    }

    /**
     * Queues restoring of the system from a snapshot archive
     * @param RequestCollection $get
     * @param RequestCollection $post
     * @param mixed|null $payload
     * @return object
     * @public
     */
    public function Restore(RequestCollection $get, RequestCollection $post, mixed $payload = null): object
    {
        $this->_checkPermission('tools.backups.edit');

        $name = $post->{'name'};
        $this->_resolve($name);

        if (!RestoreJob::Enqueue($name, $this->_requester(), $this->_userGuid())) {
            throw new ApplicationErrorException('Can not add a job to the queue', 500);
        }

        return $this->Finish(200, 'ok', ['action' => RestoreJob::Action]);
    }

    /**
     * Queues a snapshot from the command line (bin/tools-backup.sh [schedule id]); not available over HTTP
     * @param RequestCollection $get
     * @param RequestCollection $post
     * @param mixed|null $payload
     * @return object
     * @public
     */
    public function Cron(RequestCollection $get, RequestCollection $post, mixed $payload = null): object
    {
        if (!App::$request->server->{'commandline'}) {
            throw new PermissionDeniedException('Permission denied', 403);
        }

        $backup = null;
        $id = $get->{'backup'};
        if ($id) {
            $backup = Backups::LoadById((int) $id);
            if (!$backup) {
                throw new NotFoundException('Backup not found', 404);
            }
        }

        if (!BackupJob::Enqueue($backup, null, null)) {
            throw new ApplicationErrorException('Can not add a job to the queue', 500);
        }

        return $this->Finish(200, 'ok');
    }

    /**
     * Throws when the current user is not allowed to run a command
     * @private
     * @ignore
     * @param string $command Permission name
     * @throws PermissionDeniedException
     * @return void
     */
    private function _checkPermission(string $command): void
    {
        $current = SecurityModule::Instance()->current;
        if (!$current || !$current->IsCommandAllowed($command)) {
            throw new PermissionDeniedException('Permission denied', 403);
        }
    }

    /**
     * Validates an archive name and returns its path
     * @private
     * @ignore
     * @param string|null $name Archive file name
     * @throws BadRequestException
     * @throws NotFoundException
     * @return string
     */
    private function _resolve(?string $name): string
    {
        try {
            return Snapshots::Resolve($name);
        } catch (InvalidArgumentException $e) {
            if ($e->getCode() === 404) {
                throw new NotFoundException($e->getMessage(), 404, $e);
            }
            throw new BadRequestException($e->getMessage(), 400, $e);
        }
    }

    /**
     * Returns the domain the request came from, used to deliver Comet messages
     * @private
     * @ignore
     * @return string|null
     */
    private function _requester(): ?string
    {
        return App::$request->headers->{'requester'} ?: App::$request->host;
    }

    /**
     * Returns the Comet GUID of the current user
     * @private
     * @ignore
     * @return string|null
     */
    private function _userGuid(): ?string
    {
        $current = SecurityModule::Instance()->current;
        return $current ? md5($current->id) : null;
    }

}
