<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp\Tool;

use Dotclear\App;
use Dotclear\Plugin\ApiServer\My as ApiServerMy;
use Dotclear\Plugin\ClaudetteMcp\McpEndpoint;
use Dotclear\Plugin\ClaudetteMcp\McpKey;
use Dotclear\Plugin\ClaudetteMcp\McpToolException;
use Dotclear\Plugin\ClaudetteMcp\McpUpload;
use Dotclear\Plugin\ClaudetteMcp\McpUploadEndpoint;
use Dotclear\Plugin\ClaudetteMcp\McpUploads;

/**
 * @brief       ClaudetteMcp tool: prepare the upload of a media outside of MCP.
 * @ingroup     ClaudetteMcp
 *
 * An assistant that can send HTTP requests by itself sends the file in the body of a request
 * to the upload endpoint, with a ticket valid once and for a few minutes,
 * instead of copying it base64 encoded in a tool call.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class CreateMediaUpload extends MediaTool
{
    public function name(): string
    {
        return 'create_media_upload';
    }

    public function title(): string
    {
        return 'Prepare the upload of a file to the media library';
    }

    public function family(): string
    {
        return self::FAMILY_MEDIA;
    }

    public function description(): string
    {
        return 'Prepare the upload of one file to the blog media library, for an assistant that can send HTTP requests by itself ' .
            '(from a shell, for example): it avoids copying a big file base64 encoded in upload_media. ' .
            'The result gives an address and a ticket: send the file content as the raw body of a POST request to this address, ' .
            'with the ticket in the given request header, before the ticket expires (' . intdiv(McpUploads::LIFETIME, 60) . ' minutes). ' .
            'The ticket is valid for one request only, and only for this file name and directory. ' .
            'The file is checked as with upload_media: a SVG file is cleaned, an existing file is never replaced, some file types are refused. ' .
            'The response of the request describes the new media, as upload_media does. ' .
            'If you can not send HTTP requests yourself, use upload_media instead.';
    }

    public function properties(): array
    {
        return [
            'name' => [
                'type'        => 'string',
                'description' => 'The file name with its extension (ex: my-picture.png), without directory.',
            ],
            'dir' => [
                'type'        => 'string',
                'description' => 'Existing directory path relative to the media library root (see list_media), default: the root.',
            ],
        ];
    }

    public function required(): array
    {
        return ['name'];
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function available(): bool
    {
        return $this->canMedia();
    }

    public function call(array $args): array
    {
        $key = McpEndpoint::currentKey();
        if (!$key instanceof McpKey) {
            throw new McpToolException('An access key is required');
        }

        $dir  = $this->str($args, 'dir');
        $name = $this->newFileName($this->str($args, 'name'), $dir);

        $ticket = McpUploads::create($key->hash, $dir, $name);
        $url    = App::blog()->url() . App::url()->getURLFor(ApiServerMy::id(), McpUploadEndpoint::ID);

        return [
            'url'      => $url,
            'method'   => 'POST',
            'header'   => McpUploadEndpoint::HEADER,
            'ticket'   => $ticket,
            'name'     => $name,
            'dir'      => $dir,
            'expires'  => date('c', time() + McpUploads::LIFETIME),
            'max_size' => App::config()->maxUploadSize(),
            'example'  => 'curl -sS -X POST -H "' . McpUploadEndpoint::HEADER . ': <ticket>" ' .
                '-H "Content-Type: application/octet-stream" --data-binary @<local file> "' . $url . '"',
        ];
    }

    /**
     * Save the file sent with a ticket.
     *
     * Called by the upload endpoint, once the ticket and the user are checked.
     *
     * @param   McpUpload   $upload     The ticket
     * @param   string      $bits       The file content
     *
     * @throws  McpToolException    If the file can not be saved
     *
     * @return  array<string, mixed>    The file description
     */
    public function receive(McpUpload $upload, string $bits): array
    {
        if (!$this->canMedia()) {
            throw new McpToolException('Permission denied');
        }

        return $this->store($upload->name, $upload->dir, $bits);
    }
}
