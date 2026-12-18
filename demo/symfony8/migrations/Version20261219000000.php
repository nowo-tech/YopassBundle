<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * 2.5.0: the client API's Idempotency-Key records (`<table_prefix>client_idempotency`). Generated with
 * doctrine:migrations:diff on MySQL 8.0; the key columns compare byte for byte (binary NO PAD collation).
 */
final class Version20261219000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Yopass 2.5.0: client API idempotency records';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE yopass_client_idempotency (token_id VARCHAR(128) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_0900_bin`, idempotency_key VARCHAR(128) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_0900_bin`, user_id VARCHAR(128) CHARACTER SET utf8mb4 NOT NULL COLLATE `utf8mb4_0900_bin`, body_hash CHAR(64) NOT NULL, route VARCHAR(16) NOT NULL, share_id VARCHAR(36) DEFAULT NULL, status SMALLINT NOT NULL, created_at DATETIME NOT NULL, INDEX yopass_client_idempotency_created_at_idx (created_at), INDEX yopass_client_idempotency_user_idx (user_id), PRIMARY KEY (token_id, idempotency_key)) DEFAULT CHARACTER SET utf8mb4');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE yopass_client_idempotency');
    }
}
