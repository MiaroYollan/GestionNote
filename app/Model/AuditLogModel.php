<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/** Read and write security-relevant events without storing request secrets. */
final class AuditLogModel extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
        parent::__construct($db, 'AuditLog');
    }

    public function record(
        string $action,
        ?int $actorUserId,
        ?int $targetUserId = null,
        ?string $targetType = null,
        ?int $targetId = null
    ): void {
        $this->db->runQuery(
            'INSERT INTO AuditLog (action, actor_user_id, target_user_id, target_type, target_id)
             VALUES (?, ?, ?, ?, ?)',
            [$action, $actorUserId, $targetUserId, $targetType, $targetId]
        );
    }

    /**
     * @param array{action: ?string, user_id: ?int, from: ?string, to: ?string} $filters
     * @return array<int, \flight\util\Collection|array<string, mixed>>
     */
    public function getPage(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->buildFilters($filters);

        return $this->db->fetchAll(
            'SELECT a.id, a.action, a.target_type, a.target_id, a.created_at,
                    actor.email AS actor_email, target.email AS target_email
             FROM AuditLog a
             LEFT JOIN utilisateurs actor ON actor.id = a.actor_user_id
             LEFT JOIN utilisateurs target ON target.id = a.target_user_id'
                . $where .
            ' ORDER BY a.created_at DESC, a.id DESC LIMIT ? OFFSET ?',
            array_merge($params, [$limit, $offset])
        );
    }

    /**
     * @param array{action: ?string, user_id: ?int, from: ?string, to: ?string} $filters
     */
    public function countFiltered(array $filters): int
    {
        [$where, $params] = $this->buildFilters($filters);
        $row = $this->db->fetchRow(
            'SELECT COUNT(*) AS total
             FROM AuditLog a
             LEFT JOIN utilisateurs actor ON actor.id = a.actor_user_id
             LEFT JOIN utilisateurs target ON target.id = a.target_user_id'
                . $where,
            $params
        );

        return (int) ($row['total'] ?? 0);
    }

    /** @return array<int, string> */
    public function getActions(): array
    {
        $rows = $this->db->fetchAll('SELECT DISTINCT action FROM AuditLog ORDER BY action');
        $actions = [];
        foreach ($rows as $row) {
            $actions[] = (string) $row['action'];
        }

        return $actions;
    }

    /** @return array<int, array<string, mixed>> */
    public function getUsers(): array
    {
        $rows = $this->db->fetchAll('SELECT id, email FROM utilisateurs ORDER BY email');
        $users = [];
        $knownIds = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $knownIds[$id] = true;
            $users[] = ['id' => $id, 'email' => (string) $row['email']];
        }

        $deletedUsers = $this->db->fetchAll(
            'SELECT DISTINCT user_id FROM (
                SELECT actor_user_id AS user_id FROM AuditLog
                UNION
                SELECT target_user_id AS user_id FROM AuditLog
             ) audit_users WHERE user_id IS NOT NULL ORDER BY user_id'
        );
        foreach ($deletedUsers as $row) {
            $id = (int) $row['user_id'];
            if (!isset($knownIds[$id])) {
                $users[] = ['id' => $id, 'email' => 'Compte supprimé (#' . $id . ')'];
            }
        }

        usort($users, static function (array $left, array $right): int {
            return strcmp((string) $left['email'], (string) $right['email']);
        });

        return $users;
    }

    /**
     * @param array{action: ?string, user_id: ?int, from: ?string, to: ?string} $filters
     * @return array{0: string, 1: array<int, int|string>}
     */
    private function buildFilters(array $filters): array
    {
        $conditions = [];
        $params = [];

        if ($filters['action'] !== null) {
            $conditions[] = 'a.action = ?';
            $params[] = $filters['action'];
        }
        if ($filters['user_id'] !== null) {
            $conditions[] = '(a.actor_user_id = ? OR a.target_user_id = ?)';
            $params[] = $filters['user_id'];
            $params[] = $filters['user_id'];
        }
        if ($filters['from'] !== null) {
            $conditions[] = 'a.created_at >= ?';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if ($filters['to'] !== null) {
            $conditions[] = 'a.created_at < ?';
            $params[] = (new \DateTimeImmutable($filters['to']))
                ->modify('+1 day')
                ->format('Y-m-d') . ' 00:00:00';
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $params];
    }
}
