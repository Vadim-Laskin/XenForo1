<?php

namespace Madona\Guilds;

use XF\AddOn\AbstractSetup;
use XF\AddOn\StepRunnerInstallTrait;
use XF\AddOn\StepRunnerUninstallTrait;
use XF\AddOn\StepRunnerUpgradeTrait;
use XF\Db\Schema\Alter;
use XF\Db\Schema\Create;

class Setup extends AbstractSetup
{
    use StepRunnerInstallTrait;
    use StepRunnerUpgradeTrait;
    use StepRunnerUninstallTrait;

    public function installStep1()
    {
        $this->alterTable('xf_user', function (Alter $table) {
            $table->addColumn('madona_guild_id', 'int')->setDefault(0)->after('email');
        });

        $this->alterTable('xf_user_option', function (Alter $table) {
            $table->addColumn('madona_guilds_allow_create', 'bool')->setDefault(0)->after('use_tfa');
            $table->addColumn('madona_guilds_block_create', 'bool')->setDefault(0)->after('madona_guilds_allow_create');
        });

        $this->createTable('xf_madona_guilds', function (Create $table) {
            $table->comment("Madona/Guilds");
            $table->addColumn('guild_id', 'int')->autoIncrement();
            $table->addColumn('user_id', 'int');
            $table->addColumn('balance', 'int')->setDefault(0);
            $table->addColumn('title', 'varchar', 150);
            $table->addColumn('tag', 'varchar', 4);
            $table->addColumn('guild_icon', 'text')->nullable();
            $table->addColumn('description', 'text')->nullable();
            $table->addColumn('avatar', 'text')->nullable();
            $table->addColumn('avatar_update_date', 'int');
            $table->addColumn('banner', 'text')->nullable();
            $table->addColumn('banner_update_date', 'int');
            $table->addColumn('members_count', 'int')->setDefault(1);
            $table->addColumn('created_at', 'int');

            $table->addKey('user_id');
            $table->addKey('tag');
            $table->addKey('title');
            $table->addKey('balance');

            $table->addUniqueKey('title');
            $table->addUniqueKey('tag');
            $table->addUniqueKey('user_id');
        });

        $this->createTable('xf_madona_guilds_requests', function (Create $table) {
            $table->comment("Madona/Guilds");
            $table->addColumn('id', 'int')->autoIncrement();
            $table->addColumn('guild_id', 'int');
            $table->addColumn('user_id', 'int');
            $table->addColumn('expires_at', 'int');
            $table->addColumn('created_at', 'int');

            $table->addKey(['guild_id', 'user_id']);

            $table->addUniqueKey(['guild_id', 'user_id']);
        });

        $this->createTable('xf_madona_guilds_actions', function (Create $table) {
            $table->comment("Madona/Guilds");
            $table->addColumn('id', 'int')->autoIncrement();
            $table->addColumn('guild_id', 'int');
            $table->addColumn('user_id', 'int');
            $table->addColumn('text', 'text')->nullable();
            $table->addColumn('created_at', 'int');

            $table->addKey(['guild_id']);
        });
    }

    public function upgrade1000010Step1()
    {
        $this->alterTable('xf_madona_guilds', function (Alter $table) {
            $table->dropColumns(['guild_icon', 'description', 'avatar', 'banner']);

            $table->addColumn('guild_icon', 'text')->nullable()->after('tag');
            $table->addColumn('description', 'text')->nullable()->after('guild_icon');
            $table->addColumn('avatar', 'text')->nullable()->after('description');
            $table->addColumn('banner', 'text')->nullable()->after('avatar_update_date');
        });

        $this->alterTable('xf_madona_guilds_actions', function (Alter $table) {
            $table->dropColumns(['text']);

            $table->addColumn('text', 'text')->nullable()->after('user_id');
        });
    }

    public function upgrade1003000Step1()
    {
        $this->alterTable('xf_madona_guilds_requests', function (Alter $table) {
            $table->addColumn('expires_at', 'int')->after('user_id');
        });
    }

    public function uninstallStep1()
    {
        $this->alterTable('xf_user', function (Alter $table) {
            $table->dropColumns(['madona_guild_id']);
        });

        $this->alterTable('xf_user_option', function (Alter $table) {
            $table->dropColumns(['madona_guilds_allow_create']);
            $table->dropColumns(['madona_guilds_block_buy']);
        });

        $this->dropTable('xf_madona_guilds');
        $this->dropTable('xf_madona_guilds_requests');
        $this->dropTable('xf_madona_guilds_actions');
    }
}
