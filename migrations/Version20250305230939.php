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
final class Version20250305230939 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add new field to Delivery for DefaultLocale';
    }

    public function up(Schema $schema): void
    {

        $this->addSql('ALTER TABLE deliveries ADD default_locale VARCHAR(25) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE deliveries DROP default_locale');
    }
}
