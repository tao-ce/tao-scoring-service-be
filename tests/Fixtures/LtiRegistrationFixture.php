<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\LtiPlatform;
use App\Domain\Entity\LtiRegistration;
use App\Domain\Entity\LtiTool;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class LtiRegistrationFixture extends Fixture implements DependentFixtureInterface
{
    public const LTI_REGISTRATION_1_REF = 'ltiRegistration1ref';
    public const LTI_REGISTRATION_1_ID = 'id';
    public const LTI_REGISTRATION_1_CLIENT_ID = 'client_id';
    public const LTI_REGISTRATION_1_DEPLOYMENT_IDS = ['deployment_id_1', 'deployment_id_2', 'deployment_id_3'];
    public const LTI_REGISTRATION_1_PLATFORM_JWKS_URL = 'platform_jwks_url';
    public const LTI_REGISTRATION_1_TOOL_JWKS_URL = 'tool_jwks_url';

    public function getDependencies(): array
    {
        return [
            LtiPlatformFixture::class,
            LtiToolFixture::class,
        ];
    }

    public function load(ObjectManager $manager): void
    {
        /** @var LtiPlatform $ltiPlatform */
        $ltiPlatform = $this->getReference(LtiPlatformFixture::LTI_PLATFORM_1_REF, LtiPlatform::class);
        /** @var LtiTool $ltiTool */
        $ltiTool = $this->getReference(LtiToolFixture::LTI_TOOL_1_REF, LtiPlatform::class);

        $ltiRegistration = new LtiRegistration(
            self::LTI_REGISTRATION_1_ID,
            self::LTI_REGISTRATION_1_CLIENT_ID,
            self::LTI_REGISTRATION_1_DEPLOYMENT_IDS,
            self::LTI_REGISTRATION_1_PLATFORM_JWKS_URL,
            self::LTI_REGISTRATION_1_TOOL_JWKS_URL,
            null,
            null,
            $ltiTool,
            $ltiPlatform
        );

        $manager->persist($ltiRegistration);
        $this->setReference(self::LTI_REGISTRATION_1_REF, $ltiRegistration);

        $manager->flush();
    }
}
