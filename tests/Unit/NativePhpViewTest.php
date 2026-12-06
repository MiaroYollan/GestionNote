<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\template\View;
use PHPUnit\Framework\TestCase;

class NativePhpViewTest extends TestCase
{
    public function testWelcomeViewEscapesDynamicContentAndRendersSharedGlobals(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->set([
            'csp_nonce' => 'test-nonce',
            'base_url' => '/app/',
        ]);

        ob_start();
        $view->render('welcome', [
            'message' => '<b>untrusted</b>',
            'env' => 'testing',
            'debug' => false,
        ]);
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertStringContainsString('&lt;b&gt;untrusted&lt;/b&gt;', $html);
        self::assertStringContainsString('nonce="test-nonce"', $html);
        self::assertStringContainsString('href="/app/posts"', $html);
    }
}