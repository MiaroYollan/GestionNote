<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\HomeController;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRedirectsGuestToLogin(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/login');
        $session->expects($this->once())
            ->method('get')
            ->with('user')
            ->willReturn(null);

        $controller = new HomeController($app, $session);
        $controller->index();
    }

    public function testIndexRedirectsAuthenticatedUserToDashboard(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();

        $app->expects($this->once())
            ->method('redirect')
            ->with('/dashboard');
        $session->expects($this->once())
            ->method('get')
            ->with('user')
            ->willReturn(['id' => 1, 'email' => 'user@example.test', 'role' => 'eleve']);

        $controller = new HomeController($app, $session);
        $controller->index();
    }
}
