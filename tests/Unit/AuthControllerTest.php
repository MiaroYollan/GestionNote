<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testShowLoginStoresCsrfInFlightSessionAndRendersIt(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();
        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->expects($this->exactly(2))
            ->method('get')
            ->willReturnMap([
                ['user', null],
                ['csrf', null],
            ]);
        $session->expects($this->once())
            ->method('set')
            ->with(
                'csrf',
                $this->callback(static function (string $token): bool {
                    return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
                })
            );
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/login',
                $this->callback(static function (array $data): bool {
                    return isset($data['csrf']) && strlen($data['csrf']) === 64;
                })
            );

        $controller = new AuthController($app, $db, $session);
        $controller->showLogin();
    }
}