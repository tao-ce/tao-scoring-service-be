<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest\Helper\OutcomeDeclaration;

use App\Qti\AssessmentTest\Helper\OutcomeDeclaration\InterpretationResolver;
use App\Qti\Model\ManifestDocument;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\UnableToReadFile;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use qtism\data\AssessmentTest as QtiAssessmentTest;
use qtism\data\state\OutcomeDeclaration;
use qtism\data\state\OutcomeDeclarationCollection;
use qtism\common\enums\BaseType;
use qtism\common\enums\Cardinality;

final class InterpretationResolverTest extends TestCase
{
    private InterpretationResolver $subject;
    private ManifestDocument|MockObject $manifestDocument;
    private FilesystemOperator|MockObject $filesystemOperator;
    private LoggerInterface|MockObject $logger;

    protected function setUp(): void
    {
        $this->manifestDocument = $this->createMock(ManifestDocument::class);
        $this->filesystemOperator = $this->createMock(FilesystemOperator::class);
        $this->logger = $this->createMock(LoggerInterface::class);

        $this->subject = new InterpretationResolver($this->manifestDocument);
        $this->subject->setQtiCompiledPackagesStorage($this->filesystemOperator);
        $this->subject->setDeliveryId('delivery-123');
        $this->subject->setLogger($this->logger);
    }

    public function testResolveInterpretationsReturnsNullWhenAssessmentTestNotSet(): void
    {
        $result = $this->subject->resolveInterpretations();

        self::assertNull($result);
    }

    public function testResolveInterpretationsReturnsEmptyCollectionWhenNoOutcomeDeclarations(): void
    {
        $assessmentTest = $this->createMock(QtiAssessmentTest::class);
        $assessmentTest->method('getComponentsByClassName')
            ->willReturn(new OutcomeDeclarationCollection());

        $this->subject->setAssessmentTest($assessmentTest);

        $result = $this->subject->resolveInterpretations();

        self::assertNotNull($result);
        self::assertCount(0, $result);
    }

    public function testResolveInterpretationsResolvesFromManifest(): void
    {
        $interpretationUri = 'https://example.com/scale/grammar';
        $interpretationData = [
            'uri' => $interpretationUri,
            'label' => 'Grammar Scale',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Poor', '2' => 'Good', '3' => 'Excellent'],
        ];

        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretationUri);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')
            ->with($interpretationUri)
            ->willReturn($interpretationData);

        $this->subject->setAssessmentTest($assessmentTest);

        $result = $this->subject->resolveInterpretations();

        self::assertNotNull($result);
        self::assertCount(1, $result);

        $scoringScale = $result->get($interpretationUri);
        self::assertNotNull($scoringScale);
        self::assertSame($interpretationUri, $scoringScale->getUri());
        self::assertSame('Grammar Scale', $scoringScale->getLabel());
    }

    public function testResolveInterpretationsLoadsFromJsonFileWhenNotInManifest(): void
    {
        $interpretation = 'grammar-scale';
        $longInterpretation = 'scales/GrammarScale.json';
        $deliveryId = 'delivery-123';

        $scaleJson = json_encode([
            'rubric' => 'https://example.com/rubric/grammar',
            'scale' => [
                'uri' => 'https://example.com/scale/grammar',
                'label' => 'Grammar Scale',
                'values' => ['1' => 'Poor', '2' => 'Good', '3' => 'Excellent'],
            ],
        ]);

        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')
            ->with($interpretation)
            ->willReturn(null);

        $this->filesystemOperator->method('fileExists')
            ->with($deliveryId . '/' . $longInterpretation)
            ->willReturn(true);

        $this->filesystemOperator->method('read')
            ->with($deliveryId . '/' . $longInterpretation)
            ->willReturn($scaleJson);

        $this->subject->setAssessmentTest($assessmentTest);

        $result = $this->subject->resolveInterpretations();

        self::assertNotNull($result);
        self::assertCount(1, $result);

        $scoringScale = $result->get($interpretation);
        self::assertNotNull($scoringScale);
        self::assertSame('https://example.com/scale/grammar', $scoringScale->getUri());
        self::assertSame('Grammar Scale', $scoringScale->getLabel());
    }

    public function testResolveInterpretationsStoresRubricFromJsonFile(): void
    {
        $interpretation = 'grammar-scale';
        $longInterpretation = 'scales/GrammarScale.json';
        $rubricUrl = 'https://example.com/rubric/grammar';

        $scaleJson = json_encode([
            'rubric' => $rubricUrl,
            'scale' => [
                'uri' => 'https://example.com/scale/grammar',
                'label' => 'Grammar Scale',
                'values' => ['1' => 'Poor', '2' => 'Good'],
            ],
        ]);

        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')->willReturn($scaleJson);

        $this->subject->setAssessmentTest($assessmentTest);
        $this->subject->resolveInterpretations();

        self::assertSame($rubricUrl, $this->subject->getRubric($interpretation));
    }

    public function testGetRubricReturnsNullWhenNoRubricExists(): void
    {
        self::assertNull($this->subject->getRubric('non-existent'));
    }

    public function testResolveInterpretationsSkipsEmptyInterpretation(): void
    {
        $outcomeDeclaration = new OutcomeDeclaration('SCORE', BaseType::FLOAT, Cardinality::SINGLE);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->subject->setAssessmentTest($assessmentTest);

        $result = $this->subject->resolveInterpretations();

        self::assertNotNull($result);
        self::assertCount(0, $result);
    }

    public function testResolveInterpretationsHandlesNonScaleJsonPath(): void
    {
        $interpretation = 'some-interpretation';
        $longInterpretation = 'not-a-scale-path.txt';

        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);

        $this->subject->setAssessmentTest($assessmentTest);

        $result = $this->subject->resolveInterpretations();

        self::assertNotNull($result);
        self::assertCount(0, $result);
    }

    /**
     * @dataProvider scaleJsonPathProvider
     */
    public function testIsScaleJsonPath(string $path, bool $expectedResult): void
    {
        $interpretation = 'test-interpretation';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($path);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);

        if ($expectedResult) {
            $this->filesystemOperator->expects(self::once())->method('fileExists')->willReturn(false);
        } else {
            $this->filesystemOperator->expects(self::never())->method('fileExists');
        }

        $this->subject->setAssessmentTest($assessmentTest);
        $this->subject->resolveInterpretations();
    }

    public static function scaleJsonPathProvider(): array
    {
        return [
            'simple scales path' => ['scales/Scale.json', true],
            'nested path with scales' => ['tests/path/scales/Scale.json', true],
            'scales at start' => ['scales/MyScale.json', true],
            'non-json file' => ['scales/Scale.xml', false],
            'no scales directory' => ['other/Scale.json', false],
            'scales in filename only' => ['path/scales.json', false],
            'subdirectory under scales' => ['scales/sub/Scale.json', false],
            'empty path' => ['', false],
        ];
    }

    public function testLoadScaleFromJsonFileReturnsNullWhenStorageNotSet(): void
    {
        $subject = new InterpretationResolver($this->manifestDocument);
        $subject->setDeliveryId('delivery-123');

        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/Scale.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);

        $subject->setAssessmentTest($assessmentTest);
        $result = $subject->resolveInterpretations();

        self::assertNotNull($result);
        self::assertCount(0, $result);
    }

    public function testLoadScaleFromJsonFileReturnsNullWhenDeliveryIdNotSet(): void
    {
        $subject = new InterpretationResolver($this->manifestDocument);
        $subject->setQtiCompiledPackagesStorage($this->filesystemOperator);

        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/Scale.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);

        $subject->setAssessmentTest($assessmentTest);
        $result = $subject->resolveInterpretations();

        self::assertNotNull($result);
        self::assertCount(0, $result);
    }

    public function testLoadScaleFromJsonFileLogsWarningWhenFileNotFound(): void
    {
        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/Missing.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(false);

        $this->logger->expects(self::once())
            ->method('warning')
            ->with(self::stringContains('Scale JSON file not found'));

        $this->subject->setAssessmentTest($assessmentTest);
        $result = $this->subject->resolveInterpretations();

        self::assertCount(0, $result);
    }

    public function testLoadScaleFromJsonFileLogsWarningWhenInvalidJsonStructure(): void
    {
        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/Invalid.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')->willReturn('{"invalid": "structure"}');

        $this->logger->expects(self::once())
            ->method('warning')
            ->with(self::stringContains('Invalid scale JSON structure'));

        $this->subject->setAssessmentTest($assessmentTest);
        $result = $this->subject->resolveInterpretations();

        self::assertCount(0, $result);
    }

    public function testLoadScaleFromJsonFileLogsWarningWhenMissingRequiredFields(): void
    {
        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/MissingFields.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')->willReturn(json_encode([
            'scale' => [
                'uri' => 'https://example.com/scale',
            ],
        ]));

        $this->logger->expects(self::once())
            ->method('warning')
            ->with(self::stringContains('Missing required fields'));

        $this->subject->setAssessmentTest($assessmentTest);
        $result = $this->subject->resolveInterpretations();

        self::assertCount(0, $result);
    }

    public function testLoadScaleFromJsonFileHandlesFilesystemException(): void
    {
        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/Error.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')
            ->willThrowException(new UnableToReadFile('Error reading file'));

        $this->logger->expects(self::once())
            ->method('error')
            ->with(self::stringContains('Failed to read scale JSON file'));

        $this->subject->setAssessmentTest($assessmentTest);
        $result = $this->subject->resolveInterpretations();

        self::assertCount(0, $result);
    }

    public function testBuildScaleFilePathNormalizesNestedPath(): void
    {
        $interpretation = 'test-interpretation';
        $longInterpretation = 'tests/nested/path/scales/MyScale.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);

        $this->filesystemOperator->expects(self::once())
            ->method('fileExists')
            ->with('delivery-123/scales/MyScale.json')
            ->willReturn(false);

        $this->subject->setAssessmentTest($assessmentTest);
        $this->subject->resolveInterpretations();
    }

    public function testLoadManifestDocument(): void
    {
        $xmlString = '<?xml version="1.0"?><manifest/>';

        $this->manifestDocument->expects(self::once())
            ->method('loadFromString')
            ->with($xmlString);

        $this->subject->loadManifestDocument($xmlString);
    }

    public function testSetLocale(): void
    {
        $subject = new InterpretationResolver();
        $subject->setLocale('en-US');
        $subject->setLocale(null);

        self::assertNull($subject->resolveInterpretations());
    }

    public function testConstructorWithNullManifestDocument(): void
    {
        $subject = new InterpretationResolver(null);

        self::assertNull($subject->resolveInterpretations());
    }

    public function testResolveInterpretationsHandlesEmptyRubric(): void
    {
        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/Scale.json';

        $scaleJson = json_encode([
            'rubric' => '',
            'scale' => [
                'uri' => 'https://example.com/scale',
                'label' => 'Test Scale',
                'values' => ['1' => 'Value 1'],
            ],
        ]);

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')->willReturn($scaleJson);

        $this->subject->setAssessmentTest($assessmentTest);
        $this->subject->resolveInterpretations();

        self::assertNull($this->subject->getRubric($interpretation));
    }

    public function testResolveInterpretationsHandlesNonStringRubric(): void
    {
        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/Scale.json';

        $scaleJson = json_encode([
            'rubric' => 12345,
            'scale' => [
                'uri' => 'https://example.com/scale',
                'label' => 'Test Scale',
                'values' => ['1' => 'Value 1'],
            ],
        ]);

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')->willReturn($scaleJson);

        $this->subject->setAssessmentTest($assessmentTest);
        $this->subject->resolveInterpretations();

        self::assertNull($this->subject->getRubric($interpretation));
    }

    public function testResolveInterpretationsWithMultipleOutcomeDeclarations(): void
    {
        $interpretation1 = 'grammar-scale';
        $interpretation2 = 'vocabulary-scale';

        $interpretationData1 = [
            'uri' => 'https://example.com/scale/grammar',
            'label' => 'Grammar Scale',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Poor', '2' => 'Good'],
        ];

        $interpretationData2 = [
            'uri' => 'https://example.com/scale/vocabulary',
            'label' => 'Vocabulary Scale',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Basic', '2' => 'Advanced'],
        ];

        $outcomeDeclaration1 = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration1->setInterpretation($interpretation1);

        $outcomeDeclaration2 = new OutcomeDeclaration('VOCABULARY', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration2->setInterpretation($interpretation2);

        $outcomeDeclaration3 = new OutcomeDeclaration('SCORE', BaseType::FLOAT, Cardinality::SINGLE);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([
            $outcomeDeclaration1,
            $outcomeDeclaration2,
            $outcomeDeclaration3,
        ]));

        $this->manifestDocument->method('getInterpretation')
            ->willReturnCallback(fn(string $uri) => match ($uri) {
                $interpretation1 => $interpretationData1,
                $interpretation2 => $interpretationData2,
                default => null,
            });

        $this->subject->setAssessmentTest($assessmentTest);

        $result = $this->subject->resolveInterpretations();

        self::assertNotNull($result);
        self::assertCount(2, $result);

        self::assertNotNull($result->get($interpretation1));
        self::assertNotNull($result->get($interpretation2));
    }

    public function testLoggerIsOptional(): void
    {
        $subject = new InterpretationResolver($this->manifestDocument);
        $subject->setQtiCompiledPackagesStorage($this->filesystemOperator);
        $subject->setDeliveryId('delivery-123');

        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/Missing.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(false);

        $subject->setAssessmentTest($assessmentTest);
        $result = $subject->resolveInterpretations();

        self::assertCount(0, $result);
    }

    public function testLoadScaleFromJsonFileHandlesJsonException(): void
    {
        $interpretation = 'test-interpretation';
        $longInterpretation = 'scales/Malformed.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretation);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')->willReturn('{ invalid json }');

        $this->logger->expects(self::once())
            ->method('error')
            ->with(self::stringContains('Failed to parse scale JSON file'));

        $this->subject->setAssessmentTest($assessmentTest);
        $result = $this->subject->resolveInterpretations();

        self::assertCount(0, $result);
    }

    public function testLoadScaleFromJsonFileHandlesJsonExceptionWithoutLogger(): void
    {
        $subject = new InterpretationResolver($this->manifestDocument);
        $subject->setQtiCompiledPackagesStorage($this->filesystemOperator);
        $subject->setDeliveryId('delivery-123');

        $longInterpretation = 'scales/Malformed.json';

        $outcomeDeclaration = new OutcomeDeclaration('TEST', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation('test-interpretation');
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->manifestDocument->method('getInterpretation')->willReturn(null);
        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')->willReturn('{ invalid json }');

        $subject->setAssessmentTest($assessmentTest);
        $result = $subject->resolveInterpretations();

        self::assertCount(0, $result);
    }

    public function testResolveInterpretationsFallsBackToOutcomeIdentifierWhenInterpretationEmpty(): void
    {
        $longInterpretation = 'scales/GrammarScale.json';
        $outcomeIdentifier = 'GRAMMAR_SCORE';

        $scaleJson = json_encode([
            'rubric' => 'https://example.com/rubric/grammar',
            'scale' => [
                'uri' => 'https://example.com/scale/grammar',
                'label' => 'Grammar Scale',
                'values' => ['1' => 'Poor', '2' => 'Good'],
            ],
        ]);

        $outcomeDeclaration = new OutcomeDeclaration($outcomeIdentifier, BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')->willReturn($scaleJson);

        $this->subject->setAssessmentTest($assessmentTest);

        $result = $this->subject->resolveInterpretations();

        self::assertNotNull($result);
        self::assertCount(1, $result);

        $scoringScale = $result->get($outcomeIdentifier);
        self::assertNotNull($scoringScale);
        self::assertSame('https://example.com/scale/grammar', $scoringScale->getUri());
        self::assertSame('Grammar Scale', $scoringScale->getLabel());
    }

    public function testResolveInterpretationsStoresRubricWithOutcomeIdentifierKey(): void
    {
        $longInterpretation = 'scales/GrammarScale.json';
        $outcomeIdentifier = 'GRAMMAR_SCORE';
        $rubricUrl = 'https://example.com/rubric/grammar';

        $scaleJson = json_encode([
            'rubric' => $rubricUrl,
            'scale' => [
                'uri' => 'https://example.com/scale/grammar',
                'label' => 'Grammar Scale',
                'values' => ['1' => 'Poor', '2' => 'Good'],
            ],
        ]);

        $outcomeDeclaration = new OutcomeDeclaration($outcomeIdentifier, BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setLongInterpretation($longInterpretation);

        $assessmentTest = new QtiAssessmentTest('test-1', 'Test Title');
        $assessmentTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->filesystemOperator->method('fileExists')->willReturn(true);
        $this->filesystemOperator->method('read')->willReturn($scaleJson);

        $this->subject->setAssessmentTest($assessmentTest);
        $this->subject->resolveInterpretations();

        self::assertSame($rubricUrl, $this->subject->getRubric($outcomeIdentifier));
    }
}
