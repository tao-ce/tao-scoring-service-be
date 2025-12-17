<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250218070223 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add sequences for deliveries and items';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deliveries ALTER id SET DEFAULT nextval(\'deliveries_id_seq\')');
        $this->addSql('ALTER TABLE delivery_executions ALTER id SET DEFAULT nextval(\'delivery_executions_id_seq\')');
        $this->addSql('ALTER TABLE response_handlers ALTER id SET DEFAULT nextval(\'response_handlers_id_seq\')');
        $this->addSql('ALTER TABLE scorable_item_schedules ALTER id SET DEFAULT nextval(\'scorable_item_schedules_id_seq\')');
        $this->addSql('ALTER TABLE scorable_items ALTER id SET DEFAULT nextval(\'scorable_items_id_seq\')');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deliveries ALTER id DROP DEFAULT');
        $this->addSql('ALTER TABLE delivery_executions ALTER id DROP DEFAULT');
        $this->addSql('ALTER TABLE response_handlers ALTER id DROP DEFAULT');
        $this->addSql('ALTER TABLE scorable_item_schedules ALTER id DROP DEFAULT');
        $this->addSql('ALTER TABLE scorable_items ALTER id DROP DEFAULT');
    }
}
