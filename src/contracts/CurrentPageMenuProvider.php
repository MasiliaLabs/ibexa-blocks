<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaBlocks;

use Ibexa\Contracts\Core\Repository\Values\Content\Location;

/**
 * A menu provider that works out the menu from the siteaccess that serves the request, and that is told which page is shown (to mark it,
 * and the items above it, in the menu): the layout asks it instead of {@see MenuProvider::menu()} when the provider implements it.
 *
 * The site is not an argument: the siteaccess of the request says which menu is meant, as it does for the other settings of the layout.
 */
interface CurrentPageMenuProvider extends MenuProvider
{
    /**
     * @param string        $type       The type of menu ("main", "menu_footer"), as the layout settings name them
     * @param Location|null $current    The page that is shown, or null when there is none to mark (the footer, a page that cannot be loaded)
     * @param string|null   $currentUri The address of the page that is shown (its semantic path), for the items that are an address and not a page; null for the footer
     *
     * @return mixed The menu a template prints, or null when the site has none
     */
    public function menuFor(string $type, ?Location $current, ?string $currentUri = null): mixed;
}
