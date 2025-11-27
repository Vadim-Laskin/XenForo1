<?php

namespace Madona\Guilds\Service\Alert;

use XF\Service\AbstractService;

class SendAlert extends AbstractService
{
    protected $alertRepo;

    public function __construct(\XF\App $app)
    {
        parent::__construct($app);
        $this->alertRepo = $this->repository('XF:UserAlert');
    }

    public function send($receiver, $senderId, $senderName, string $contentType, int $contentId, string $action, array $extra = []): bool
    {
        return (bool)$this->alertRepo->alert($receiver, $senderId, $senderName, $contentType, $contentId, $action, $extra);
    }
}