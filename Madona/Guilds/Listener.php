<?php

namespace Madona\Guilds;

use XF\Mvc\Entity\Entity;
use XF\Mvc\Entity\Manager;
use XF\Mvc\Entity\Structure;

class Listener
{
    public static function userEntityStructure(Manager $em, Structure &$structure)
    {
        $structure->columns['madona_guild_id'] = ['type' => Entity::INT, 'default' => 0];

        $structure->relations['Guild'] = [
            'entity' => 'Madona\Guilds:Guilds',
            'type' => Entity::TO_ONE,
            'conditions' => [['guild_id', '=', '$madona_guild_id']],
            'primary' => true,
        ];
    }

    public static function userOptionEntityStructure(Manager $em, Structure &$structure)
    {
        $structure->columns['madona_guilds_allow_create'] = ['type' => Entity::BOOL, 'default' => 0];
        $structure->columns['madona_guilds_block_create'] = ['type' => Entity::BOOL, 'default' => 0];
    }
}
