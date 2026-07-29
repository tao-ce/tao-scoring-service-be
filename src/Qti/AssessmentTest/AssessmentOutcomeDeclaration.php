<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest;

use InvalidArgumentException;
use qtism\data\state\ExternalScored;
use qtism\data\state\OutcomeDeclaration;

class AssessmentOutcomeDeclaration implements AssessmentOutcomeDeclarationInterface
{

    /**
     * Normal Minimum. If false, means it was not specified.
     *
     * From IMS QTI:
     *
     * The normalMinimum attribute optionally defines the minimum value of numeric outcome variables, it may be negative.
     */
    private $normalMinimum = false;

    /**
     * Normal Maximum. If false, means it was not specified.
     *
     * From IMS QTI:
     *
     * The normalMaximum attribute optionally defines the maximum magnitude of numeric outcome variables, it must be a
     * positive value. If given, the outcome's value can be divided by normalMaximum and then truncated (if necessary)
     * to obtain a normalized score in the range [-1.0,1.0]. normalMaximum has no effect on responseProcessing or the
     * values that the outcome variable itself can take.
     */
    private $normalMaximum = false;

    /**
     * From IMS QTI:
     *
     * A human interpretation of the variable's value.
     */
    private string $interpretation = '';

    /**
     * From IMS QTI:
     *
     * An optional link (URI) to an extended interpretation of the outcome variable's value.
     */
    private string $longInterpretation = '';

    /**
     * The externalScored attribute is determining custom way to score.
     */
    private ?int $externalScored = null;

    private ?ScoringScale $scoringScale = null;
    private string $identifier;

    private function __construct()
    {
    }
    public static function fromQtiOutcomeDeclaration(OutcomeDeclaration $outcomeDeclaration): AssessmentOutcomeDeclarationInterface
    {
        $instance = new self;
        $instance->identifier = $outcomeDeclaration->getIdentifier();
        $instance->normalMinimum = $outcomeDeclaration->getNormalMinimum();
        $instance->normalMaximum = $outcomeDeclaration->getNormalMaximum();
        $instance->interpretation = $outcomeDeclaration->getInterpretation() ?? '';
        $instance->longInterpretation = $outcomeDeclaration->getLongInterpretation() ?? '';
        $instance->externalScored = $outcomeDeclaration->getExternalScored();

        return $instance;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }


    public function getNormalMinimum()
    {
        return $this->normalMinimum;
    }

    /**
     * @throws InvalidArgumentException If $normalMinimum is not numeric nor false.
     */
    public function setNormalMinimum($normalMinimum): void
    {
        if (is_numeric($normalMinimum) || (is_bool($normalMinimum) && $normalMinimum === false)) {
            $this->normalMinimum = $normalMinimum;
        } else {
            $msg = "NormalMinimum must be a number or (boolean) false, '" . gettype($normalMinimum) . "' given.";
            throw new InvalidArgumentException($msg);
        }
    }

    public function getNormalMaximum()
    {
        return $this->normalMaximum;
    }

    /**
     * @throws InvalidArgumentException If $normalMaximum is not a numeric value nor false.
     */
    public function setNormalMaximum($normalMaximum): void
    {
        if (is_numeric($normalMaximum) || (is_bool($normalMaximum) && $normalMaximum === false)) {
            $this->normalMaximum = $normalMaximum;
        } else {
            $msg = "NormalMaximum must be a number or (boolean) false, '" . gettype($normalMaximum) . "' given.";
            throw new InvalidArgumentException($msg);
        }
    }

    public function getInterpretation(): string
    {
        return $this->interpretation;
    }

    public function setInterpretation(string $interpretation): void
    {
        $this->interpretation = $interpretation;
    }

    public function getLongInterpretation(): string
    {
        return $this->longInterpretation;
    }

    public function setLongInterpretation(string $longInterpretation): void
    {
        $this->longInterpretation = $longInterpretation;
    }


    public function setExternalScored(?int $externalScored = null): void
    {
        if ($externalScored !== null && !in_array($externalScored, ExternalScored::asArray(), true)) {
            throw new InvalidArgumentException(sprintf('Value %s is invalid in externalScored attribute', $externalScored));
        }
        $this->externalScored = $externalScored;
    }

    public function getExternalScored(): ?int
    {
        return $this->externalScored;
    }

    public function isExternallyScored(): bool
    {
        return $this->externalScored !== null;
    }

    public function isScoredByHuman(): bool
    {
        return $this->externalScored === ExternalScored::HUMAN;
    }

    public function isScoredByExternalMachine(): bool
    {
        return $this->externalScored === ExternalScored::EXTERNAL_MACHINE;
    }

    public function getScoringScale(): ?ScoringScale
    {
        return $this->scoringScale;
    }

    public function setScoringScale(ScoringScale $scoringScale): void
    {
        $this->scoringScale = $scoringScale;
    }
}
