<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Traits;

use Doctrine\Common\DataFixtures\Executor\ORMExecutor;
use Doctrine\Common\DataFixtures\FixtureInterface;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use InvalidArgumentException;
use Symfony\Bridge\Doctrine\DataFixtures\ContainerAwareLoader;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @method static bootKernel
 */
trait DatabaseTestingTrait
{

    private ContainerAwareLoader $fixtureLoader;
    private ORMExecutor $fixtureExecutor;

    /**
     * Prepare database and fixture handlers for testing
     */
    protected function setUpDatabase(KernelInterface $kernel): void
    {
        $container = $kernel->getContainer();

        /** @var EntityManagerInterface $em */
        $em = $container->get('doctrine')->getManager();

        // instantiate fixture handlers
        $this->fixtureLoader = new ContainerAwareLoader($container);
        $this->fixtureExecutor = new ORMExecutor($em, new ORMPurger($em));

        // collect all available entity metadata
        $metadata = $em->getMetadataFactory()->getAllMetadata();

        // drop database and recreate tables for all entities
        $schemaTool = new SchemaTool($em);
        $schemaTool->dropDatabase();

        $schemaTool->updateSchema($metadata);
    }

    /**
     * Add fixture to the loader stack for future execution
     * @param FixtureInterface|string $fixture
     */
    protected function addFixture($fixture): void
    {
        if (is_string($fixture)) {
            $fixture = self::getContainer()->get($fixture);
        }

        if (!$fixture instanceof FixtureInterface) {
            throw new InvalidArgumentException(
                sprintf('Fixture should be either FQCN or instance object, implementing %s', FixtureInterface::class)
            );
        }

        $this->fixtureLoader->addFixture($fixture);
    }

    /**
     * Execute all loaded fixtures
     */
    protected function executeFixtures(): void
    {
        $fixtures = $this->fixtureLoader->getFixtures();
        $this->fixtureExecutor->execute($fixtures);
    }

    /**
     * Gets a doctrine entity by its reference used in a fixture file.
     */
    protected function getFixtureByReference(string $refName, string $className)
    {
        return $this->fixtureExecutor->getReferenceRepository()->getReference($refName, $className);
    }
}
