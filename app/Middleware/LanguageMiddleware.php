<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Model\PreferenceModel;
use App\Utils\Translator;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

final class LanguageMiddleware
{
    private Engine $app;
    private Session $session;
    private PreferenceModel $preferences;

    public function __construct(Engine $app, Session $session, SimplePdo $db)
    {
        $this->app = $app;
        $this->session = $session;
        $this->preferences = new PreferenceModel($db);
    }

    /** @param array<string, mixed> $params */
    public function before(array $params): void
    {
        $user = $this->session->get('user');
        $language = is_array($user) && isset($user['id'])
            ? $this->preferences->languageForUser((int) $user['id'])
            : 'fr';

        $this->app->view()->set([
            'language' => $language,
            't' => static fn (string $message): string => Translator::translate($message, $language),
        ]);
    }
}
