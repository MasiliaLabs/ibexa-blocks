<?php

declare(strict_types=1);

namespace Masilia\IbexaBlocks\Site;

use Masilia\Contracts\IbexaBlocks\SeoHead;
use Override;

/**
 * No package gives the SEO head: the head has none.
 *
 * @internal
 */
final class NullSeoHead implements SeoHead
{
    #[Override]
    public function render(?object $content = null): string
    {
        return '';
    }
}
