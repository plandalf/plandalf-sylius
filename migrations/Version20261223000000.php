<?php

declare(strict_types=1);

namespace PlandalfMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261223000000 extends AbstractMigration
{
    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE plandalf_element (channel_id INT NOT NULL, slot VARCHAR(16) NOT NULL, payload TEXT NOT NULL, PRIMARY KEY(channel_id, slot), FOREIGN KEY(channel_id) REFERENCES sylius_channel(id) ON DELETE CASCADE)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE plandalf_element');
    }
}
