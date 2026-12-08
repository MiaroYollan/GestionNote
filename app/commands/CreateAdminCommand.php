<?php

declare(strict_types=1);

namespace App\Command;

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Env;
use flight\commands\AbstractBaseCommand;
use flight\database\SimplePdo;
use PDOException;

/** Create an administrator account without storing a password in source. */
final class CreateAdminCommand extends AbstractBaseCommand
{
    /** @param array<string,mixed> $config */
    public function __construct(array $config)
    {
        parent::__construct('create-admin', 'Create an administrator account interactively', $config);
    }

    public function execute(): void
    {
        $io = $this->io();
        $projectRoot = getcwd();
        if ($projectRoot === false) {
            $io->error('Unable to determine project root.', true);
            return;
        }

        $email = strtolower(trim((string) $io->prompt('Adresse e-mail administrateur')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $io->error('Adresse e-mail invalide.', true);
            return;
        }

        $password = (string) $io->promptHidden('Mot de passe (12 caractères minimum)', static function ($value): string {
            $password = (string) $value;
            if (strlen($password) < 12) {
                throw new \InvalidArgumentException('Le mot de passe doit contenir au moins 12 caractères.');
            }
            return $password;
        });
        $confirmation = (string) $io->promptHidden('Confirmer le mot de passe');
        if (!hash_equals($password, $confirmation)) {
            $io->error('Les mots de passe ne correspondent pas.', true);
            return;
        }

        try {
            $configPath = $projectRoot . DIRECTORY_SEPARATOR . 'app'
                . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
            Env::load($projectRoot . DIRECTORY_SEPARATOR . '.env');
            $fileConfig = require $configPath;
            if (!is_array($fileConfig)) {
                throw new \RuntimeException('app/config/config.php must return an array.');
            }
            $appConfig = new Config(Config::mergeEnv($fileConfig, $_ENV));
            $db = DatabaseFactory::create($appConfig);
            $this->createAdminAccount($db, $email, $password);
            $io->ok('Compte administrateur créé. Vous pouvez maintenant vous connecter.', true);
        } catch (PDOException $e) {
            $io->error(strpos($e->getMessage(), 'UNIQUE') !== false
                ? 'Cette adresse e-mail possède déjà un compte.'
                : 'Création impossible. Vérifiez que les migrations sont appliquées.', true);
        } catch (\Throwable $e) {
            $io->error($e->getMessage(), true);
        }
    }

    public function createAdminAccount(SimplePdo $db, string $email, string $password): void
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Adresse e-mail invalide.');
        }
        if (strlen($password) < 12) {
            throw new \InvalidArgumentException('Le mot de passe doit contenir au moins 12 caractères.');
        }

        $db->runQuery(
            "INSERT INTO utilisateurs (email, mot_de_passe_hash, role_id, email_verifie)
             VALUES (?, ?, (SELECT id FROM roles WHERE nom = 'admin'), 1)",
            [$email, password_hash($password, PASSWORD_DEFAULT)]
        );
    }
}
