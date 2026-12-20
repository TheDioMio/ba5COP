<?php

namespace common\models;

use yii\db\Query;

/** Variações líquidas, sem identificação de pessoas ou dependência de visitas ao painel. */
final class DashboardTrend
{
    private const TABLE = '{{%dashboard_change}}';

    private static function values(DashboardRecord $model, array $row): array
    {
        if (!$row) {
            return [];
        }
        if ($model instanceof LodgingSite) {
            return ['beds' => (int)$row['capacity_available']];
        }
        $status = (int)$row['status_type_id'];
        if ($model instanceof Incident && in_array($status, [StatusType::STATUS_INCIDENT_OPEN, StatusType::STATUS_INCIDENT_IN_PROGRESS], true)) {
            return match ((int)$row['incident_type_id']) {
                IncidentType::SECURITY => ['security' => 1],
                IncidentType::WATER_LEAK => ['water' => 1],
                default => [],
            };
        }
        if ($model instanceof Task && (int)$row['priority_id'] === Task::MAX_PRIORITY
            && in_array($status, [StatusType::STATUS_TASK_NEW, StatusType::STATUS_TASK_DOING], true)) {
            return ['criticalTasks' => 1];
        }
        if ($model instanceof Request && (int)$row['is_external'] === Request::EXTERNAL_REQUEST
            && in_array($status, [StatusType::STATUS_REQUEST_NEW, StatusType::STATUS_REQUEST_IN_PROGRESS], true)) {
            return ['externalRequests' => 1];
        }
        return [];
    }

    public static function record(DashboardRecord $model, array $before, array $after): void
    {
        $old = self::values($model, $before);
        $new = self::values($model, $after);
        $now = time();
        foreach ($new + $old as $key => $_) {
            $delta = ($new[$key] ?? 0) - ($old[$key] ?? 0);
            if ($delta) {
                $model::getDb()->createCommand()->insert(self::TABLE, [
                    'recorded_at' => $now, 'metric' => $key, 'delta' => $delta,
                ])->execute();
            }
        }
    }

    /** Recomeçar a janela de comparação quando o painel operacional é reiniciado. */
    public static function restart(): void
    {
        $db = DashboardRecord::getDb();
        $db->createCommand()->delete(self::TABLE)->execute();
        $db->createCommand()->insert(self::TABLE, ['metric' => 'start', 'recorded_at' => time(), 'delta' => 0])->execute();
    }

    public static function lastDay(int $now): array
    {
        $cutoff = $now - 86400;
        $totals = (new Query())->select(['metric', 'total' => 'SUM(delta)', 'started' => 'MAX(recorded_at)'])->from(self::TABLE)
            ->where(['between', 'recorded_at', $cutoff + 1, $now])
            ->groupBy('metric')->all();
        $result = ['since' => null];
        foreach ($totals as $row) {
            if ($row['metric'] === 'start') {
                $result['since'] = (int)$row['started'];
            } else {
                $result[$row['metric']] = (int)$row['total'];
            }
        }
        return $result;
    }
}
