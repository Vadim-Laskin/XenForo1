<?php

namespace Madona\Guilds\Pub\Controller;

use XF\Pub\Controller\AbstractController;

class Guilds extends AbstractController
{
    public const MAX_REQUESTS_COUNT = 500;

    public function actionPopup()
    {
        $user = \XF::visitor();
        $guildId = $this->filter('guildId', 'uint');

        $guild = $this->finder('Madona\Guilds:Guilds')->where('guild_id', $guildId)->fetchOne();

        if (!$guild) {
            return $this->message('Информация не найдена.');
        }

        $isSendRequest = \XF::finder('Madona\Guilds:GuildsRequests')
            ->where('user_id', $user->user_id)
            ->where('guild_id', $guildId)
            ->total() > 0;

        $isLimitRequests = \XF::finder('Madona\Guilds:GuildsRequests')
            ->where('guild_id', $guildId)
            ->total() >= static::MAX_REQUESTS_COUNT;

        $viewParams = [
            'Guild' => $guild,
            'oneletter' => mb_substr($guild->title, 0, 1, 'UTF-8'),
            'is_limit_requests' => $isLimitRequests,
            'is_send_request' => $isSendRequest,
            'max_members_count' => static::MAX_REQUESTS_COUNT,
        ];

        return $this->view('Madona\Guilds:Popup', "madona_guilds_popup", $viewParams);
    }

    public function actionSend()
    {
        $user = \XF::visitor();
        $guildId = $this->filter('guildId', 'uint');

        if (!$guildId || !$user->user_id) {
            return $this->noPermission();
        }

        if ($user->madona_guild_id) {
            return $this->message('Вы уже состоите в семье.');
        }

        /** @var \Madona\Guilds\Service\Guild\Manager $manager */
        $manager = $this->service('Madona\Guilds:Guild\Manager');

        /** @var \Madona\Guilds\Entity\Guilds|null $guild */
        $guild = $manager->findGuildByGuildId($guildId);

        if (!$guild) {
            return $this->message('Такой семьи не существует.');
        }

        $data = [
            'user_id' => $user->user_id,
            'guild_id' => $guildId,
        ];

        $form = $manager->submitRequest($data, $guild);
        if (!$form) {
            return $this->message($manager->getError());
        }

        /** @var \Madona\Guilds\Service\Alert\SendAlert $alert */
        $alert = $this->service('Madona\Guilds:Alert\SendAlert');
        $alert->send($guild->Owner, $user->user_id, $user->username, 'user', '1', 'guilds_request');

        return $this->message('Заявка успешно отправлена!');
    }

}
