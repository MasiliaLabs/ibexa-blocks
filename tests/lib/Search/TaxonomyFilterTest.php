<?php

declare(strict_types=1);

namespace Masilia\Tests\IbexaBlocks\Lib\Search;

use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion\MatchNone;
use Masilia\Contracts\IbexaTaxonomies\Search\Criterion\TaxonomyEntryId;
use Masilia\IbexaBlocks\Search\SearchSettings;
use Masilia\IbexaBlocks\Search\TaxonomyFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TaxonomyFilterTest extends TestCase
{
    public function testAnIdFiltersOnTheEntryOfTheField(): void
    {
        $criterion = TaxonomyFilter::entry('12', 'taxonomy_format');

        self::assertInstanceOf(TaxonomyEntryId::class, $criterion);
        self::assertSame([12], $criterion->value);
        self::assertSame('taxonomy_format', $criterion->target);
    }

    #[DataProvider('notIds')]
    public function testWhatIsNotAnIdMatchesNothing(string $value): void
    {
        self::assertInstanceOf(MatchNone::class, TaxonomyFilter::entry($value, 'taxonomy_format'));
    }

    /** @return iterable<string, array{string}> */
    public static function notIds(): iterable
    {
        yield 'a name' => ['Climate'];
        yield 'zero' => ['0'];
        yield 'negative' => ['-3'];
        yield 'float' => ['1.5'];
        yield 'exponent' => ['1e3'];
        yield 'empty' => [''];
    }

    public function testTheTaxonomyFieldsComeFromTheSettings(): void
    {
        $settings = SearchSettings::fromSettings(['category_taxonomy_field' => 'taxonomy_format', 'tags_taxonomy_field' => 'taxonomy_topics']);

        self::assertSame('taxonomy_format', $settings->categoryTaxonomyField);
        self::assertSame('taxonomy_topics', $settings->tagsTaxonomyField);
        self::assertSame('', SearchSettings::fromSettings([])->categoryTaxonomyField, 'off by default: the relation fields keep working');
    }
}
