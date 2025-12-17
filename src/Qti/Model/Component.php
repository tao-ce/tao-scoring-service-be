<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\Model;

class Component implements ComponentInterface
{
    private string $id;
    private ?string $format;
    private string $qtiClassName;
    private string $responseIdentifier;

    public function __construct($id, $format, $qtiClassName, $responseIdentifier)
    {
        $this->id = $id;
        $this->format = $format;
        $this->qtiClassName = $qtiClassName;
        $this->responseIdentifier = $responseIdentifier;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getFormat(): ?string
    {
        return $this->format;
    }

    public function getQtiClassName(): string
    {
        return $this->qtiClassName;
    }

    public function getResponseIdentifier(): string
    {
        return $this->responseIdentifier;
    }
}
