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

    public function testPasswordResetRequestPageRendersEmailFormAndCsrfToken(): void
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
        $app->expects($this->once())->method('render')->with(
            'auth/passwordResetRequest',
            $this->callback(static function (array $data): bool {
                return $data['csrf'] === 'csrf-token'
                    && $data['error'] === null
                    && $data['message'] === null
                    && $data['old']['email'] === '';
            })
        );

        $db = $this->getMockBuilder(SimplePdo::class)->disableOriginalConstructor()->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'delete'])
            ->getMock();
        $session->expects($this->exactly(3))->method('get')->willReturnMap([
            ['user', null],
            ['auth_reset_request_flash', null],
            ['csrf', 'csrf-token'],
        ]);
        $session->expects($this->once())->method('delete')->with('auth_reset_request_flash');

        (new AuthController($app, $db, $session, new Config([])))->showPasswordResetRequest();
    }

    public function testPasswordResetRequestFormExplainsEmailSendingIsNotConfigured(): void
    {
        $request = new \stdClass();
        $request->data = (object) ['csrf' => 'csrf-token', 'email' => 'student@example.test'];

        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects($this->once())->method('header');
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'redirect'])
            ->getMock();
        $app->expects($this->once())->method('request')->willReturn($request);
        $app->expects($this->once())->method('response')->willReturn($response);
        $app->expects($this->once())->method('redirect')->with('/mot-de-passe-oublie');

        $db = $this->getMockBuilder(SimplePdo::class)->disableOriginalConstructor()->getMock();
        $db->expects($this->never())->method('fetchRow');
        $db->expects($this->never())->method('runQuery');
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->expects($this->exactly(2))->method('get')->willReturnMap([
            ['csrf', 'csrf-token'],
            ['auth_reset_last_request_at', null],
        ]);
        $session->expects($this->exactly(2))->method('set')->willReturnCallback(
            static function (string $key, $value): void {
                if ($key === 'auth_reset_request_flash') {
                    self::assertSame('Le service d’envoi des e-mails n’est pas configuré.', $value['message']);
                }
            }
        );

        (new AuthController($app, $db, $session, new Config([])))->submitPasswordResetRequest();
    }

    public function testDevelopmentRequestShowsDirectLinkAndStoresOnlyItsHash(): void
    {
        $request = new \stdClass();
        $request->data = (object) ['csrf' => 'csrf-token', 'email' => 'student@example.test'];
        $response = $this->getMockBuilder(\flight\net\Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects($this->once())->method('header');
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'redirect'])
            ->getMock();
        $app->expects($this->once())->method('request')->willReturn($request);
        $app->expects($this->once())->method('response')->willReturn($response);
        $app->expects($this->once())->method('redirect')->with('/mot-de-passe-oublie');

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['fetchRow', 'runQuery', 'beginTransaction', 'commit', 'inTransaction', 'rollBack'])
            ->getMock();
        $db->expects($this->exactly(2))->method('fetchRow')->willReturnOnConsecutiveCalls(
            new Collection(['id' => 42]),
            new Collection(['total' => 0])
        );
        $db->expects($this->once())->method('beginTransaction')->willReturn(true);
        $db->expects($this->once())->method('commit')->willReturn(true);
        $statement = $this->getMockBuilder(\PDOStatement::class)
            ->disableOriginalConstructor()
            ->getMock();
        $storedHash = null;
        $storedExpiry = null;
        $db->expects($this->exactly(2))->method('runQuery')->willReturnCallback(
            static function (string $sql, array $params) use (&$storedHash, &$storedExpiry, $statement) {
                if (strpos($sql, 'INSERT INTO jetons_reinitialisation') !== false) {
                    self::assertSame(42, $params[0]);
                    $storedHash = $params[1];
                    $storedExpiry = $params[2];
                    self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $storedHash);
                }
                return $statement;
            }
        );

        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();
        $session->expects($this->exactly(2))->method('get')->willReturnMap([
            ['csrf', 'csrf-token'],
            ['auth_reset_last_request_at', null],
        ]);
        $flash = null;
        $session->expects($this->exactly(2))->method('set')->willReturnCallback(
            static function (string $key, $value) use (&$flash): void {
                if ($key === 'auth_reset_request_flash') {
                    $flash = $value;
                }
            }
        );

        (new AuthController(
            $app,
            $db,
            $session,
            new Config(['app' => ['env' => 'development', 'base_url' => '/school']])
        ))->submitPasswordResetRequest();

        self::assertIsArray($flash);
        $resetLink = $flash['resetLink'] ?? null;
        self::assertIsString($resetLink);
        self::assertMatchesRegularExpression('#^/school/reinitialiser-mot-de-passe/[a-f0-9]{64}$#', $resetLink);
        self::assertSame(hash('sha256', basename($resetLink)), $storedHash);
        self::assertIsString($storedExpiry);
        $expiresAt = strtotime($storedExpiry);
        self::assertIsInt($expiresAt);
        self::assertGreaterThanOrEqual(time() + 3590, $expiresAt);
        self::assertLessThanOrEqual(time() + 3600, $expiresAt);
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

}
