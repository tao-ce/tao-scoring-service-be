<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\EventSubscriber;

use OAT\Library\EnvironmentManagementClient\Exception\TokenUnauthorizedException;
use OAT\Library\EnvironmentManagementClient\Http\JWTTokenExtractorInterface;
use Symfony\Bridge\PsrHttpMessage\HttpMessageFactoryInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

class HttpSecuritySubscriber implements EventSubscriberInterface
{
    public function __construct(
        private JWTTokenExtractorInterface $jwtTokenExtractor,
        private HttpMessageFactoryInterface $httpMessageFactory,
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => 'onRequest',
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $allowedScopes = $request->attributes->get('scopes');

        if (!$allowedScopes) {
            return;
        }

        $psrRequest = $this->httpMessageFactory->createRequest($request);

        try {
            $token = $this->jwtTokenExtractor->extract($psrRequest);
        } catch (TokenUnauthorizedException $exception) {
            throw new UnauthorizedHttpException('Bearer', $exception->getMessage(), $exception);
        }

        $scopes = $token->claims()->get('scopes');

        if (count(array_intersect($scopes, $allowedScopes)) === 0) {
            throw new UnauthorizedHttpException('Bearer', 'Invalid scope(s)');
        }
    }
}
