<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaBlocks;

/**
 * The SEO part of the `<head>` of a page (title, description, canonical, robots, tracker…). Where it comes from is the project's
 * business: masilia/ibexa-seo gives it; with nothing installed the head has none.
 */
interface SeoHead
{
    /**
     * @param object|null $content the content of the page that is shown (an Ibexa `Content`, or what the layout got as `content`); null when the
     *                             layout has none: the provider looks at the request
     *
     * @return string HTML to put in the `<head>`, already escaped; empty when there is nothing to say
     */
    public function render(?object $content = null): string;
}
