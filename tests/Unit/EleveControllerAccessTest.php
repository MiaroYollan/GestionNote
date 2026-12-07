<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\EleveController;
use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class EleveControllerAccessTest extends TestCase
{
    public function testStudentCannotChangeTheUrlIdToViewAnotherStudent(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt', 'json'])
            ->getMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Accès refusé.');
        $app->expects($this->never())->method('json');

        $db = $this->createMock(SimplePdo::class);
        $db->expects($this->once())
            ->method('fetchRow')
            ->with(
                'SELECT id FROM eleves WHERE utilisateur_id = ? AND supprime_le IS NULL',
                [21]
            )
            ->willReturn(new Collection(['id' => 7]));
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->expects($this->once())
            ->method('get')
            ->with('user')
            ->willReturn(['id' => 21, 'role' => 'eleve']);

        $controller = new EleveController($app, $db, $session, new AccessPolicy($db));
        $controller->show('8');
    }
}
