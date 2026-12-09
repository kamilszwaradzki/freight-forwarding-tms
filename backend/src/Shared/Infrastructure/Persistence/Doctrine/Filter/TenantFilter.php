<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Persistence\Doctrine\Filter;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

final class TenantFilter extends SQLFilter
{
    public function addFilterConstraint(
        ClassMetadata $targetEntity,
        string $targetTableAlias,
    ): string {
        if (!$targetEntity->hasField('organizationId')) {
            return '';
        }

        $columnName = $targetEntity->getColumnName('organizationId');

        return \sprintf(
            '%s.%s = %s',
            $targetTableAlias,
            $columnName,
            $this->getParameter('organizationId'),
        );
    }
}
