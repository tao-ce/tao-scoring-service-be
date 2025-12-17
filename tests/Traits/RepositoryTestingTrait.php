<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Traits;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\Persistence\ManagerRegistry;

trait RepositoryTestingTrait
{
    /** @var ServiceEntityRepositoryInterface */
    private $subject;

    protected function setUpRepository(string $repositoryClass, string $entityClass): void
    {
        $classMetadataMock = $this->createMock(ClassMetadata::class);
        $entityManagerMock = $this->createMock(EntityManagerInterface::class);
        $managerRegistryMock = $this->createMock(ManagerRegistry::class);

        $entityManagerMock
            ->expects($this->once())
            ->method('getClassMetadata')
            ->with($entityClass)
            ->willReturn($classMetadataMock);

        $managerRegistryMock
            ->expects($this->once())
            ->method('getManagerForClass')
            ->with($entityClass)
            ->willReturn($entityManagerMock);

        $this->subject = new $repositoryClass($managerRegistryMock);
    }
}
