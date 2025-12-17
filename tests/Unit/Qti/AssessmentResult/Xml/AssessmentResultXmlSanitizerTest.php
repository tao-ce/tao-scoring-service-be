<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Xml;

use App\Qti\AssessmentResult\Xml\AssessmentResultXmlSanitizer;
use PHPUnit\Framework\TestCase;

final class AssessmentResultXmlSanitizerTest extends TestCase
{
    /** @var AssessmentResultXmlSanitizer */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new AssessmentResultXmlSanitizer();
    }

    public function testItReplacesHtmlEntities(): void
    {
        $incomingString = '&nbsp;&cent;&pound;&yen;&euro;&copy;&reg;';
        $sanitizedString = ' ¢£¥€©®';

        self::assertSame($sanitizedString, $this->subject->sanitize($incomingString));
    }
}
