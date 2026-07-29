<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest;

use App\Qti\AssessmentTest\Collection\AssessmentOutcomeDeclarationCollection;
use qtism\data\AssessmentSection;
use qtism\data\processing\OutcomeProcessing;

interface AssessmentTestInterface
{
    public function getId(): string;

    public function getTitle(): string;

    public function getIdentifier(): string;

    /**
     * @return AssessmentItemInterface[]
     */
    public function getItems(): array;

    public function addItem(AssessmentItemInterface $assessmentItem): void;

    /**
     * @return AssessmentItemInterface[]
     */
    public function getExternallyScoredItems(): array; // @todo Consider removing

    public function hasExternallyScoredItem(): bool; // @todo Consider removing

    /**
     * @return string[]
     */
    public function getExternallyScoredItemIdentifiers(): array; // @todo Consider removing

    /**
     * @return AssessmentItemInterface[]
     */
    public function getHumanScoredItems(): array; // @todo Consider removing

    public function hasHumanScoredItem(): bool; // @todo Consider removing

    /**
     * @return string[]
     */
    public function getHumanScoredItemIdentifiers(): array; // @todo Consider removing

    /**
     * @return AssessmentSection[]
     */
    public function getSections(): array;

    public function getOutcomeProcessing(): ?OutcomeProcessing;

    public function getOutcomeDeclarations(): ?AssessmentOutcomeDeclarationCollection;
    public function hasOutcomeDeclarations(): bool;
}
