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
final class Version20251124201633 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Enrich ScorableElementSubmissions with NotEnoughBasisForAssessmentNote';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_element_submissions ADD not_enough_basis_for_assessment_note VARCHAR(500) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE scorable_element_submissions DROP not_enough_basis_for_assessment_note');
    }
}
