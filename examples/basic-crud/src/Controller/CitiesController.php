<?php
declare(strict_types=1);

namespace Cities\Controller;

use Authorization\IdentityInterface;
use Cake\Event\EventInterface;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Cake\Http\Exception\UnauthorizedException;
use CrudConnect\Controller\ApiCrudController;

final class CitiesController extends ApiCrudController
{
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $request = $this->getRequest();
        $user = $request->getAttribute('identity');
        if (!$user instanceof IdentityInterface) {
            throw new UnauthorizedException();
        }
        $action = $request->getParam('action');
        $permission = match ($action) {
            'index', 'lookup', 'view' => 'read',
            'add', 'edit', 'delete' => 'manage',
            default => throw new ForbiddenException(),
        };
        if (!$user->can($permission, $this->fetchTable())) {
            throw new ForbiddenException();
        }

        // Lookup hanya mengembalikan id dan name. Jangan izinkan pemilihan kolom bebas.
        if ($action === 'lookup' && array_intersect(
            ['key_field', 'value_field', 'id', 'value'],
            array_keys($request->getQueryParams()),
        )) {
            throw new BadRequestException('Kolom lookup tidak dapat diubah.');
        }

        $this->Crud->on(['beforePaginate', 'beforeLookup', 'beforeFind'],
            static function (EventInterface $event) use ($user): void {
                $subject = $event->getSubject();
                $subject->query = $user->applyScope('visible', $subject->query);
            },
            ['priority' => 5],
        );
        $this->Crud->on('beforeSave', static function (EventInterface $event) use ($user): void {
            $event->getSubject()->entity->set('tenant_id', $user['tenant_id']);
        });
    }
}
