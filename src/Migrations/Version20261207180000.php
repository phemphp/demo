<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove the WIP limit of a column';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE board_column DROP wip_limit');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE board_column ADD wip_limit INT DEFAULT NULL');
    }
}
