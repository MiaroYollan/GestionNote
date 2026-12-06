<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthMiddlewareTest extends TestCase
{
    public function testAllowsUserStoredInFlightSession(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();

        $session->expects($this->once())
            ->method('get')
            ->with('user')
            ->willReturn(['id' => 12, 'email' => 'user@example.test', 'role' => 'eleve']);
        $app->expects($this->never())->method('redirect');

        $middleware = new AuthMiddleware($app, $session);
        $middleware->before([]);

        $this->addToAssertionCount(1);
    }
}