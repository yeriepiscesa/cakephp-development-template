<?php
declare(strict_types=1);

namespace Cities\Policy;

use Authorization\IdentityInterface;
use Cake\ORM\Query\SelectQuery;
use Cities\Model\Table\CitiesTable;

final class CitiesTablePolicy
{
    public function canRead(IdentityInterface $user, CitiesTable $cities): bool
    {
        return is_int($user['tenant_id'] ?? null) && $user['tenant_id'] > 0
            && ($user['cities_read'] ?? false) === true;
    }

    public function canManage(IdentityInterface $user, CitiesTable $cities): bool
    {
        return $this->canRead($user, $cities) && ($user['cities_write'] ?? false) === true;
    }

    public function scopeVisible(IdentityInterface $user, SelectQuery $query): SelectQuery
    {
        return $query->where(['Cities.tenant_id' => $user['tenant_id']]);
    }
}
