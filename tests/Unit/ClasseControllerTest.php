<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ClasseController;
use App\Controller\EleveController;
use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\template\View;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ClasseControllerTest extends TestCase
{
    private SimplePdo $db;

    /** @var array<string, mixed> */
    private array $fetched = [];

    protected function setUp(): void
    {
        $this->db = ClasseModelTest::seededDatabase();
    }

    public function testStudentCannotOpenTheClassList(): void
    {
        $app = $this->engine(['halt' => [403, 'Accès réservé au personnel.']]);
        $controller = new ClasseController($app, $this->db, $this->session(['id' => 4, 'role' => 'eleve']), new AccessPolicy($this->db));

        $controller->index();
    }

    public function testTeacherCannotOpenAClassHeDoesNotTeach(): void
    {
        // RAKOTO n'enseigne pas en L1 Mathématiques
        $classId = $this->classId('L1 Mathématiques');
        $app = $this->engine(['halt' => [403, 'Vous ne pouvez pas consulter cette classe.']]);
        $controller = new ClasseController($app, $this->db, $this->session($this->rakoto()), new AccessPolicy($this->db));

        $controller->show((string) $classId);
    }

    public function testTeacherSeesOnlyHisClassesAsCards(): void
    {
        $app = $this->engine([]);
        $controller = new ClasseController($app, $this->db, $this->session($this->rakoto()), new AccessPolicy($this->db));

        $controller->index();

        self::assertSame(
            ['L1 Informatique', 'L2 Informatique', 'L3 Informatique', 'M1 Informatique'],
            array_column($this->fetched['classes'], 'nom')
        );
    }

    public function testClassPageIgnoresFiltersOutsideTheWhitelist(): void
    {
        $classId = $this->classId('L2 Informatique');
        // Matière « Bases de données » de L2 Info : enseignée par un autre professeur.
        $foreignSubject = (int) $this->db->fetchField(
            "SELECT e.id FROM enseignements e JOIN matieres m ON m.id = e.matiere_id
             WHERE e.classe_id = ? AND m.code = 'INFO202'",
            [$classId]
        );
        $app = $this->engine([], [
            'matiere' => (string) $foreignSubject,
            'tri' => 'DROP TABLE eleves',
            'sexe' => 'X',
            'page' => '999',
        ]);
        $controller = new ClasseController($app, $this->db, $this->session($this->rakoto()), new AccessPolicy($this->db));

        $controller->show((string) $classId);

        self::assertNull($this->fetched['matiere']);
        self::assertSame('nom', $this->fetched['filters']['tri']);
        self::assertSame('', $this->fetched['filters']['sexe']);
        self::assertSame(['Programmation web'], array_column($this->fetched['enseignements'], 'matiere'));
        self::assertSame(37, $this->fetched['total']);
        self::assertSame(2, $this->fetched['page']);
        self::assertCount(17, $this->fetched['students']);
    }

    public function testTeacherCannotOpenTheFileOfAStudentOutsideHisClasses(): void
    {
        $classId = $this->classId('L1 Mathématiques');
        $eleveId = (int) $this->db->fetchField("SELECT id FROM eleves WHERE matricule = 'TL1MATH001'");
        $app = $this->engine(
            ['halt' => [403, 'Vous ne pouvez pas consulter la fiche de cet élève.']],
            ['classe_id' => (string) $classId]
        );
        $controller = new EleveController($app, $this->db, $this->session($this->rakoto()), new AccessPolicy($this->db));

        $controller->detail((string) $eleveId);
    }

    public function testTeacherOpensTheFileOfHisStudent(): void
    {
        $classId = $this->classId('L1 Informatique');
        $eleveId = (int) $this->db->fetchField("SELECT id FROM eleves WHERE matricule = 'TL1INFO001'");
        $app = $this->engine([], ['classe_id' => (string) $classId]);
        $controller = new EleveController($app, $this->db, $this->session($this->rakoto()), new AccessPolicy($this->db));

        $controller->detail((string) $eleveId);

        self::assertSame('TL1INFO001', $this->fetched['student']['matricule']);
        self::assertCount(30, $this->fetched['notes']);
        // 5 matières × (2 semestres + année)
        self::assertCount(15, $this->fetched['averages']);
    }

    /**
     * @param array{halt?: array{0: int, 1: string}} $expect
     * @param array<string, string> $query
     * @return Engine&MockObject
     */
    private function engine(array $expect, array $query = []): Engine
    {
        // url vide : Request::init() ne fusionne alors pas $_GET dans la requête.
        $request = new Request([
            'url' => '',
            'base' => '/',
            'method' => 'GET',
            'type' => '',
            'query' => new Collection($query),
            'data' => new Collection(),
            'cookies' => new Collection(),
            'files' => new Collection(),
        ]);

        $view = $this->getMockBuilder(View::class)->onlyMethods(['fetch'])->getMock();
        $view->method('fetch')->willReturnCallback(function (string $template, ?array $data = null): string {
            $this->fetched = $data ?? [];
            return '';
        });

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt', 'render', 'request', 'redirect', 'view'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('view')->willReturn($view);

        if (isset($expect['halt'])) {
            $app->expects($this->once())->method('halt')->with($expect['halt'][0], $expect['halt'][1]);
            $app->expects($this->never())->method('render');
        } else {
            $app->expects($this->never())->method('halt');
            $app->expects($this->once())->method('render')->with('layout', $this->arrayHasKey('content'));
        }

        return $app;
    }

    /**
     * @param array<string, mixed> $user
     * @return Session&MockObject
     */
    private function session(array $user): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->method('get')->willReturnCallback(static function (string $key) use ($user) {
            return $key === 'user' ? $user : 'csrf-token';
        });

        return $session;
    }

    /** @return array<string, mixed> */
    private function rakoto(): array
    {
        $id = (int) $this->db->fetchField("SELECT id FROM utilisateurs WHERE email = 'prof.rakoto@ecole.mg'");
        return ['id' => $id, 'role' => 'professeur'];
    }

    private function classId(string $name): int
    {
        return (int) $this->db->fetchField('SELECT id FROM classes WHERE nom = ?', [$name]);
    }
}
