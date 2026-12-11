<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;

/** @property int $utilisateur_id @property string $langue */
final class PreferenceModel extends ActiveRecord
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
        parent::__construct($db, 'preferences_utilisateur');
    }

    public function languageForUser(int $userId): string
    {
        $row = $this->db->fetchRow(
            'SELECT langue FROM preferences_utilisateur WHERE utilisateur_id = ?',
            [$userId]
        );

        return in_array($row['langue'] ?? null, ['fr', 'en'], true) ? (string) $row['langue'] : 'fr';
    }

    public function setLanguage(int $userId, string $language): void
    {
        if (!in_array($language, ['fr', 'en'], true)) {
            throw new \InvalidArgumentException('Langue non prise en charge.');
        }

        $exists = $this->db->fetchRow(
            'SELECT utilisateur_id FROM preferences_utilisateur WHERE utilisateur_id = ?',
            [$userId]
        );
        if ($exists === null) {
            $this->db->runQuery(
                'INSERT INTO preferences_utilisateur (utilisateur_id, langue) VALUES (?, ?)',
                [$userId, $language]
            );
            return;
        }

        $this->db->runQuery(
            'UPDATE preferences_utilisateur SET langue = ? WHERE utilisateur_id = ?',
            [$language, $userId]
        );
    }
}
