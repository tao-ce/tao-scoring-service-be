<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Domain\Entity\DeliveryExecution;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20220607122939 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Adding `sent` status to delivery execution';
    }

    public function up(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        $this->addSql(sprintf(
            'UPDATE delivery_executions SET status = \'%s\' WHERE status = \'%s\'',
            DeliveryExecution::STATUS_SENT,
            DeliveryExecution::STATUS_PENDING
        ));
    }

    public function down(Schema $schema): void
    {
        $this->abortIf(
            'postgresql' !== $this->connection->getDatabasePlatform()->getName(),
            'Migration can only be executed safely on postgresql.'
        );

        $this->addSql(sprintf(
            'UPDATE delivery_executions SET status = \'%s\' WHERE status = \'%s\'',
            DeliveryExecution::STATUS_PENDING,
            DeliveryExecution::STATUS_SENT
        ));
    }
}
