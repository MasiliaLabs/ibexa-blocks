<?php

declare(strict_types=1);

namespace Masilia\Tests\IbexaBlocks\Lib\Content;

use Ibexa\Contracts\Core\Repository\Values\Content\ContentInfo;
use Ibexa\Contracts\Core\Repository\Values\Content\Field;
use Ibexa\Core\Repository\Values\Content\Content;
use Ibexa\Core\Repository\Values\Content\VersionInfo;
use Ibexa\Core\Repository\Values\ContentType\FieldDefinition;
use Masilia\Contracts\IbexaTaxonomies\TaxonomyEntryAssignmentServiceInterface;
use Masilia\Contracts\IbexaTaxonomies\Value\TaxonomyEntry;
use Masilia\IbexaBlocks\Content\Taxonomy\TaxonomyEntryAssignmentRenderer;
use PHPUnit\Framework\TestCase;

final class TaxonomyEntryAssignmentRendererTest extends TestCase
{
    public function testTheEntriesOfTheFieldAreGivenAsIdAndNameInTheLanguageOfTheField(): void
    {
        $assignments = $this->createMock(TaxonomyEntryAssignmentServiceInterface::class);
        $assignments->expects(self::once())->method('loadEntriesOf')->with(5, 2, 11)->willReturn([
            $this->entry(21, ['eng-GB' => 'Energy', 'fre-FR' => 'Énergie']),
            $this->entry(22, ['eng-GB' => 'Hidden one'], hidden: true),
            $this->entry(23, ['eng-GB' => 'Only English']),
        ]);

        $rendered = (new TaxonomyEntryAssignmentRenderer($assignments))->render($this->content('fre-FR'), 'taxonomy_topics', new FieldDefinition());

        self::assertSame([['id' => 21, 'name' => 'Énergie'], ['id' => 23, 'name' => 'Only English']], $rendered, 'a hidden entry is left out; a missing translation falls back to the main language');
    }

    public function testAContentWithoutTheFieldGivesAnEmptyList(): void
    {
        $assignments = $this->createMock(TaxonomyEntryAssignmentServiceInterface::class);
        $assignments->expects(self::never())->method('loadEntriesOf');

        self::assertSame([], (new TaxonomyEntryAssignmentRenderer($assignments))->render($this->content('eng-GB'), 'other_field', new FieldDefinition()));
    }

    private function content(string $language): Content
    {
        return new Content([
            'versionInfo' => new VersionInfo(['versionNo' => 2, 'contentInfo' => new ContentInfo(['id' => 5]), 'initialLanguageCode' => $language]),
            'internalFields' => [new Field(['id' => 11, 'fieldDefIdentifier' => 'taxonomy_topics', 'languageCode' => $language, 'value' => null])],
            'prioritizedFieldLanguageCode' => $language,
        ]);
    }

    /** @param array<string, string> $names */
    private function entry(int $id, array $names, bool $hidden = false): TaxonomyEntry
    {
        return new TaxonomyEntry($id, 'topics', 'e'.$id, $names, 'eng-GB', null, 1, hidden: $hidden);
    }
}
