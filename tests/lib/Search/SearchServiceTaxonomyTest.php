<?php

declare(strict_types=1);

namespace Masilia\Tests\IbexaBlocks\Lib\Search;

use Ibexa\Contracts\Core\Repository\ContentService;
use Ibexa\Contracts\Core\Repository\ContentTypeService;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\SearchService as IbexaSearchService;
use Ibexa\Contracts\Core\Repository\Values\Content\Query;
use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion;
use Ibexa\Contracts\Core\Repository\Values\Content\Search\AggregationResult\TermAggregationResult;
use Ibexa\Contracts\Core\Repository\Values\Content\Search\AggregationResult\TermAggregationResultEntry;
use Ibexa\Contracts\Core\Repository\Values\Content\Search\AggregationResultCollection;
use Ibexa\Contracts\Core\Repository\Values\Content\Search\SearchResult;
use Ibexa\Contracts\Core\Repository\Values\ContentType\ContentType;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\Repository\Values\Content\Location;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Masilia\Bundle\IbexaBlocks\Content\ContentFactory;
use Masilia\Bundle\IbexaBlocks\Site\SettingsProvider;
use Masilia\Contracts\IbexaTaxonomies\Search\Aggregation\TaxonomyEntryTermAggregation;
use Masilia\Contracts\IbexaTaxonomies\Search\Criterion\TaxonomyEntryId;
use Masilia\Contracts\IbexaTaxonomies\Value\TaxonomyEntry;
use Masilia\IbexaBlocks\Search\SearchRequest;
use Masilia\IbexaBlocks\Search\SearchService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class SearchServiceTaxonomyTest extends TestCase
{
    private ?Query $query = null;

    public function testTheFiltersUseTheTaxonomyEntriesWhenTheSettingsNameTheFields(): void
    {
        $service = $this->service(['search.category_taxonomy_field' => 'taxonomy_format', 'search.tags_taxonomy_field' => 'taxonomy_topics']);

        $service->search(new SearchRequest(['article'], category: '12', tags: ['3', 'x']));

        $filters = $this->filters();
        self::assertSame([], array_filter($filters, static fn (object $c): bool => $c instanceof Criterion\Field), 'no relation field is read');
        $entries = array_values(array_filter($filters, static fn (object $c): bool => $c instanceof TaxonomyEntryId));
        self::assertCount(1, $entries);
        self::assertSame([12], $entries[0]->value);
        self::assertSame('taxonomy_format', $entries[0]->target);
        $tags = array_values(array_filter($filters, static fn (object $c): bool => $c instanceof Criterion\LogicalAnd))[0]->criteria;
        self::assertInstanceOf(TaxonomyEntryId::class, $tags[0]);
        self::assertSame('taxonomy_topics', $tags[0]->target);
        self::assertInstanceOf(Criterion\MatchNone::class, $tags[1], 'a tag that is not an id matches nothing');
    }

    public function testWithoutTheSettingsTheRelationFieldsAreStillFiltered(): void
    {
        $this->service([])->search(new SearchRequest(['article'], category: 'Climate', tags: ['Solar']));

        $fields = array_values(array_filter($this->filters(), static fn (object $c): bool => $c instanceof Criterion\Field));
        self::assertCount(1, $fields);
        self::assertSame('category', $fields[0]->target);
        self::assertSame([], array_filter($this->filters(), static fn (object $c): bool => $c instanceof TaxonomyEntryId));
    }

    public function testTheFacetsComeFromTheTaxonomyFieldOfEachTypeThatHasIt(): void
    {
        $service = $this->service(['search.category_taxonomy_field' => 'taxonomy_format', 'search.allowed_content_types' => ['article', 'event']], [
            'categories:article' => [
                [new TaxonomyEntry(21, 'formats', 'news', ['eng-GB' => 'News', 'fre-FR' => 'Actualités'], 'eng-GB', null, 1), 4],
                [new TaxonomyEntry(22, 'formats', 'secret', ['eng-GB' => 'Hidden'], 'eng-GB', null, 1, hidden: true), 2],
                [new TaxonomyEntry(23, 'formats', 'empty', ['eng-GB' => 'Nobody'], 'eng-GB', null, 1), 0],
            ],
        ]);

        $facets = $service->facets(['article', 'event']);

        $aggregations = $this->query?->aggregations ?? [];
        self::assertCount(1, $aggregations, 'event has no taxonomy_format field: no aggregation for it');
        self::assertInstanceOf(TaxonomyEntryTermAggregation::class, $aggregations[0]);
        self::assertSame('categories:article', $aggregations[0]->getName());
        self::assertSame(['categories' => [21 => 'Actualités']], $facets, 'the id is the key, the name in the first language of the siteaccess, a hidden entry and an entry without content are left out');
    }

    /** @return list<object> */
    private function filters(): array
    {
        $filter = $this->query?->filter;
        self::assertInstanceOf(Criterion\LogicalAnd::class, $filter);

        return $filter->criteria;
    }

    /**
     * @param array<string, mixed>                           $settings the settings of the site, by dotted name (masilia_ibexa_blocks namespace)
     * @param array<string, list<array{TaxonomyEntry, int}>> $buckets  the buckets that the engine answers, by aggregation name
     */
    private function service(array $settings, array $buckets = []): SearchService
    {
        $config = $this->createMock(ConfigResolverInterface::class);
        $config->method('hasParameter')->willReturnCallback(static fn (string $name, ?string $ns = null): bool => $ns === 'masilia_ibexa_blocks' && array_key_exists($name, $settings));
        $config->method('getParameter')->willReturnCallback(static fn (string $name, ?string $ns = null): mixed => match (true) {
            $name === 'content.tree_root.location_id' => 2,
            $name === 'languages' => ['fre-FR', 'eng-GB'],
            default => $settings[$name] ?? null,
        });

        $collection = [];
        foreach ($buckets as $name => $entries) {
            $collection[] = new TermAggregationResult($name, array_map(static fn (array $e): TermAggregationResultEntry => new TermAggregationResultEntry($e[0], $e[1]), $entries));
        }
        $engine = $this->createMock(IbexaSearchService::class);
        $engine->method('findContent')->willReturnCallback(function (Query $query) use ($collection): SearchResult {
            $this->query = $query;

            return new SearchResult(['totalCount' => 0, 'searchHits' => [], 'aggregations' => new AggregationResultCollection($collection)]);
        });

        $locations = $this->createMock(LocationService::class);
        $locations->method('loadLocation')->willReturn(new Location(['pathString' => '/1/2/']));

        $types = $this->createMock(ContentTypeService::class);
        $types->method('loadContentTypeByIdentifier')->willReturnCallback(function (string $identifier): ContentType {
            $type = $this->createMock(ContentType::class);
            $type->method('getFieldDefinition')->willReturnCallback(static fn (string $field): ?FieldDefinition => $identifier === 'article' && $field === 'taxonomy_format' ? new FieldDefinition() : null);

            return $type;
        });

        return new SearchService(
            $engine,
            $this->createStub(ContentService::class),
            $types,
            $locations,
            (new ReflectionClass(ContentFactory::class))->newInstanceWithoutConstructor(),
            $config,
            new SettingsProvider($config),
        );
    }
}
