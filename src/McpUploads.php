<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp;

use ArrayObject;
use Dotclear\App;

/**
 * @brief       ClaudetteMcp upload tickets handler.
 * @ingroup     ClaudetteMcp
 *
 * An assistant that can send HTTP requests by itself (from a shell, for example)
 * sends a file in the request body instead of copying it, base64 encoded, in a tool call.
 *
 * Tickets are stored in Dotclear core credential table, like keys:
 * * credential_type is the plugin ID followed by "Upload"
 * * credential_value is the SHA-256 hash of the ticket (the ticket itself is never stored)
 * * credential_data contains the access key hash, the directory, the file name and the expiration date
 * * a ticket is linked to one user and one blog, it is valid once and for a few minutes
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class McpUploads
{
    /**
     * Ticket lifetime, in seconds.
     *
     * @var     int     LIFETIME
     */
    public const LIFETIME = 600;

    /**
     * Get credential type.
     */
    public static function type(): string
    {
        return My::id() . 'Upload';
    }

    /**
     * Create a ticket for current user on current blog.
     *
     * Expired tickets of the blog are deleted first.
     *
     * @param   string  $key    The hash of the access key used to create the ticket
     * @param   string  $dir    The media library directory
     * @param   string  $name   The file name
     *
     * @return  string  The ticket, it can not be retrieved later
     */
    public static function create(string $key, string $dir, string $name): string
    {
        self::clean();

        $ticket = bin2hex(random_bytes(32));

        $cur = App::credential()->openCredentialCursor();
        $cur->setStrField('user_id', App::auth()->userID());
        $cur->setStrField('blog_id', App::blog()->id());
        $cur->setStrField('credential_type', self::type());
        $cur->setStrField('credential_value', McpKeys::hash($ticket));
        $cur->setField('credential_data', new ArrayObject([
            'key'    => $key,
            'dir'    => $dir,
            'name'   => $name,
            'expire' => time() + self::LIFETIME,
        ]));

        App::credential()->setCredential(App::auth()->userID(), $cur);

        return $ticket;
    }

    /**
     * Use a ticket on current blog.
     *
     * The ticket is deleted, even if it is expired: it is valid only once.
     *
     * @param   string  $ticket     The ticket
     *
     * @return  null|McpUpload  The ticket, null if it is unknown or expired
     */
    public static function consume(string $ticket): ?McpUpload
    {
        if (!McpKeys::isKey($ticket)) {
            return null;
        }

        $uploads = self::search(McpKeys::hash($ticket));
        $upload  = $uploads[0] ?? null;
        if (!$upload instanceof McpUpload) {
            return null;
        }

        App::credential()->delCredentials(self::type(), $upload->hash, $upload->user, false);

        return $upload->isExpired() ? null : $upload;
    }

    /**
     * Delete expired tickets of current blog.
     */
    public static function clean(): void
    {
        foreach (self::search() as $upload) {
            if ($upload->isExpired()) {
                App::credential()->delCredentials(self::type(), $upload->hash, $upload->user, false);
            }
        }
    }

    /**
     * Search tickets on current blog.
     *
     * @param   string  $hash   The ticket hash, empty for all tickets
     *
     * @return  array<int, McpUpload>
     */
    private static function search(string $hash = ''): array
    {
        // credential_type and blog_id are mandatory: without them core searches global webauthn credentials
        $params = [
            'credential_type' => self::type(),
            'blog_id'         => App::blog()->id(),
        ];
        if ($hash !== '') {
            $params['credential_value'] = $hash;
        }

        $rs      = App::credential()->getCredentials($params);
        $uploads = [];
        while ($rs->fetch()) {
            $data = App::credential()->decryptData($rs->strField('credential_data'));

            $uploads[] = new McpUpload(
                hash:   $rs->strField('credential_value'),
                user:   $rs->strField('user_id'),
                key:    isset($data['key'])    && is_string($data['key']) ? $data['key'] : '',
                dir:    isset($data['dir'])    && is_string($data['dir']) ? $data['dir'] : '',
                name:   isset($data['name'])   && is_string($data['name']) ? $data['name'] : '',
                expire: isset($data['expire']) && is_int($data['expire']) ? $data['expire'] : 0,
            );
        }

        return $uploads;
    }
}
