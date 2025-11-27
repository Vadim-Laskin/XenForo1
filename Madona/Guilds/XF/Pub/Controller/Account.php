<?php

namespace Madona\Guilds\XF\Pub\Controller;

use XF\Mvc\ParameterBag;

/**
 * @mixin \XF\Pub\Controller\AccountController
 */
class Account extends XFCP_Account
{
    protected static $requestsPerPage = 15;

    public function actionGuilds()
    {
        $user = \XF::visitor();
        $this->assertHasGuild($user);

        if (!$this->isGuildOwner($user)) {
            return $this->redirect($this->buildLink('account/guilds/leave'));
        }

        return $this->redirect($this->buildLink('account/guilds/settings'));
    }

    public function actionGuildsSettings()
    {
        $user = \XF::visitor();
        $this->assertHasGuild($user);

        if (!$this->isGuildOwner($user)) {
            throw $this->exception($this->noPermission());
        }

        return $this->addAccountWrapperParams($this->view('Madona\Guilds:Guilds\Settings', 'madona_guilds_settings', []), 'guilds_settings');
    }

    public function actionGuildsSettingsSave()
    {
        $this->assertPostOnly();

        $user = \XF::visitor();
        $this->assertHasGuild($user);

        if (!$this->isGuildOwner($user)) {
            throw $this->exception($this->noPermission());
        }

        $input = $this->filter([
            'title' => 'str',
            'tag' => 'str',
            'description' => 'str',
            'guild_icon' => 'str'
        ]);

        $input['tag'] = strtolower($input['tag']);

        $request = \XF::app()->request();
        $uploadAvatar = $request->getFile('upload-avatar');
        $uploadBanner = $request->getFile('upload-banner');

        /** @var \Madona\Guilds\Service\Guild\Manager $manager */
        $manager = $this->service('Madona\Guilds:Guild\Manager', $user->Guild);

        $process = $manager->setupGuildSave($input, $uploadAvatar, $uploadBanner);

        if ($process === false) {
            return $this->error($manager->getError());
        }

        if ($process instanceof \XF\Mvc\FormAction) {
            try {
                $process->run();
                return $this->redirect($this->getDynamicRedirect(), 'Готово! Настройки успешно сохранены.');
            } catch (\XF\Db\DuplicateKeyException $e) {
                return $this->error('Семья с таким названием или тегом уже существует.');
            } catch (\XF\PrintableException $e) {
                return $this->error(implode('<br>', (array)$e->getMessage()));
            } catch (\Exception $e) {
                \XF::logException($e, false, 'Ошибка при сохранении семьи: ');
                return $this->error('Произошла ошибка при сохранении семьи, информация отправлена администратору.');
            }
        }

        return $this->redirect($this->getDynamicRedirect(), 'Не удалось обработать запрос');
    }

    public function actionGuildsSettingsDeleteImage(ParameterBag $params)
    {
        $user = \XF::visitor();
        $this->assertHasGuild($user);

        if (!$this->isGuildOwner($user)) {
            throw $this->exception($this->noPermission());
        }

        $type = $this->filter('type', 'str');

        /** @var \Madona\Guilds\Service\Guild\Manager $manager */
        $manager = $this->service('Madona\Guilds:Guild\Manager', $user->Guild);

        if ($manager->deleteGuildImage($user->Guild, $type)) {
            return $this->redirect($this->getDynamicRedirect(), '');
        }

        return $this->error($manager->getError() ?: 'Ошибка при удалении изображения.');
    }

    public function actionGuildsList(ParameterBag $params)
    {
        $user = \XF::visitor();
        $this->assertHasGuild($user);

        $input = $this->filter([
            'starter' => 'str',
            'type' => 'str' // requests или members
        ]);

        $page = $this->filterPage($params->page);
        $guildId = $user->Guild->guild_id;
        $type = $input['type'] ?: 'requests';

        if ($type === 'members') {
            // Список участников семьи
            $finder = $this->finder('XF:User')
                ->where('madona_guild_id', $guildId)
                ->order('username', 'ASC');
        } else {
            if (!$this->isGuildOwner($user)) {
                throw $this->exception($this->noPermission());
            }

            // Список заявок
            $finder = $this->finder('Madona\Guilds:GuildsRequests')
                ->where('guild_id', $guildId)
                ->where('User.madona_guild_id', 0)
                ->order('id', 'DESC');
        }

        if ($input['starter'] !== '') {
            if ($type === 'members') {
                $finder->where('username', $input['starter']);
            } else {
                $finder->with('User')
                       ->where('User.username', $input['starter']);
            }
        }

        $perPage = static::$requestsPerPage;
        $total = $finder->total();

        $this->assertValidPage(
            $page,
            $perPage,
            $total,
            'account/guilds/list',
            ['type' => $type]
        );


        $items = $finder
            ->limitByPage($page, $perPage)
            ->fetch();

        $viewParams = [
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'items' => $items,
            'starter' => $input['starter'],
            'type' => $type,
        ];

        return $this->addAccountWrapperParams(
            $this->view('Madona\Guilds:Guilds\Settings\List', 'madona_guilds_settings_list', $viewParams),
            ($type === 'members') ? 'guilds_settings_list_all' : 'guilds_settings_list'
        );
    }

    public function actionGuildsAction()
    {
        $user = \XF::visitor();
        $this->assertHasGuild($user);
        if (!$this->isGuildOwner($user)) {
            throw $this->exception($this->noPermission());
        }

        $userId = $this->filter('userId', 'uint');
        $type = $this->filter('type', 'str');
        if (!$userId || !$type) {
            throw $this->exception($this->noPermission());
        }

        $userAction = \XF::finder('XF:User')->where('user_id', $userId)->fetchOne();
        if (!$userAction) {
            throw $this->exception($this->noPermission());
        }

        /** @var \Madona\Guilds\Service\Guild\Manager $manager */
        $manager = $this->service('Madona\Guilds:Guild\Manager', $user->Guild);

        switch ($type) {
            case 'accept':
                if (!$manager->requestAccept($userAction)) {
                    return $this->error($manager->getError());
                }
                return $this->redirect($this->getDynamicRedirect(), 'Заявка пользователя одобрена');

            case 'cancel':
                if (!$manager->requestCancel($userAction)) {
                    return $this->error($manager->getError());
                }
                return $this->redirect($this->getDynamicRedirect(), 'Заявка пользователя отклонена');

            default:
                throw $this->exception($this->noPermission());
        }
    }


    public function actionGuildsLeave()
    {
        $user = \XF::visitor();
        $this->assertHasGuild($user);
        if ($this->isGuildOwner($user)) {
            throw $this->exception($this->noPermission());
        }

        return $this->addAccountWrapperParams($this->view('Madona\Guilds:Guilds\Settings\Leave', 'madona_guilds_settings_leave', []), 'guilds_settings_leave');
    }

    public function actionGuildsLeaveConfirm()
    {
        $user = \XF::visitor();
        $this->assertHasGuild($user);
        if ($this->isGuildOwner($user)) {
            throw $this->exception($this->noPermission());
        }

        /** @var \Madona\Guilds\Service\Guild\Manager $manager */
        $manager = $this->service('Madona\Guilds:Guild\Manager', $user->Guild);
        if (!$manager->memberLeave($user)) {
            return $this->error($manager->getError());
        }

        return $this->redirect($this->buildLink(''));
    }

    /**
     * У пользователя есть гильдия
     */
    protected function assertHasGuild(\XF\Entity\User $user)
    {
        if (!$user->Guild) {
            throw $this->exception($this->noPermission());
        }
    }

    /**
     * Является ли пользователь владельцем гильдии
     */
    protected function isGuildOwner(\XF\Entity\User $user): bool
    {
        return $user->Guild && $user->user_id === $user->Guild->Owner->user_id;
    }
}
