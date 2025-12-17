<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2024 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\DeliveryExecution;

use Doctrine\ORM\EntityManagerInterface;

class DeliveryExecutionTransaction
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
    }

    public function beginTransaction(): void
    {
        $this->em->beginTransaction();
    }

    public function commitTransaction(): void
    {
        $this->em->commit();
    }

    public function rollbackTransaction(): void
    {
        $this->em->rollback();
    }
}
