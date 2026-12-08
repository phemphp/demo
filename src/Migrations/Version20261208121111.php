<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261208121111 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove the time step of the last code of a user: the firewall keeps the used codes';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE "user" DROP totp_last_step');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE "user" ADD totp_last_step INT DEFAULT NULL');
    }
}
