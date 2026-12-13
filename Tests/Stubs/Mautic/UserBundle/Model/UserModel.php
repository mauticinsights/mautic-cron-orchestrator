<?php

declare(strict_types=1);

namespace Mautic\UserBundle\Model;

class UserModel
{
    /** @var list<array{emails: list<string>, subject: string, content: string}> */
    public array $sent = [];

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
