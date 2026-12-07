<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class AccessPolicyTest extends TestCase
{
    public function testStudentCanViewOnlyTheirOwnProfile(): void
    {
        $db = $this->createMock(SimplePdo::class);
        $db->expects($this->exactly(2))
            ->method('fetchRow')
            ->with(
                'SELECT id FROM eleves WHERE utilisateur_id = ? AND supprime_le IS NULL',
                [21]
            )
            ->willReturn(new Collection(['id' => 7]));

        $policy = new AccessPolicy($db);
        $student = ['id' => 21, 'role' => 'eleve'];

        self::assertTrue($policy->canViewEleve($student, 7));
        self::assertFalse($policy->canViewEleve($student, 8));
    }

    public function testTeacherCanViewStudentsOnlyInTheirClasses(): void
    {
        $db = $this->createMock(SimplePdo::class);
        $db->expects($this->exactly(4))
            ->method('fetchRow')
            ->willReturnCallback(static function (string $sql, array $params): ?Collection {
                if (strpos($sql, 'SELECT id FROM professeurs') === 0) {
                    return new Collection(['id' => 5]);
                }

                self::assertStringContainsString('JOIN enseignements e ON e.classe_id = i.classe_id', $sql);
                self::assertSame(5, $params[1]);
                return $params[0] === 12 ? new Collection(['ok' => 1]) : null;
            });

        $policy = new AccessPolicy($db);
        $teacher = ['id' => 31, 'role' => 'professeur'];

        self::assertTrue($policy->canViewEleve($teacher, 12));
        self::assertFalse($policy->canViewEleve($teacher, 13));
    }

    public function testTeacherCanManageOnlyTheirOwnTeaching(): void
    {
        $db = $this->createMock(SimplePdo::class);
        $db->expects($this->exactly(4))
            ->method('fetchRow')
            ->willReturnCallback(static function (string $sql, array $params): ?Collection {
                if (strpos($sql, 'SELECT id FROM professeurs') === 0) {
                    return new Collection(['id' => 5]);
                }

                return $params === [41, 5] ? new Collection(['ok' => 1]) : null;
            });

        $policy = new AccessPolicy($db);

        self::assertTrue($policy->canManageEnseignement(
            ['id' => 31, 'role' => 'professeur'],
            41
        ));
        self::assertFalse($policy->canManageEnseignement(
            ['id' => 31, 'role' => 'professeur'],
            42
        ));
        self::assertFalse($policy->canManageEnseignement(
            ['id' => 21, 'role' => 'eleve'],
            41
        ));
    }

    public function testStudentCanViewOnlyTheirEnrolledClass(): void
    {
        $db = $this->createMock(SimplePdo::class);
        $db->expects($this->exactly(4))
            ->method('fetchRow')
            ->willReturnCallback(static function (string $sql, array $params): ?Collection {
                if (strpos($sql, 'SELECT id FROM eleves') === 0) {
                    return new Collection(['id' => 7]);
                }

                return $params === [50, 7] ? new Collection(['ok' => 1]) : null;
            });

        $policy = new AccessPolicy($db);
        $student = ['id' => 21, 'role' => 'eleve'];

        self::assertTrue($policy->canViewClasse($student, 50));
        self::assertFalse($policy->canViewClasse($student, 51));
    }

    public function testAdminCanAccessAnyPositiveResourceId(): void
    {
        $db = $this->createMock(SimplePdo::class);
        $db->expects($this->never())->method('fetchRow');

        $policy = new AccessPolicy($db);
        $admin = ['id' => 1, 'role' => 'admin'];

        self::assertTrue($policy->canViewEleve($admin, 999));
        self::assertTrue($policy->canManageEnseignement($admin, 999));
    }

    public function testAdminCanViewAnyExistingClassButNotAMissingOne(): void
    {
        $db = $this->createMock(SimplePdo::class);
        $db->expects($this->exactly(2))
            ->method('fetchRow')
            ->with('SELECT 1 FROM classes WHERE id = ?', $this->anything())
            ->willReturnCallback(static function (string $sql, array $params): ?Collection {
                return $params === [999] ? new Collection(['ok' => 1]) : null;
            });

        $policy = new AccessPolicy($db);
        $admin = ['id' => 1, 'role' => 'admin'];

        self::assertTrue($policy->canViewClasse($admin, 999));
        self::assertFalse($policy->canViewClasse($admin, 1000));
    }

    public function testUnknownRolesInvalidIdsAndMissingProfilesAreDenied(): void
    {
        $db = $this->createMock(SimplePdo::class);
        $db->expects($this->once())
            ->method('fetchRow')
            ->with(
                'SELECT id FROM eleves WHERE utilisateur_id = ? AND supprime_le IS NULL',
                [21]
            )
            ->willReturn(null);

        $policy = new AccessPolicy($db);

        self::assertFalse($policy->canViewEleve(['id' => 21, 'role' => 'auditeur'], 7));
        self::assertFalse($policy->canViewEleve(['id' => 21, 'role' => 'eleve'], 0));
        self::assertFalse($policy->canManageEnseignement(['id' => 21, 'role' => 'eleve'], 4));
        self::assertFalse($policy->canViewClasse(['role' => 'eleve'], 4));
        self::assertNull($policy->eleveIdOf(['role' => 'eleve']));
        self::assertFalse($policy->canViewEleve(['id' => 21, 'role' => 'eleve'], 7));
    }
}