<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Mocks\Factory;

use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class MockFileUploadHttpClientFactory
{
    public function create(): MockHttpClient
    {
        return new MockHttpClient([
            new MockResponse('PDF', ['response_headers' => ['Content-Type' => 'application/pdf']]),
        ]);
    }
}
