<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

use DomainException;

final class InvalidCustomerReference extends DomainException
{
}
