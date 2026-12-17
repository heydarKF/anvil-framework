<?php
declare(strict_types=1);

namespace Core\Exceptions;

use Core\Response;
use Exception;

/**
 * Exceptionی که Response رو بسته‌بندی می‌کنه.
 * Router اون رو می‌گیره و مستقیماً response رو send می‌کنه.
 *
 * استفاده: throw new HttpResponseException($response);
 */
class HttpResponseException extends Exception
{
    public function __construct(private Response $response)
    {
        parent::__construct('HTTP Response Exception');
    }

    public function getResponse(): Response
    {
        return $this->response;
    }
}