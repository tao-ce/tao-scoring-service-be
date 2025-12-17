<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Fixtures;

use App\Domain\Entity\LtiTool;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class LtiToolFixture extends Fixture
{
    public const LTI_TOOL_1_REF = 'ltiTool1';
    public const LTI_TOOL_1_ID = 'id';
    public const LTI_TOOL_1_NAME = 'name';
    public const LTI_TOOL_1_AUDIENCE = 'audience';
    public const LTI_TOOL_1_OIDC_INITIATION_URL = 'oidc_initiation_url';
    public const LTI_TOOL_1_LAUNCH_URL = 'launch_url';
    public const LTI_TOOL_1_DEEP_LINKING_URL = 'deep_linking_url';

    public function load(ObjectManager $manager): void
    {
        $ltiTool = new LtiTool(
            self::LTI_TOOL_1_ID,
            self::LTI_TOOL_1_NAME,
            self::LTI_TOOL_1_AUDIENCE,
            self::LTI_TOOL_1_OIDC_INITIATION_URL,
            self::LTI_TOOL_1_LAUNCH_URL,
            self::LTI_TOOL_1_DEEP_LINKING_URL
        );

        $manager->persist($ltiTool);
        $this->setReference(self::LTI_TOOL_1_REF, $ltiTool);

        $manager->flush();
    }
}
