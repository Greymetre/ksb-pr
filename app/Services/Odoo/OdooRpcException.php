<?php

namespace App\Services\Odoo;

use RuntimeException;

/*
| An error from Odoo's /json-call, with Odoo's error code when it sent one
| (e.g. ORDER_LOCKED, CUSTOMER_NOT_FOUND) and the HTTP status.
*/
class OdooRpcException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $errorCode = null, public readonly ?int $httpStatus = null)
    {
        parent::__construct($message);
    }
}
