<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Integration\Service\Assessment;

use App\Service\Assessment\AssessmentItemsGetter;
use App\Tests\Traits\FileTestingTrait;
use App\Tests\Traits\LoggerTestingTrait;
use Monolog\Logger;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class AssessmentItemsGetterTest extends KernelTestCase
{
    use FileTestingTrait;
    use LoggerTestingTrait;

    private AssessmentItemsGetter $assessmentItemsGetter;

    protected function setUp(): void
    {
        static::bootKernel();

        $this->setUpTestLogHandler();
        $this->setUpFileTesting(static::getContainer(), __DIR__ . '/../../../Resources/qti');

        $this->assessmentItemsGetter = static::getContainer()->get(AssessmentItemsGetter::class);
    }

    /**
     * @dataProvider assessmentDataProvider
     */
    public function testGetScorableItems(string $taoDeliveryId, string $tenantId, array $expectedItems, array $logs): void
    {
        $this->addCompilePackage($taoDeliveryId);
        $resultFilePath = sprintf('%s/results.xml', $taoDeliveryId);
        $this->addResultPackage($resultFilePath);

        $assessmentItemCollection = $this->assessmentItemsGetter->getScorableItems(
            $taoDeliveryId,
            $tenantId,
            $resultFilePath,
            null
        );

        foreach ($logs as $logMessage) {
            $this->assertHasLogRecordWithMessage($logMessage, Logger::DEBUG);
        }

        foreach ($assessmentItemCollection->getItems() as $item) {
            self::assertArrayHasKey($item->getIdentifier(), $expectedItems);
            $expectedItemResponses = $expectedItems[$item->getIdentifier()];
            $responses = $item->getItemResponse()->getResponses();
            foreach ($responses->toArray() as $responseKey => $responseValue) {
                self::assertArrayHasKey($responseKey, $expectedItemResponses);
                self::assertSame($expectedItemResponses[$responseKey], $responseValue);
            }
        }
    }

    public function assessmentDataProvider(): array
    {
        return [
            'file-download' => [
                'SelectionWithItems',
                'TENANT',
                [
                    'item-1' => [
                        'RESPONSE' => 'true',
                        'RESPONSE_1' => 'text/plain,base64,UmVzcG9uc2UgVGV4dCBJbnRlcmFjdGlvbiAtIEl0ZW0gMQ=='
                    ],
                    'item-2' => [
                        'RESPONSE' => 'Response Text Interaction - Item 2 - One',
                        'RESPONSE_1' => 'Response Text Interaction - Item 2 - Two'
                    ],
                    'item-3' => [
                        'RESPONSE' => 'file.pdf,bucketPath,path,download_url,http://domain/bucket/file/path/in/bucket?signedUrl=12345',
                        'RESPONSE_1' => 'Response Text Interaction - Item 4'
                    ]
                ],
                [
                    '[T:TENANT] Results have been extracted from path `SelectionWithItems/results.xml`',
                    '[T:TENANT] 3 items for external scoring have been extracted from delivery `SelectionWithItems`'
                ]
            ],
            'base64-file-download' => [
                'SimpleTest',
                'TENANT',
                [
                    'item-1' => [
                        'RESPONSE' => 'Item 1'
                    ],
                    'item-2' => [
                        'RESPONSE' => 'file.png,image/png,base64,bG9s,download_url,http://localhost/file.png'
                    ]
                ],
                [
                    '[T:TENANT] Results have been extracted from path `SimpleTest/results.xml`',
                    '[T:TENANT] 2 items for external scoring have been extracted from delivery `SimpleTest`'
                ]
            ]
        ];
    }
}
