<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Loader;

use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Collection\AssessmentTestCollection;

interface AssessmentTestLoaderInterface
{
    public function loadByDeliveryId(string $deliveryId): AssessmentTestInterface;

    public function loadByDeliveryIdAndLocale(string $deliveryId, ?string $locale): AssessmentTestInterface;

    public function loadByDeliveryIdWitLocalizedTests(string $deliveryId): AssessmentTestCollection; //TODO interface

}
