<?php

namespace Madona\Guilds\Service\Guild;

use XF\Entity\User;
use XF\Service\AbstractService;
use Madona\Guilds\Entity\Guilds;

class Log extends AbstractService
{
    protected ?string $error = null;

    public function getError(): ?string
    {
        return $this->error;
    }

    public function create(
        Guilds $guild,
        User $actor,
        string $text,
        bool $sendAlert = true,
        ?User $receiver = null,
        ?string $alertAction = null,
        array $extraData = []
    ): bool {
        if (!$guild || !$actor) {
            $this->error = 'Некорректные данные для создания лога.';
            return false;
        }

        $log = $this->em()->create('Madona\Guilds:GuildsActions');
        $log->bulkSet([
            'guild_id' => $guild->guild_id,
            'user_id'  => $actor->user_id,
            'text'     => $text,
            'created_at' => \XF::$time,
        ]);
        $log->save();

        if ($sendAlert) {
            /** @var \Madona\Guilds\Service\Alert\SendAlert $alert */
            $alert = $this->service('Madona\Guilds:Alert\SendAlert');

            $receiver ??= $guild->Owner; // по умолчанию шлем владельцу

            if (!$alertAction) {
                $this->error = 'Некорректные данные для создания лога.';
                return false;
            }

            $alert->send(
                $receiver,
                $actor->user_id,
                $actor->username,
                'user',
                '1',
                $alertAction,
                $extraData
            );
        }

        return true;
    }

    public function createWithUserLink(
        Guilds $guild,
        User $actor,
        string $messageTemplate,
        ?string $alertAction = null,
        bool $sendAlert = false,
        ?User $receiver = null,
        array $extraData = []
    ): bool {
        $text = sprintf(
            '<a href="/index.php?members/%d/">%s</a> %s',
            $actor->user_id,
            htmlspecialchars($actor->username),
            $messageTemplate
        );

        return $this->create(
            $guild,
            $actor,
            $text,
            $sendAlert,
            $receiver,
            $alertAction,
            $extraData
        );
    }

    public function sendNotification(
        Guilds $guild,
        User $actor,
        ?string $alertAction = null,
        ?User $receiver = null,
        array $extraData = []
    ): bool {
        if (!$guild || !$actor) {
            $this->error = 'Некорректные данные для отправки уведомления.';
            return false;
        }

        /** @var \Madona\Guilds\Service\Alert\SendAlert $alert */
        $alert = $this->service('Madona\Guilds:Alert\SendAlert');

        $receiver ??= $guild->Owner;

        if (!$alertAction) {
            $this->error = 'Некорректные данные для отправки уведомления.';
            return false;
        }

        $alert->send(
            $receiver,
            $actor->user_id,
            $actor->username,
            'user',
            '1',
            $alertAction,
            $extraData
        );

        return true;
    }
}
