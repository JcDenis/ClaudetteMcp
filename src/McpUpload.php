<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp;

/**
 * @brief       ClaudetteMcp upload ticket descriptor.
 * @ingroup     ClaudetteMcp
 *
 * A ticket allows to send one file to the media library, outside of the MCP protocol.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class McpUpload
{
    /**
     * @param   string  $hash       The ticket hash
     * @param   string  $user       The user ID
     * @param   string  $key        The hash of the access key used to create the ticket
     * @param   string  $dir        The media library directory
     * @param   string  $name       The file name
     * @param   int     $expire     The expiration timestamp
     */
    public function __construct(
        public readonly string $hash,
        public readonly string $user,
        public readonly string $key,
        public readonly string $dir,
        public readonly string $name,
        public readonly int $expire,
    ) {
    }

    public function isExpired(): bool
    {
        return $this->expire < time();
    }
}
