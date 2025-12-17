<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\Model\Component;
use qtism\data\content\interactions\Interaction;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\state\OutcomeDeclaration;

final class AssessmentItem implements AssessmentItemInterface
{
    private ?AssessmentItemResponse $itemResponse = null;

    /** @var Component[] */
    private array $components = [];

    public function __construct(
        private ExtendedAssessmentItemRef $itemRef,
        private ?string $locale = null,
    )
    { }

    public function getIdentifier(): string
    {
        return $this->itemRef->getIdentifier();
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale): void
    {
        $this->locale = $locale;
    }

    public function isExternallyScored(): bool
    {
        /** @var OutcomeDeclaration $outcomeDeclaration */
        foreach ($this->itemRef->getOutcomeDeclarations() as $outcomeDeclaration) {
            if ($outcomeDeclaration->isExternallyScored()) {
                return true;
            }
        }

        return false;
    }

    public function isHumanScored(): bool
    {
        /** @var OutcomeDeclaration $outcomeDeclaration */
        foreach ($this->itemRef->getOutcomeDeclarations() as $outcomeDeclaration) {
            if ($outcomeDeclaration->isScoredByHuman()) {
                return true;
            }
        }

        return false;
    }
    
    public function isScoredByExternalMachine(): bool
    {
        /** @var OutcomeDeclaration $outcomeDeclaration */
        foreach ($this->itemRef->getOutcomeDeclarations() as $outcomeDeclaration) {
            if ($outcomeDeclaration->isScoredByExternalMachine()) {
                return true;
            }
        }
        
        return false;
    }

    public function getHumanScoredOutcomeDeclarations(): array
    {
        $outcomeDeclarations = [];

        /** @var OutcomeDeclaration $outcomeDeclaration */
        foreach ($this->itemRef->getOutcomeDeclarations() as $outcomeDeclaration) {
            if ($outcomeDeclaration->isScoredByHuman()) {
                $outcomeDeclarations[$outcomeDeclaration->getIdentifier()] = $outcomeDeclaration;
            }
        }

        return $outcomeDeclarations;
    }

    public function getItemRef(): ExtendedAssessmentItemRef
    {
        return $this->itemRef;
    }

    public function addComponent(Component $component): void
    {
        $this->components[] = $component;
    }

    public function setItemResponse(AssessmentItemResponse $itemResponse): void
    {
        $this->itemResponse = $itemResponse;
    }

    public function getItemResponse(): ?AssessmentItemResponse
    {
        return $this->itemResponse;
    }

    /**
     * @return Component[]
     */
    public function getComponents(): array
    {
        return $this->components;
    }

    public function getResponseIdentifiers(): array
    {
        return array_map(
            static function (Component $interaction): string {
                return $interaction->getResponseIdentifier();
            },
            $this->components
        );
    }

    public function hasComponentByIdentifier(string $identifier): bool
    {
        foreach ($this->components as $component) {
            if ($component->getQtiClassName() === $identifier) {
                return true;
            }
        }

        return false;
    }
}
