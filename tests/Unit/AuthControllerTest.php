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
        $response = $this->getMockBuilder(\flight\net\Response::class)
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
            ->addMethods(['render', 'response'])
            ->getMock();
        $app->expects($this->once())->method('response')->willReturn($response);
        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])
            ->getMock();

        $session->expects($this->exactly(3))
            ->method('get')
            ->willReturnMap([
                ['user', null],
                ['auth_login_flash', null],
                ['csrf', null],
            ]);
        $session->expects($this->once())->method('delete')->with('auth_login_flash');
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

    public function testRegisterValidationRedirectsInsteadOfReturningPostResponse(): void
    {
        $request = new \stdClass();
        $request->data = (object) [
            'csrf' => 'valid-token',
            'nom' => '',
            'prenom' => '',
            'email' => 'invalid',
            'password' => 'short',
            'password_confirm' => 'different',
        ];

        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects($this->once())->method('header');
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'redirect', 'render'])
            ->getMock();
        $app->expects($this->once())->method('response')->willReturn($response);
        $app->expects($this->once())->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/register');
        $app->expects($this->never())->method('render');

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
                ['csrf', 'valid-token'],
            ]);
        $session->expects($this->once())
            ->method('set')
            ->with(
                'auth_register_flash',
                $this->callback(static function (array $flash): bool {
                    return isset($flash['errors'], $flash['old'])
                        && in_array('Adresse e-mail invalide.', $flash['errors'], true)
                        && $flash['old']['email'] === 'invalid';
                })
            );

        (new AuthController($app, $db, $session))->register();
    }

    public function testRegisterGetConsumesErrorsAfterPostRedirect(): void
    {
        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects($this->once())->method('header');
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response', 'redirect'])
            ->getMock();
        $app->expects($this->once())->method('response')->willReturn($response);
        $app->expects($this->never())->method('redirect');
        $app->expects($this->once())
            ->method('render')
            ->with('auth/register', $this->callback(static function (array $data): bool {
                return in_array('Adresse e-mail invalide.', $data['errors'], true)
                    && $data['old']['email'] === 'invalid';
            }));

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'delete'])
            ->getMock();
        $session->expects($this->exactly(3))
            ->method('get')
            ->willReturnOnConsecutiveCalls(
                null,
                [
                    'errors' => ['Adresse e-mail invalide.'],
                    'old' => ['nom' => '', 'prenom' => '', 'email' => 'invalid'],
                ],
                'test-token'
            );
        $session->expects($this->once())->method('delete')->with('auth_register_flash');

        (new AuthController($app, $db, $session))->showRegister();
    }

    public function testAuthenticatedUserCannotOpenRegisterPageAndIsRedirectedToDashboard(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'response', 'redirect'])
            ->getMock();
        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $app->expects($this->once())->method('response')->willReturn($response);
        $response->expects($this->once())->method('header');
        $app->expects($this->once())->method('redirect')->with('/dashboard');
        $app->expects($this->never())->method('render');

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();
        $session->expects($this->once())
            ->method('get')
            ->with('user')
            ->willReturn(['id' => 1, 'role' => 'eleve']);

        (new AuthController($app, $db, $session))->showRegister();
    }

    public function testLogoutRejectsMissingOrInvalidCsrfToken(): void
    {
        $request = new \stdClass();
        $request->data = (object) ['csrf' => 'invalid-token'];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'halt', 'redirect'])
            ->getMock();
        $app->expects($this->once())->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton de sécurité invalide.');
        $app->expects($this->never())->method('redirect');

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'clear', 'regenerate', 'commit'])
            ->getMock();
        $session->expects($this->once())
            ->method('get')
            ->with('csrf')
            ->willReturn('expected-token');
        $session->expects($this->never())->method('clear');
        $session->expects($this->never())->method('regenerate');
        $session->expects($this->never())->method('commit');

        (new AuthController($app, $db, $session))->logout();
    }

    public function testLogoutClearsSessionAndRotatesItsIdAfterValidCsrf(): void
    {
        $request = new \stdClass();
        $request->data = (object) ['csrf' => 'expected-token'];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'halt', 'redirect'])
            ->getMock();
        $app->expects($this->once())->method('request')->willReturn($request);
        $app->expects($this->never())->method('halt');
        $app->expects($this->once())->method('redirect')->with('/login');

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'clear', 'regenerate', 'commit'])
            ->getMock();
        $session->expects($this->once())
            ->method('get')
            ->with('csrf')
            ->willReturn('expected-token');
        $session->expects($this->once())->method('clear');
        $session->expects($this->once())->method('regenerate')->with(true);
        $session->expects($this->once())->method('commit');

        (new AuthController($app, $db, $session))->logout();
    }
}
