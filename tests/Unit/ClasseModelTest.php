<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\ClasseModel;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

/**
 * Charge schema.sql + seed.sql + seed_test.sql dans une base SQLite en mémoire
 * et vérifie les requêtes de l'espace professeur sur ce jeu de données connu.
 */
class ClasseModelTest extends TestCase
{
    private SimplePdo $db;
    private ClasseModel $model;

    protected function setUp(): void
    {
        $this->db = self::seededDatabase();
        $this->model = new ClasseModel($this->db);
    }

    public static function seededDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $root = dirname(__DIR__, 2) . '/sql/';
        foreach (['schema.sql', 'seed.sql', 'seed_test.sql'] as $file) {
            $sql = file_get_contents($root . $file);
            self::assertIsString($sql);
            $db->exec($sql);
        }

        return $db;
    }

    public function testSeedTestDataIsLargeAndReplayable(): void
    {
        $eleves = (int) $this->db->fetchField('SELECT COUNT(*) FROM eleves');
        $notes = (int) $this->db->fetchField('SELECT COUNT(*) FROM notes');
        self::assertGreaterThanOrEqual(200, $eleves);
        self::assertGreaterThanOrEqual(5000, $notes);

        $sql = file_get_contents(dirname(__DIR__, 2) . '/sql/seed_test.sql');
        self::assertIsString($sql);
        $this->db->exec($sql);

        self::assertSame($eleves, (int) $this->db->fetchField('SELECT COUNT(*) FROM eleves'));
        self::assertSame($notes, (int) $this->db->fetchField('SELECT COUNT(*) FROM notes'));
    }

    public function testSummariesOnlyCountActiveStudentsAndTheTeachersSubjects(): void
    {
        $rakoto = $this->profId('prof.rakoto@ecole.mg');
        $l1 = $this->classId('L1 Informatique');

        $cards = $this->model->summaries([$l1], $rakoto);

        self::assertCount(1, $cards);
        self::assertSame('L1 Informatique', $cards[0]['nom']);
        // 45 inscrits dont 1 abandon
        self::assertSame(44, (int) $cards[0]['effectif']);
        self::assertSame('Algorithmique', $cards[0]['matieres']);
        self::assertSame(6, (int) $cards[0]['evaluations']);
        self::assertNotNull($cards[0]['moyenne']);
    }

    public function testTeacherOnlySeesHisOwnSubjectsInAClass(): void
    {
        $l2 = $this->classId('L2 Informatique');

        $mine = $this->model->enseignements($l2, $this->profId('prof.rakoto@ecole.mg'));
        $all = $this->model->enseignements($l2, null);

        self::assertSame(['Programmation web'], array_column($mine, 'matiere'));
        self::assertCount(5, $all);
    }

    public function testFiltersSortAndPaginationStayConsistent(): void
    {
        $classId = $this->classId('L1 Informatique');
        $ids = $this->ids($this->model->enseignements($classId, null));
        $filters = $this->filters();

        $all = $this->model->students($classId, $ids, $filters, 1, 100);
        self::assertSame(44, $all['total']);
        self::assertCount(44, $all['rows']);

        $page1 = $this->model->students($classId, $ids, $filters, 1, 20);
        $page3 = $this->model->students($classId, $ids, $filters, 3, 20);
        self::assertSame(44, $page1['total']);
        self::assertCount(20, $page1['rows']);
        self::assertCount(4, $page3['rows']);
        self::assertSame(
            array_slice(array_column($all['rows'], 'id'), 40),
            array_column($page3['rows'], 'id')
        );

        $girls = $this->model->students($classId, $ids, ['sexe' => 'F'] + $filters, 1, 100);
        self::assertGreaterThan(0, $girls['total']);
        self::assertLessThan(44, $girls['total']);
        self::assertSame(['F'], array_values(array_unique(array_column($girls['rows'], 'sexe'))));

        $redoublants = $this->model->students($classId, $ids, ['statut' => 'redoublant'] + $filters, 1, 100);
        self::assertSame(5, $redoublants['total']);

        $passing = $this->model->students($classId, $ids, ['resultat' => 'reussite'] + $filters, 1, 100);
        $failing = $this->model->students($classId, $ids, ['resultat' => 'echec'] + $filters, 1, 100);
        self::assertSame(44, $passing['total'] + $failing['total']);
        foreach ($passing['rows'] as $row) {
            self::assertGreaterThanOrEqual(10.0, (float) $row['moyenne']);
        }

        $best = $this->model->students($classId, $ids, ['tri' => 'moyenne_desc'] + $filters, 1, 100);
        $averages = array_map('floatval', array_column($best['rows'], 'moyenne'));
        $sorted = $averages;
        rsort($sorted);
        self::assertSame($sorted, $averages);

        $search = $this->model->students($classId, $ids, ['q' => 'TL1INFO007'] + $filters, 1, 100);
        self::assertSame(1, $search['total']);
        self::assertSame('TL1INFO007', $search['rows'][0]['matricule']);
    }

    public function testClassAverageMatchesTheSchemaViews(): void
    {
        $classId = $this->classId('L2 Informatique');
        $periode = (int) $this->db->fetchField("SELECT id FROM periodes WHERE libelle = 'Semestre 1'");
        $ids = $this->ids($this->model->enseignements($classId, null));

        $stats = $this->model->stats($classId, $ids, $periode);

        $expected = $this->db->fetchRow(
            "SELECT ROUND(AVG(mg.moyenne_generale), 2) AS moyenne, COUNT(*) AS notes
             FROM v_moyennes_generales mg
             JOIN inscriptions i ON i.id = mg.inscription_id
             WHERE mg.classe_id = ? AND mg.periode_id = ? AND i.statut IN ('inscrit', 'redoublant')",
            [$classId, $periode]
        );
        self::assertNotNull($expected);
        self::assertSame((float) $expected['moyenne'], $stats['moyenne']);
        self::assertSame((int) $expected['notes'], $stats['notes']);
        self::assertSame(37, $stats['effectif']);
    }

    public function testUnknownSubjectListMatchesNothing(): void
    {
        $classId = $this->classId('L1 Informatique');
        $result = $this->model->students($classId, [], $this->filters(), 1, 100);

        self::assertSame(44, $result['total']);
        self::assertSame([null], array_values(array_unique(array_column($result['rows'], 'moyenne'))));
    }

    /** @return array{q: string, sexe: string, statut: string, resultat: string, tri: string, periode: int|null} */
    private function filters(): array
    {
        return ['q' => '', 'sexe' => '', 'statut' => '', 'resultat' => '', 'tri' => 'nom', 'periode' => null];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, int>
     */
    private function ids(array $rows): array
    {
        return array_map('intval', array_column($rows, 'id'));
    }

    private function classId(string $name): int
    {
        return (int) $this->db->fetchField('SELECT id FROM classes WHERE nom = ?', [$name]);
    }

    private function profId(string $email): int
    {
        return (int) $this->db->fetchField(
            'SELECT p.id FROM professeurs p JOIN utilisateurs u ON u.id = p.utilisateur_id WHERE u.email = ?',
            [$email]
        );
    }
}
