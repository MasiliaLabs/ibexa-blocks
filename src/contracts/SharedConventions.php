<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaBlocks;

/**
 * How a site is built, for the site of the request: what a package that builds pages (an assistant, an importer) has to follow so
 * that its pages are the ones the front office renders. The values are the conventions of this package, by their names in its
 * settings (`masilia_ibexa_blocks.conventions.*`).
 */
interface SharedConventions
{
    /**
     * @return array{
     *     page_type: string,
     *     blocks_field: string,
     *     items_field: string,
     *     items_field_by_type: array<string, string>,
     *     block_group: string,
     *     content_groups: list<string>,
     *     blocks_folder_suffix: string,
     * }
     */
    public function sharedConventions(): array;
}
