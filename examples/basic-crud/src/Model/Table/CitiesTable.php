<?php
declare(strict_types=1);

namespace Cities\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;
use Cities\Model\Entity\City;

final class CitiesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('cities');
        $this->setEntityClass(City::class);
        $this->setDisplayField('name');
        $this->addBehavior('Search.Search');
        $this->getBehavior('Search')->searchManager()->add('q', 'Search.Like', [
            'fields' => ['name'], 'before' => true, 'after' => true,
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator->requirePresence('name', 'create')
            ->scalar('name')->notEmptyString('name')->maxLength('name', 120);
    }
}
