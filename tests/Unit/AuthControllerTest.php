<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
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

        $controller = new AuthController($app, $db, $session, new Config([]));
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

        (new AuthController($app, $db, $session, new Config([])))->register();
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

        (new AuthController($app, $db, $session, new Config([])))->showRegister();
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

        (new AuthController($app, $db, $session, new Config([])))->showRegister();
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

        (new AuthController($app, $db, $session, new Config([])))->logout();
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

        (new AuthController($app, $db, $session, new Config([])))->logout();
    }

    public function testPasswordResetRequestUsesSameMessageForUnknownAddresses(): void
    {
        $request = new \stdClass();
        $request->data = (object) ['csrf' => 'expected-token', 'email' => 'unknown@example.test'];
        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'redirect'])
            ->getMock();
        $app->expects($this->once())->method('request')->willReturn($request);
        $app->expects($this->once())->method('response')->willReturn($response);
        $response->expects($this->once())->method('header');
        $app->expects($this->once())->method('redirect')->with('/mot-de-passe-oublie');

        $db = $this->getMockBuilder(SimplePdo::class)->disableOriginalConstructor()->getMock();
        $db->expects($this->once())->method('fetchRow')->willReturn(null);
        $db->expects($this->never())->method('runQuery');

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->expects($this->exactly(2))->method('get')->willReturnMap([
            ['csrf', 'expected-token'],
            ['auth_reset_last_request_at', null],
        ]);
        $session->expects($this->exactly(2))->method('set')->willReturnCallback(
            static function (string $key, $value): void {
                if ($key === 'auth_reset_flash') {
                    self::assertSame(
                        'Si cette adresse est associée à un compte, un lien de réinitialisation sera envoyé.',
                        $value['message']
                    );
                }
            }
        );

        (new AuthController($app, $db, $session, new Config([])))->requestPasswordReset();
    }

    public function testPasswordResetRequestStoresOnlyTheTokenHashAndShowsLinkOnPageInDevelopment(): void
    {
        $request = new \stdClass();
        $request->data = (object) ['csrf' => 'expected-token', 'email' => 'student@example.test'];
        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'redirect'])
            ->getMock();
        $app->expects($this->once())->method('request')->willReturn($request);
        $app->expects($this->once())->method('response')->willReturn($response);
        $response->expects($this->once())->method('header');
        $app->expects($this->once())->method('redirect')->with('/mot-de-passe-oublie');

        $db = $this->getMockBuilder(SimplePdo::class)->disableOriginalConstructor()->getMock();
        $db->expects($this->exactly(2))->method('fetchRow')->willReturnCallback(
            static function (string $sql): ?Collection {
                return strpos($sql, 'COUNT(*)') !== false
                    ? new Collection(['total' => 0])
                    : new Collection(['id' => 42]);
            }
        );
        $queryCount = 0;
        $storedHash = null;
        $statement = $this->getMockBuilder(\PDOStatement::class)
            ->disableOriginalConstructor()
            ->getMock();
        $db->expects($this->exactly(2))->method('runQuery')->willReturnCallback(
            static function (string $sql, array $params) use (&$queryCount, &$storedHash, $statement) {
                $queryCount++;
                if ($queryCount === 2) {
                    self::assertSame(42, $params[0]);
                    self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $params[1]);
                    $storedHash = $params[1];
                }
                return $statement;
            }
        );

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->expects($this->exactly(2))->method('get')->willReturnMap([
            ['csrf', 'expected-token'],
            ['auth_reset_last_request_at', null],
        ]);
        $flash = null;
        $session->expects($this->exactly(2))->method('set')->willReturnCallback(
            static function (string $key, $value) use (&$flash): void {
                if ($key === 'auth_reset_flash') {
                    $flash = $value;
                }
            }
        );

        (new AuthController(
            $app,
            $db,
            $session,
            new Config(['app' => ['base_url' => '/school', 'env' => 'development']])
        ))->requestPasswordReset();
        self::assertIsArray($flash);
        $resetLink = $flash['resetLink'] ?? null;
        self::assertIsString($resetLink);
        self::assertMatchesRegularExpression(
            '#^/school/reinitialiser-mot-de-passe/[a-f0-9]{64}$#',
            $resetLink
        );
        self::assertSame(hash('sha256', basename($resetLink)), $storedHash);
    }

    public function testExpiredOrUsedResetTokenDoesNotRenderPasswordForm(): void
    {
        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects($this->once())->method('header');
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response', 'render'])
            ->getMock();
        $app->expects($this->once())->method('response')->willReturn($response);
        $app->expects($this->once())->method('render')->with(
            'auth/passwordReset',
            $this->callback(static function (array $data): bool {
                return $data['validToken'] === false
                    && $data['error'] === 'Ce lien est invalide, expiré ou a déjà été utilisé.';
            })
        );

        $db = $this->getMockBuilder(SimplePdo::class)->disableOriginalConstructor()->getMock();
        $db->expects($this->once())->method('fetchRow')->willReturn(null);
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'delete', 'set'])
            ->getMock();
        $session->expects($this->exactly(2))->method('get')->willReturnMap([
            ['auth_password_reset_flash', null],
            ['csrf', 'csrf-token'],
        ]);
        $session->expects($this->once())->method('delete')->with('auth_password_reset_flash');

        (new AuthController(
            $app,
            $db,
            $session,
            new Config([])
        ))->showPasswordReset(str_repeat('a', 64));
    }
}
