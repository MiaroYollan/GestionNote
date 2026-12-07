<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Utils\AccessPolicy;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class DashboardAuthorizationTest extends TestCase
{
    /**
     * @dataProvider invalidUsers
     * @param mixed $user
     */
    public function testInvalidSessionRoleCannotFallThroughToAdminDashboard($user): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt', 'render'])
            ->getMock();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Accès refusé.');
        $app->expects($this->never())->method('render');

        $db = $this->createMock(SimplePdo::class);
        $db->expects($this->never())->method('fetchRow');
        $db->expects($this->never())->method('fetchAll');
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->expects($this->once())->method('get')->with('user')->willReturn($user);

        $controller = new DashboardController($app, $db, $session, new AccessPolicy($db));
        $controller->index();
    }

    /** @return array<string, array{mixed}> */
    public static function invalidUsers(): array
    {
        return [
            'no session user' => [null],
            'unknown role' => [['id' => 3, 'role' => 'auditeur']],
            'missing role' => [['id' => 3]],
        ];
    }
}
