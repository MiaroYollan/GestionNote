<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Command\CreateAdminCommand;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class CreateAdminCommandTest extends TestCase
{
    public function testAdminAccountUsesHashedPasswordAndAdminRole(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, nom TEXT NOT NULL UNIQUE)');
        $db->exec('CREATE TABLE utilisateurs (
            id INTEGER PRIMARY KEY,
            email TEXT NOT NULL UNIQUE,
            mot_de_passe_hash TEXT NOT NULL,
            role_id INTEGER NOT NULL,
            email_verifie INTEGER NOT NULL
        )');
        $db->runQuery("INSERT INTO roles (id, nom) VALUES (1, 'admin')");

        (new CreateAdminCommand([]))->createAdminAccount($db, 'admin@example.test', 'A-long-test-password!');

        $account = $db->fetchRow(
            'SELECT u.email, u.mot_de_passe_hash, r.nom AS role
             FROM utilisateurs u JOIN roles r ON r.id = u.role_id WHERE u.email = ?',
            ['admin@example.test']
        );

        self::assertNotNull($account);
        self::assertSame('admin', $account['role']);
        self::assertTrue(password_verify('A-long-test-password!', (string) $account['mot_de_passe_hash']));
    }
}
