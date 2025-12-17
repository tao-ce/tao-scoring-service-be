<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Validator\Event;

use App\Validator\AbstractRequestValidator;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Type;

/**
 * @todo remove this class when TAO and Deliver related changes are ready in MS-2349
 */
class PostEventRequestValidator extends AbstractRequestValidator
{
    private const PARAM_SOURCE = 'source';
    private const PARAM_EVENTS = 'events';
    private const PARAM_EVENT_ID = 'eventId';
    private const PARAM_EVENT_NAME = 'eventName';
    private const PARAM_TRIGGERED_TIMESTAMP = 'triggeredTimestamp';
    private const PARAM_EVENT_DATA = 'eventData';

    public function getTaoHost(Request $request): string
    {
        return $this->getValidatedRequestParameter($request, self::PARAM_SOURCE);
    }

    public function getEventName(Request $request): string
    {
        $parameters = $this->getValidatedRequestParameters($request);
        $event = current($parameters[self::PARAM_EVENTS]);

        return $event[self::PARAM_EVENT_NAME];
    }

    public function getEventPayload(Request $request): array
    {
        $parameters = $this->getValidatedRequestParameters($request);
        $event = current($parameters[self::PARAM_EVENTS]);

        return $event[self::PARAM_EVENT_DATA];
    }

    protected function getRequestData(Request $request): array
    {
        return $this->extractRequestJsonContent($request);
    }

    protected function getRequestValidationConstraint(): Collection
    {
        return new Collection([
            self::PARAM_SOURCE => [
                new Type(['type' => 'string']),
            ],
            self::PARAM_EVENTS => [
                new NotBlank(),
                new All([
                    new Collection([
                        self::PARAM_EVENT_ID => [
                            new Type(['string']),
                        ],
                        self::PARAM_EVENT_NAME => [
                            new NotBlank(),
                            new Type(['string']),
                        ],
                        self::PARAM_TRIGGERED_TIMESTAMP => [
                            new Type(['int']),
                        ],
                        self::PARAM_EVENT_DATA => [
                            new NotBlank(),
                            new Type(['array']),
                        ],
                    ]),
                ]),
            ],
        ]);
    }
}
