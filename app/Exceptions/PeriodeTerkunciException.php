<?php

namespace App\Exceptions;

use Symfony\Component\HttpFoundation\Response;

class PeriodeTerkunciException extends OperasiDitolakException
{
    protected int $status = Response::HTTP_LOCKED;
}
