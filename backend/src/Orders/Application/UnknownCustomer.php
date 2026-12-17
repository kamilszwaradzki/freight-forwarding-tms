<?php

declare(strict_types=1);

namespace App\Orders\Application;

use DomainException;

final class UnknownCustomer extends DomainException
{
    public function __construct()
    {
        parent::__construct('Unknown customer.');
    }
}
