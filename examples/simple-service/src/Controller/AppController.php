<?php
declare(strict_types=1);

namespace Orders\Controller;

use Authorization\IdentityInterface;
use Cake\Event\EventInterface;
use Cake\Http\Exception\UnauthorizedException;
use CrudConnect\Controller\ApiController;

abstract class AppController extends ApiController
{
    protected IdentityInterface $actor;

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $user = $this->getRequest()->getAttribute('identity');
        if (!$user instanceof IdentityInterface) {
            throw new UnauthorizedException();
        }
        $this->actor = $user;
    }
}
