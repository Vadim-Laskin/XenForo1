<?php

namespace Madona\Guilds\Cron;

class CleanupGuildRequests
{
    public static function runCleanup()
    {
        \XF::app()->jobManager()->enqueueUnique(
            'runCleanups',
            \Madona\Guilds\Job\CleanupExpiredRequests::class,
            []
        );
    }
}
