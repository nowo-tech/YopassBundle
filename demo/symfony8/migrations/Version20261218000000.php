<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * 2.4.1 (ZMO-L1): brings a fresh demo database in line with the bundle's mapping. The earlier demo migrations predate
 * the access log's `share_ref` column (1.16: the log outlives a deleted share), the ON DELETE SET NULL share link, the
 * list indexes on `created_at` / `expires_at` and the generated index names. Without it every consume failed (500) on
 * a fresh demo. Generated with doctrine:migrations:diff on MySQL 8.4; `doctrine:schema:validate` is clean afterwards.
 */
final class Version20261218000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Align the Yopass tables with the bundle mapping (access log share_ref, list indexes, index names)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE yopass_secure_shares CHANGE expires_at expires_at DATETIME NOT NULL, CHANGE created_at created_at DATETIME NOT NULL, CHANGE revoked_at revoked_at DATETIME DEFAULT NULL');
        $this->addSql('CREATE INDEX yopass_secure_shares_created_at_idx ON yopass_secure_shares (created_at)');
        $this->addSql('CREATE INDEX yopass_secure_shares_expires_at_idx ON yopass_secure_shares (expires_at)');
        $this->addSql('ALTER TABLE yopass_secure_shares RENAME INDEX idx_yopass_creator TO IDX_6144585961220EA6');
        $this->addSql('ALTER TABLE yopass_share_access_logs DROP FOREIGN KEY `FK_YOPASS_ACCESS_LOG_SHARE`');
        $this->addSql('DROP INDEX IDX_YOPASS_ACCESS_LOG_ACCESSED ON yopass_share_access_logs');
        $this->addSql('ALTER TABLE yopass_share_access_logs ADD share_ref CHAR(64) DEFAULT NULL, CHANGE share_id share_id VARCHAR(36) DEFAULT NULL, CHANGE accessed_at accessed_at DATETIME NOT NULL');
        $this->addSql('ALTER TABLE yopass_share_access_logs ADD CONSTRAINT FK_558A5CBE2AE63FDB FOREIGN KEY (share_id) REFERENCES yopass_secure_shares (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX yopass_share_access_logs_share_ref_idx ON yopass_share_access_logs (share_ref)');
        $this->addSql('ALTER TABLE yopass_share_access_logs RENAME INDEX idx_yopass_access_log_share TO IDX_558A5CBE2AE63FDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX yopass_secure_shares_created_at_idx ON yopass_secure_shares');
        $this->addSql('DROP INDEX yopass_secure_shares_expires_at_idx ON yopass_secure_shares');
        $this->addSql('ALTER TABLE yopass_secure_shares CHANGE expires_at expires_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE revoked_at revoked_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE yopass_secure_shares RENAME INDEX idx_6144585961220ea6 TO IDX_YOPASS_CREATOR');
        $this->addSql('ALTER TABLE yopass_share_access_logs DROP FOREIGN KEY FK_558A5CBE2AE63FDB');
        $this->addSql('DROP INDEX yopass_share_access_logs_share_ref_idx ON yopass_share_access_logs');
        $this->addSql('ALTER TABLE yopass_share_access_logs DROP share_ref, CHANGE accessed_at accessed_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE share_id share_id VARCHAR(36) NOT NULL');
        $this->addSql('ALTER TABLE yopass_share_access_logs ADD CONSTRAINT `FK_YOPASS_ACCESS_LOG_SHARE` FOREIGN KEY (share_id) REFERENCES yopass_secure_shares (id) ON UPDATE NO ACTION ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_YOPASS_ACCESS_LOG_ACCESSED ON yopass_share_access_logs (accessed_at)');
        $this->addSql('ALTER TABLE yopass_share_access_logs RENAME INDEX idx_558a5cbe2ae63fdb TO IDX_YOPASS_ACCESS_LOG_SHARE');
    }
}
