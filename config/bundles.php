<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

return [
    Symfony\Bundle\FrameworkBundle\FrameworkBundle::class => ['all' => true],
    League\FlysystemBundle\FlysystemBundle::class => ['all' => true],
    Symfony\Bundle\MonologBundle\MonologBundle::class => ['all' => true],
    OAT\Bundle\CorrelationIdsBundle\CorrelationIdsBundle::class => ['all' => true],
    Doctrine\Bundle\DoctrineBundle\DoctrineBundle::class => ['all' => true],
    Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle::class => ['all' => true],
    Doctrine\Bundle\FixturesBundle\DoctrineFixturesBundle::class => ['dev' => true, 'test' => true],
    PetitPress\GpsMessengerBundle\GpsMessengerBundle::class => ['all' => true],
    OAT\Bundle\HealthCheckBundle\HealthCheckBundle::class => ['all' => true],
    OAT\Bundle\EnvironmentManagementClientBundle\EnvironmentManagementClientBundle::class => ['all' => true],
    OAT\Bundle\GraderMessengerBridgeBundle\GraderMessengerBridgeBundle::class => ['all' => true],
];
