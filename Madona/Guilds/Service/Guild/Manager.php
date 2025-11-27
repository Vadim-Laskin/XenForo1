<?php

namespace Madona\Guilds\Service\Guild;

use XF\App;
use XF\Http\Upload;
use XF\Util\File;
use XF\Entity\User;
use XF\Service\AbstractService;
use Madona\Guilds\Entity\Guilds;

class Manager extends AbstractService
{
    protected Guilds $guild;
    protected ?string $error = null;

    public function __construct(App $app, ?Guilds $guild = null)
    {
        parent::__construct($app);
        $this->guild = $guild ?: $this->em()->create('Madona\Guilds:Guilds');
    }

    public function getGuild(): Guilds
    {
        return $this->guild;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function findGuildByGuildId(int $guildId): ?Guilds
    {
        return $this->em()->findOne('Madona\Guilds:Guilds', ['guild_id' => $guildId]);
    }


    public function setupGuildSave(array $input, ?Upload $uploadAvatar = null, ?Upload $uploadBanner = null)
    {
        $form = $this->app->formAction();
        $isNew = !$this->guild->exists();

        if ($isNew) {
            $userFind = \XF::finder('XF:User')
                ->where('username', $input['owner-nickname'])
                ->fetchOne();

            if (!$userFind) {
                $this->error = 'Пользователя с таким никнеймом не найдено.';
                return false;
            }

            if ($userFind->madona_guild_id != 0) {
                $this->error = 'Пользователь уже состоит в семье.';
                return false;
            }

            unset($input['owner-nickname']);
            $input['user_id'] = $userFind->user_id;
        } else {
            unset($input['owner-nickname']);
        }

        //
        if ($uploadAvatar) {
            if (!$this->setImageFromUpload($uploadAvatar, 'avatar')) {
                return false;
            }

            $input['avatar'] = $this->getCustomImagePath('avatar');
            $input['avatar_update_date'] = \XF::$time;
        }

        if ($uploadBanner) {
            if (!$this->setImageFromUpload($uploadBanner, 'banner')) {
                return false;
            }

            $input['banner'] = $this->getCustomImagePath('banner');
            $input['banner_update_date'] = \XF::$time;
        }

        //
        $form->basicEntitySave($this->guild, $input);

        if ($isNew) {
            $form->complete(function () use ($userFind) {
                $userFind->madona_guild_id = $this->guild->guild_id;
                $userFind->save();
            });
        }

        return $form;
    }

    public function submitRequest(array $data, Guilds $guild)
    {
        // Пользователь уже подал заявку
        $existingRequest = \XF::finder('Madona\Guilds:GuildsRequests')
            ->where('user_id', $data['user_id'])
            ->where('guild_id', $data['guild_id'])
            ->fetchOne();

        if ($existingRequest) {
            $this->error = 'Вы уже подали заявку в эту семью.';
            return false;
        }

        // Лимит заявок
        $requestCount = \XF::finder('Madona\Guilds:GuildsRequests')
            ->where('guild_id', $guild->guild_id)
            ->total();

        $max = \Madona\Guilds\Pub\Controller\Guilds::MAX_REQUESTS_COUNT;
        if ($requestCount >= $max) {
            $this->error = 'Невозможно подать заявку. В эту семью уже подано больше ' . $max . ' заявок.';
            return false;
        }

        return $this->createRequestItem($data)->run();
    }

    public function deleteGuildImage(Guilds $guild, string $type): bool
    {
        if (!in_array($type, ['avatar', 'banner'], true)) {
            $this->error = 'Некорректный тип изображения.';
            return false;
        }

        File::deleteFromAbstractedPath($this->getCustomImagePath($type, true));

        $input = [];

        if ($type === 'avatar') {
            $input['avatar'] = '';
        }

        if ($type === 'banner') {
            $input['banner'] = '';
        }

        $form = $this->app->formAction();
        $form->basicEntitySave($guild, $input);

        $form->complete(function () use ($guild, $type) {
            /** @var \Madona\Guilds\Service\Guild\Log $logService */
            $logService = $this->service('Madona\Guilds:Guild\Log');
            $user = \XF::visitor();

            $message = $type === 'avatar'
                ? 'удалил аватар семьи.'
                : 'удалил баннер семьи.';

            $logService->createWithUserLink($guild, $user, $message);
        });

        $form->run();

        return true;
    }

    public function requestAccept(User $user): bool
    {
        $guild = $this->guild;

        if (!$this->guild->exists()) {
            $this->error = 'Семья не найдена.';
            return false;
        }

        if ($user->Guild) {
            $this->error = 'Пользователь уже состоит в семье.';
            return false;
        }

        $finder = \XF::finder('Madona\Guilds:GuildsRequests');
        $sql = $finder->where([
            'user_id' => $user->user_id,
            'guild_id' => $guild->guild_id
        ]);
        if (!$sql->total()) {
            $this->error = 'Заявка от этого пользователя не найдена.';
            return false;
        }

        $form = $this->app->formAction();
        $form->basicEntitySave($guild, [
            'members_count' => $guild->members_count + 1,
        ]);

        $form->complete(function () use ($user, $guild) {
            $user->madona_guild_id = $guild->guild_id;
            $user->save();

            /** @var \Madona\Guilds\Service\Guild\Log $logService */
            $logService = $this->service('Madona\Guilds:Guild\Log');
            $logService->createWithUserLink(
                $guild,
                $user,
                'присоединился к семье.',
                'guilds_request_accept',
                true,
                $user,
                ['guild_name' => $guild->title]
            );

            $request = \XF::finder('Madona\Guilds:GuildsRequests')
                ->where('user_id', $user->user_id)
                ->where('guild_id', $guild->guild_id)
                ->fetchOne();

            if ($request) {
                $request->delete();
            }

        });

        $form->run();

        return true;
    }

    public function requestCancel(User $user): bool
    {
        $guild = $this->guild;

        if (!$this->guild->exists()) {
            $this->error = 'Семья не найдена.';
            return false;
        }

        if ($user->Guild) {
            $this->error = 'Пользователь уже состоит в семье.';
            return false;
        }

        $finder = \XF::finder('Madona\Guilds:GuildsRequests');
        $sql = $finder->where([
            'user_id' => $user->user_id,
            'guild_id' => $guild->guild_id
        ]);
        if (!$sql->total()) {
            $this->error = 'Заявка от этого пользователя не найдена.';
            return false;
        }

        $form = $this->app->formAction();

        $form->complete(function () use ($user, $guild) {

            /** @var \Madona\Guilds\Service\Guild\Log $logService */
            $logService = $this->service('Madona\Guilds:Guild\Log');
            $logService->sendNotification(
                $guild,
                $user,
                'guilds_request_cancel',
                $user,
                ['guild_name' => $guild->title]
            );

            $request = \XF::finder('Madona\Guilds:GuildsRequests')
                ->where('user_id', $user->user_id)
                ->where('guild_id', $guild->guild_id)
                ->fetchOne();

            if ($request) {
                $request->delete();
            }

        });

        $form->run();

        return true;
    }

    public function memberLeave(User $user): bool
    {
        $guild = $this->guild;

        if (!$this->guild->exists()) {
            $this->error = 'Семья не найдена.';
            return false;
        }

        if ($guild->user_id == $user->user_id) {
            $this->error = 'Владелец не может покинуть свою семью.';
            return false;
        }

        $form = $this->app->formAction();
        $form->basicEntitySave($guild, [
            'members_count' => max(0, $guild->members_count - 1),
        ]);

        $form->complete(function () use ($user, $guild) {
            $user->madona_guild_id = 0;
            $user->save();

            /** @var \Madona\Guilds\Service\Guild\Log $logService */
            $logService = $this->service('Madona\Guilds:Guild\Log');
            $logService->createWithUserLink(
                $guild,
                $user,
                'покинул семью.',
                'guilds_member_leave'
            );

        });

        $form->run();

        return true;
    }

    protected function createRequestItem(array $data)
    {
        $item = $this->em()->create('Madona\Guilds:GuildsRequests');

        $input = [
            'user_id' => $data['user_id'],
            'guild_id' => $data['guild_id'],
            'created_at' => \XF::$time,
            'expires_at' => \XF::$time + 7 * 24 * 3600, // 7 дней
        ];

        $form = $this->app->formAction();
        $form->basicEntitySave($item, $input);

        return $form;
    }

    protected function setImageFromUpload(Upload $upload, string $type): bool
    {
        $upload->requireImage();
        $upload->setMaxImageDimensions($type === 'banner' ? 512 : 256, 256);

        if (!$upload->isValid($errors)) {
            $this->error = reset($errors);
            return false;
        }

        $dataFile = $this->getCustomImagePath($type, true);
        File::copyFileToAbstractedPath($upload->getTempFile(), $dataFile);

        return true;
    }

    protected function getCustomImagePath(string $type, bool $withDataPrefix = false): string
    {
        $user = \XF::visitor();
        $userId = $user->user_id;

        return sprintf(
            '%s/guilds/%s/%d/%d.jpg',
            $withDataPrefix ? 'data://' : '',
            $type,
            floor($userId / 1000),
            $userId
        );
    }
}
