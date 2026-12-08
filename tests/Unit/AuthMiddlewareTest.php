<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use flight\Engine;
use flight\net\Response;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthMiddlewareTest extends TestCase
{
    public function testAllowsUserStoredInFlightSession(): void
    {
        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects($this->once())
            ->method('header')
            ->with([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect', 'response'])
            ->getMock();
        $app->expects($this->once())->method('response')->willReturn($response);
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
