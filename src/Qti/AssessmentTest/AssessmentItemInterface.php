<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\Model\Component;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\state\OutcomeDeclaration;

interface AssessmentItemInterface
{
    public function getIdentifier(): string;

    public function getLocale(): ?string;

    public function setLocale(string $locale): void;

    public function isExternallyScored(): bool;
    
    public function isScoredByExternalMachine(): bool;

    public function isHumanScored(): bool;

    /**
     * @return OutcomeDeclaration[]
     */
    public function getHumanScoredOutcomeDeclarations(): array;

    public function getItemRef(): ExtendedAssessmentItemRef;

    public function addComponent(Component $component): void;

    public function setItemResponse(AssessmentItemResponse $response): void;

    public function getItemResponse(): ?AssessmentItemResponse;

    /**
     * @return Component[]
     */
    public function getComponents(): array;

    public function getResponseIdentifiers(): array;

    public function hasComponentByIdentifier(string $identifier): bool;
}
