<?php

namespace Madona\Guilds\Entity;

use XF\Mvc\Entity\Entity;
use XF\Mvc\Entity\Structure;

class GuildsRequests extends Entity
{
    public static function getStructure(Structure $structure)
    {
        $structure->table = 'xf_madona_guilds_requests';
        $structure->shortName = 'Madona\Guilds:GuildsRequests';
        $structure->primaryKey = 'id';
        $structure->columns = [
            'id' => ['type' => self::UINT, 'autoIncrement' => true],
            'guild_id' => ['type' => self::UINT, 'required' => true],
            'user_id' => ['type' => self::UINT, 'required' => true],
            'expires_at' => ['type' => self::UINT, 'default' => 0],
            'created_at' => ['type' => self::UINT, 'default' => 0],
        ];
        $structure->relations = [
            'User' => [
                'entity' => 'XF:User',
                'type' => self::TO_ONE,
                'conditions' => 'user_id'
            ]
        ];

        return $structure;
    }
}
