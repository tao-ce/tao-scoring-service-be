<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Domain\Entity\DeliveryExecution;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20201014071532 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Replace boolean `is_submitted` column with more verbose `status` column';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on \'postgresql\'.'
        );

        if (!$schema->hasTable('delivery_execution')) {
            return;
        }

        $this->addSql(sprintf(
            'ALTER TABLE delivery_execution ADD IF NOT EXISTS status VARCHAR(255) DEFAULT \'%s\' NOT NULL',
            DeliveryExecution::STATUS_PENDING
        ));

        if ($schema->getTable('delivery_execution')->hasColumn('is_submitted')) {
            $this->addSql(sprintf(
                'UPDATE delivery_execution SET status = \'%s\' WHERE is_submitted = true',
                DeliveryExecution::STATUS_SUBMITTED
            ));
        }

        $this->addSql('ALTER TABLE delivery_execution DROP IF EXISTS is_submitted');
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            $this->connection->getDatabasePlatform()->getName() !== 'postgresql',
            'Migration can only be executed safely on \'postgresql\'.'
        );

        if (!$schema->hasTable('delivery_execution')) {
            return;
        }

        $this->addSql('ALTER TABLE delivery_execution ADD IF NOT EXISTS is_submitted BOOLEAN DEFAULT false NOT NULL');
        $this->addSql(sprintf(
            'UPDATE delivery_execution SET is_submitted = true WHERE status = \'%s\'',
            DeliveryExecution::STATUS_SUBMITTED
        ));
        $this->addSql('ALTER TABLE delivery_execution DROP IF EXISTS status');
    }
}
