<?php

namespace Madona\Guilds\Entity;

use XF\Mvc\Entity\Entity;
use XF\Mvc\Entity\Structure;

class GuildsActions extends Entity
{
    public static function getStructure(Structure $structure)
    {
        $structure->table = 'xf_madona_guilds_actions';
        $structure->shortName = 'Madona\Guilds:GuildsActions';
        $structure->primaryKey = 'id';
        $structure->columns = [
            'id' => ['type' => self::UINT, 'autoIncrement' => true],
            'guild_id' => ['type' => self::UINT, 'required' => true],
            'user_id' => ['type' => self::UINT],
            'text' => ['type' => self::STR],
            'created_at' => ['type' => self::UINT, 'default' => 0],
        ];
        $structure->relations = [
            'Owner' => [
                'entity' => 'XF:User',
                'type' => self::TO_ONE,
                'conditions' => [['user_id', '=', '$user_id']],
            ],
        ];

        return $structure;
    }
}
