<?php

declare(strict_types=1);

namespace Mautic\UserBundle\Entity;

class User
{
    public function isPublished(): bool
    {
        return true;
    }

    public function getEmail(): ?string
    {
        return null;
    }
}
