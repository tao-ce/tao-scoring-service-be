<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Domain\Entity\LtiPlatform;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class LtiPlatformFixture extends Fixture
{
    public const LTI_PLATFORM_1_REF = 'ltiPlatform1';
    public const LTI_PLATFORM_1_ID = 'id';
    public const LTI_PLATFORM_1_NAME = 'name';
    public const LTI_PLATFORM_1_AUDIENCE = 'audience';
    public const LTI_PLATFORM_1_OIDC_AUTHENTICATION_URL = 'oidc_authentication_url';
    public const LTI_PLATFORM_1_OAUTH2_ACCESS_TOKEN_URL = 'oauth2_access_token_url';

    public function load(ObjectManager $manager): void
    {
        $ltiPlatform = new LtiPlatform(
            self::LTI_PLATFORM_1_ID,
            self::LTI_PLATFORM_1_NAME,
            self::LTI_PLATFORM_1_AUDIENCE,
            self::LTI_PLATFORM_1_OIDC_AUTHENTICATION_URL,
            self::LTI_PLATFORM_1_OAUTH2_ACCESS_TOKEN_URL
        );

        $manager->persist($ltiPlatform);
        $this->setReference(self::LTI_PLATFORM_1_REF, $ltiPlatform);

        $manager->flush();
    }
}
