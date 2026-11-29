<?php

declare(strict_types=1);

namespace Masilia\IbexaBlocks\Model;

use RuntimeException;

/**
 * A content type definition (the socle or the definitions of the project) that cannot be read.
 *
 * @internal
 */
final class InvalidModel extends RuntimeException
{
}
