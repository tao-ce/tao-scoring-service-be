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
final class Version20240609210453 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        $responseHandlers = $this->connection->executeQuery('SELECT * FROM response_handlers')->fetchAllAssociative();

        foreach ($responseHandlers as $responseHandler) {
            $processingRules = json_decode( $responseHandler['processing_rules'], true);

            foreach($processingRules as $key => $processingRule) {
                if(array_key_exists('schedule', $processingRule) && null === $processingRule['schedule']) {
                    $processingRules[$key]['schedule'] = '* * * * *';
                }
            }
            $this->connection->executeQuery(
                'UPDATE response_handlers SET processing_rules=:processingRules where id=:id',
                ['id' => $responseHandler['id'], 'processingRules' => json_encode($processingRules)]);
        }
    }

    public function down(Schema $schema): void
    {

    }
}
