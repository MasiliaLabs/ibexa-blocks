<?php

declare(strict_types=1);

namespace Masilia\IbexaBlocks\Content\Taxonomy;

use Ibexa\Contracts\Core\Repository\Values\Content\Content;
use Ibexa\Contracts\Core\Repository\Values\ContentType\FieldDefinition;
use Masilia\Contracts\IbexaBlocks\AsFieldRenderer;
use Masilia\Contracts\IbexaBlocks\FieldRenderer;
use Masilia\Contracts\IbexaTaxonomies\TaxonomyEntryAssignmentServiceInterface;

/**
 * The entries that a taxonomy field (masilia/ibexa-taxonomies) gives to a content, as a list of {id, name}: what a template does with
 * the tags and categories. The name is in the language of the field, else in the main language of the entry. The entries that are
 * hidden are left out. A single-entry taxonomy field is a list of one: a template that wants the value takes `|first`.
 *
 * Registered by the extension only when masilia/ibexa-taxonomies is installed.
 *
 * @internal
 */
#[AsFieldRenderer(['masilia_taxonomy_entry_assignment'])]
final readonly class TaxonomyEntryAssignmentRenderer implements FieldRenderer
{
    public function __construct(private TaxonomyEntryAssignmentServiceInterface $assignments)
    {
    }

    /** @return list<array{id: int, name: string}> */
    public function render(Content $content, string $identifier, FieldDefinition $definition): array
    {
        $field = $content->getField($identifier);
        if ($field === null) {
            return [];
        }

        $entries = [];
        foreach ($this->assignments->loadEntriesOf($content->contentInfo->id, $content->versionInfo->versionNo, (int) $field->id) as $entry) {
            if (!$entry->hidden) {
                $entries[] = ['id' => $entry->id, 'name' => $entry->getName($field->languageCode)];
            }
        }

        return $entries;
    }
}
