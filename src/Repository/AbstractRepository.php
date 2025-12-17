<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Repository;

use App\Domain\Entity\EntityInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Exception\ORMException;

abstract class AbstractRepository extends ServiceEntityRepository
{
    /** @throws ORMException */
    public function persist(EntityInterface $entity): void
    {
        $this->_em->persist($entity);
    }

    /** @throws ORMException */
    public function flush(): void
    {
        $this->_em->flush();
    }

    /** @throws ORMException */
    public function delete(EntityInterface $entity): void
    {
        $this->_em->remove($entity);
    }
}
