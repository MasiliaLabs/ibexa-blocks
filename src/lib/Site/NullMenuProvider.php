<?php

declare(strict_types=1);

namespace Masilia\IbexaBlocks\Site;

use Masilia\Contracts\IbexaBlocks\MenuProvider;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * No package gives menus: the layout has none. The layout asks for a menu only when the site configures one (`layout_menus`), so being
 * asked means that a menu is configured and nothing answers: that is said once (by request), as a notice, instead of an empty header.
 *
 * @internal
 */
final class NullMenuProvider implements MenuProvider
{
    private bool $told = false;

    public function __construct(private readonly LoggerInterface $logger = new NullLogger())
    {
    }

    public function menu(string $type, int $rootLocationId): mixed
    {
        if (!$this->told) {
            $this->told = true;
            $this->logger->notice('The layout asks for the menu "{type}" (layout_menus), and no package gives menus: install masilia/ibexa-menus.', ['type' => $type, 'root' => $rootLocationId]);
        }

        return null;
    }
}
