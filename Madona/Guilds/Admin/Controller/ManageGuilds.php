<?php

namespace Madona\Guilds\Admin\Controller;

use XF\Admin\Controller\AbstractController;

class ManageGuilds extends AbstractController
{
    public function actionIndex()
    {
        return $this->redirect($this->buildLink('madona-guilds/create'));
    }

    public function actionCreate()
    {
        $this->setSectionContext('MadonaGuilds_create');

        return $this->view('Madona\Guilds:AdminCreate', 'madona_guilds_admin_create', []);
    }

    public function actionCreateSave()
    {
        $this->assertPostOnly();

        $input = $this->filter([
            'title' => 'str',
            'tag' => 'str',
            'owner-nickname' => 'str',
            'description' => 'str',
            'guild_icon' => 'str'
        ]);

        $input['tag'] = strtolower($input['tag']);

        $uploadAvatar = $this->request->getFile('upload-avatar');
        $uploadBanner = $this->request->getFile('upload-banner');

        /** @var \Madona\Guilds\Service\Guild\Manager $manager */
        $manager = $this->service('Madona\Guilds:Guild\Manager');

        $process = $manager->setupGuildSave($input, $uploadAvatar, $uploadBanner);

        if ($process === false) {
            return $this->error($manager->getError());
        }

        if ($process instanceof \XF\Mvc\FormAction) {
            try {
                $process->run();
                return $this->redirect($this->getDynamicRedirect(), 'Семья успешно создана и выдана пользователю');
            } catch (\XF\Db\DuplicateKeyException $e) {
                return $this->error('Семья с таким названием или тегом уже существует.');
            } catch (\XF\PrintableException $e) {
                return $this->error(implode('<br>', (array)$e->getMessage()));
            } catch (\Exception $e) {
                \XF::logException($e, false, 'Ошибка при сохранении семьи: ');
                return $this->error('Произошла ошибка при сохранении семьи, смотреть админ логи.');
            }
        }

        return $this->redirect($this->getDynamicRedirect(), 'Не удалось обработать запрос');
    }

}
