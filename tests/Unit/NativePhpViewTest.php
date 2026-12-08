<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\template\View;
use PHPUnit\Framework\TestCase;

class NativePhpViewTest extends TestCase
{
    public function testLoginViewEscapesMessagesAndUsesSharedBaseUrl(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set([
            'base_url' => '/app/',
        ]);

        ob_start();
        $view->render('auth/login', [
            'error' => '<b>untrusted</b>',
            'old' => ['email' => ''],
            'csrf' => 'test-token',
        ]);
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertStringContainsString('&lt;b&gt;untrusted&lt;/b&gt;', $html);
        self::assertStringContainsString('href="/app/register"', $html);
        self::assertStringNotContainsString('<b>untrusted</b>', $html);
    }
}
