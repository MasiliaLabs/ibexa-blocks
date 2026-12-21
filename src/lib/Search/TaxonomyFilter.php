<?php

declare(strict_types=1);

namespace Masilia\IbexaBlocks\Search;

use Ibexa\Contracts\Core\Repository\Values\Content\Query\Criterion;
use Masilia\Contracts\IbexaTaxonomies\Search\Criterion\TaxonomyEntryId;

/**
 * The filter of a category or a tag when the site keeps them in a taxonomy field (masilia/ibexa-taxonomies): the value of the
 * filter is the id of the entry. A value that is not an id matches nothing, as an unknown name did with the relation fields.
 *
 * @internal
 */
final class TaxonomyFilter
{
    public static function entry(string $value, string $fieldIdentifier): Criterion
    {
        $id = ctype_digit($value) ? (int) $value : 0;

        return $id > 0 ? new TaxonomyEntryId($id, $fieldIdentifier) : new Criterion\MatchNone();
    }
}
