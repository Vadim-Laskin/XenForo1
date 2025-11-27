<?php

namespace Madona\Guilds\Job;

use XF\Job\AbstractRebuildJob;

class CleanupExpiredRequests extends AbstractRebuildJob
{
    protected function getNextIds($start, $batch)
    {
        $timeNow = \XF::$time;
        $db = \XF::db();

        $ids = $db->fetchAllColumn(
            $db->limit("
                SELECT id
                FROM xf_madona_guilds_requests
                WHERE id > ?
                  AND expires_at < ?
                ORDER BY id ASC
            ", $batch),
            [$start, $timeNow]
        );

        return $ids ?: [];
    }


    protected function rebuildById($id)
    {
        $request = \XF::finder('Madona\Guilds:GuildsRequests')
            ->where('id', $id)
            ->fetchOne();

        if (!$request) {
            return;
        }

        $request->delete();

        $this->data['done'] = ($this->data['done'] ?? 0) + 1;
    }


    protected function getStatusType()
    {
        return 'Удаляем заявки';
    }

    public function getStatusMessage()
    {
        $done = $this->data['done'] ?? 0;
        return sprintf('Удалено заявок: %s', $done);
    }

}
