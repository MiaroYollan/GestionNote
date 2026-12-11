<?php

declare(strict_types=1);

namespace App\Utils;

final class EmailVerificationMailer
{
    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    public function send(string $email, string $token): bool
    {
        $origin = rtrim((string) $this->config->get('app.public_url', ''), '/');
        $from = (string) $this->config->get('mail.from', '');
        $parts = parse_url($origin);
        if (
            $origin === ''
            || filter_var($from, FILTER_VALIDATE_EMAIL) === false
            || filter_var($origin, FILTER_VALIDATE_URL) === false
            || !is_array($parts)
            || !isset($parts['scheme'], $parts['host'])
            || !in_array($parts['scheme'], ['https', 'http'], true)
            || (isset($parts['path']) && $parts['path'] !== '')
            || ($parts['scheme'] !== 'https' && !in_array($parts['host'], ['localhost', '127.0.0.1'], true))
        ) {
            return false;
        }

        $basePath = trim($this->config->baseUrl(), '/');
        $verificationUrl = $origin . ($basePath === '' ? '' : '/' . $basePath)
            . '/verifier-email?token=' . rawurlencode($token);
        $subject = '=?UTF-8?B?' . base64_encode('Vérification de votre adresse e-mail') . '?=';
        $message = "Bonjour,\n\nPour confirmer cette adresse e-mail et l’associer à votre compte, ouvrez ce lien :\n"
            . $verificationUrl
            . "\n\nCe lien expire dans 24 heures. Si vous n’êtes pas à l’origine de cette demande, ignorez ce message.\n";
        $headers = "From: Mes notes <" . $from . ">\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit";

        try {
            return mail($email, $subject, $message, $headers);
        } catch (\Throwable $error) {
            return false;
        }
    }
}
