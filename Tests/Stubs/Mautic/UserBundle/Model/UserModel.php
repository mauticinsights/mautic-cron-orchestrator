<?php

declare(strict_types=1);

namespace Mautic\UserBundle\Model;

use Mautic\UserBundle\Entity\UserRepository;

class UserModel
{
    /** @var list<array{emails: list<string>, subject: string, content: string}> */
    public array $sent = [];

    public function __construct(
        private readonly ?UserRepository $repository = null,
    ) {
    }

    public function getRepository(): UserRepository
    {
        return $this->repository ?? new UserRepository();
    }

    /**
     * @param list<string> $emailAddresses
     */
    public function sendMailToEmailAddresses(array $emailAddresses, string $subject, string $content): void
    {
        $this->sent[] = [
            'emails' => $emailAddresses,
            'subject' => $subject,
            'content' => $content,
        ];
    }
}
