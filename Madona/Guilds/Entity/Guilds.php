<?php

namespace Madona\Guilds\Entity;

use XF\Mvc\Entity\Entity;
use XF\Mvc\Entity\Structure;

class Guilds extends Entity
{
    public static function getStructure(Structure $structure)
    {
        $structure->table = 'xf_madona_guilds';
        $structure->primaryKey = 'guild_id';
        $structure->columns = [
            'guild_id' => ['type' => self::UINT, 'autoIncrement' => true],
            'user_id' => ['type' => self::UINT, 'required' => true],
            'balance' => ['type' => self::UINT, 'default' => 0],
            'title' => [
                'type' => self::STR,
                'maxLength' => 60,
            ],
            'tag' => [
                'type' => self::STR,
                'maxLength' => 4,
            ],
            'guild_icon' => [
                'type' => self::STR,
                'default' => ''
            ],
            'description' => [
                'type' => self::STR
            ],
            'avatar' => [
                'type' => self::STR
            ],
            'avatar_update_date' => [
                'type' => self::UINT,
                'default' => \XF::$time
            ],
            'banner' => [
                'type' => self::STR
            ],
            'banner_update_date' => [
                'type' => self::UINT,
                'default' => \XF::$time
            ],
            'members_count' => ['type' => self::UINT, 'default' => 1],
            'created_at' => ['type' => self::UINT, 'default' => 0],
        ];
        $structure->relations = [
            'Owner' => [
                'entity' => 'XF:User',
                'type' => self::TO_ONE,
                'conditions' => 'user_id'
            ],
        ];
        $structure->getters = [];

        return $structure;
    }

    public function getAvatarUrl()
    {
        return \XF::app()->applyExternalDataUrl($this->avatar) . '?' . $this->avatar_update_date;
    }

    public function getBannerUrl()
    {
        return \XF::app()->applyExternalDataUrl($this->banner) . '?' . $this->banner_update_date;
    }
}
