<?php

namespace App\Modules\Tools\Exceptions;

/**
 * Exception thrown when a requested Tools record or file does not exist
 * @class
 * @memberof App\Modules\Tools\Exceptions
 * @extends \Exception
 */
class NotFoundException extends \Exception
{
    /**
     * HTTP status code for a missing resource
     * @const int
     * @public
     */
    public const NotFoundExceptionCode = 404;
}
