<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\EleveModel;
use PHPUnit\Framework\TestCase;

class EleveModelTest extends TestCase
{
    public function testAdminDeletionHidesStudentDisablesAccountAndKeepsGrades(): void
    {
        $db = ClasseModelTest::seededDatabase();
        $student = $db->fetchRow('SELECT id, utilisateur_id FROM eleves WHERE matricule = ?', ['ETU001']);
        self::assertNotNull($student);
        $studentId = (int) $student['id'];
        $userId = (int) $student['utilisateur_id'];
        $gradeCount = (int) $db->fetchField(
            'SELECT COUNT(*) FROM notes n JOIN inscriptions i ON i.id = n.inscription_id WHERE i.eleve_id = ?',
            [$studentId]
        );

        $model = new EleveModel($db);
        self::assertTrue($model->softDeleteAdmin($studentId));
        self::assertFalse($model->softDeleteAdmin($studentId));
        self::assertNull($model->getAdminById($studentId));
        self::assertSame($gradeCount, (int) $db->fetchField(
            'SELECT COUNT(*) FROM notes n JOIN inscriptions i ON i.id = n.inscription_id WHERE i.eleve_id = ?',
            [$studentId]
        ));

        $account = $db->fetchRow('SELECT actif, supprime_le FROM utilisateurs WHERE id = ?', [$userId]);
        self::assertNotNull($account);
        self::assertSame(0, (int) $account['actif']);
        self::assertNotNull($account['supprime_le']);
    }
}
