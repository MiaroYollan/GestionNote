<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AdminMiddleware;
use App\Middleware\EleveMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\StaffMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class RoleMiddlewareTest extends TestCase
{
    /**
     * @dataProvider roleAccessCases
     * @param class-string<RoleMiddleware> $middlewareClass
     * @param string $role
     * @param bool $allowed
     */
    public function testRoleMiddlewareAllowsOnlyItsConfiguredRoles(
        string $middlewareClass,
        string $role,
        bool $allowed
    ): void {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();

        $session->expects($this->once())
            ->method('get')
            ->with('user')
            ->willReturn(['id' => 4, 'role' => $role]);

        if ($allowed) {
            $app->expects($this->never())->method('halt');
        } else {
            $app->expects($this->once())
                ->method('halt')
                ->with(403, 'Accès refusé.');
        }

        $middleware = new $middlewareClass($app, $session);
        $middleware->before([]);
    }

    /** @return array<string, array{class-string<RoleMiddleware>, string, bool}> */
    public static function roleAccessCases(): array
    {
        return [
            'admin allows admin area' => [AdminMiddleware::class, 'admin', true],
            'teacher denied from admin area' => [AdminMiddleware::class, 'professeur', false],
            'student denied from admin area' => [AdminMiddleware::class, 'eleve', false],
            'teacher allows staff area' => [StaffMiddleware::class, 'professeur', true],
            'admin allows staff area' => [StaffMiddleware::class, 'admin', true],
            'student denied from staff area' => [StaffMiddleware::class, 'eleve', false],
            'student allows own area' => [EleveMiddleware::class, 'eleve', true],
            'teacher denied from student area' => [EleveMiddleware::class, 'professeur', false],
            'admin denied from student area' => [EleveMiddleware::class, 'admin', false],
        ];
    }
}
