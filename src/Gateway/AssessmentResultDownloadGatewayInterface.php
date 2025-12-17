<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Gateway;

interface AssessmentResultDownloadGatewayInterface
{
    public function downloadAssessmentResultXml(
        string $tenantId,
        string $deliveryId,
        string $deliveryExecutionId
    ): string;

    public function getStoragePath(string $deliveryId, string $deliveryExecutionId): string;
}
