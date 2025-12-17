<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Model;

class OutcomeVariableUpdate
{
    public const TYPE_FLOAT = 'float';
    public const TYPE_IDENTIFIER = 'identifier';
    public const TYPE_STRING = 'string';
    public const TYPE_BOOLEAN = 'boolean';

    public const CARDINALITY_SINGLE = 'single';
    public const CARDINALITY_MULTIPLE = 'multiple';
    public const CARDINALITY_ORDERED = 'ordered';
    public const CARDINALITY_RECORD = 'record';

    /** @var string */
    private $value;

    /** @var string */
    private $identifier;

    /** @var string */
    private $baseType;

    /** @var string */
    private $cardinality;

    public function __construct(
        string $value,
        string $identifier,
        string $baseType,
        string $cardinality = self::CARDINALITY_SINGLE
    ) {
        $this->value = $value;
        $this->identifier = $identifier;
        $this->baseType = $baseType;
        $this->cardinality = $cardinality;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    public function getBaseType(): string
    {
        return $this->baseType;
    }

    public function getCardinality(): string
    {
        return $this->cardinality;
    }
}
