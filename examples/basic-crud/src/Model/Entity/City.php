<?php
declare(strict_types=1);

namespace Cities\Model\Entity;

use Cake\ORM\Entity;

final class City extends Entity
{
    protected array $_accessible = ['name' => true, '*' => false];
    protected array $_hidden = ['tenant_id'];
}
