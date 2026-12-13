<?php

declare(strict_types=1);

namespace Mautic\UserBundle\Entity;

class UserRepository
{
    /**
     * @return list<User>
     */
    public function getAllAdminUsers(): array
    {
        return [];
    }
}
