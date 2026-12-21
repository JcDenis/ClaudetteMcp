<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp;

use Dotclear\App;
use Dotclear\Plugin\ApiServer\ApiServerEndpoint;

/**
 * @brief       ClaudetteMcp upload endpoint.
 * @ingroup     ClaudetteMcp
 *
 * Receives one file in the raw body of a POST request, with a ticket created by the tool create_media_upload.
 * The ticket is valid once, for a few minutes, for one user, one blog, one directory and one file name.
 * The access key that created the ticket must still be valid and give the media tools.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class McpUploadEndpoint extends ApiServerEndpoint
{
    public const ID = 'mcpupload';

    public const CACHE = false;

    /**
     * The request header used to send the ticket.
     *
     * @var     string  HEADER
     */
    public const HEADER = 'X-Upload-Ticket';

    /**
     * The ticket used for this call, null if there is no valid ticket.
     */
    private ?McpUpload $upload = null;

    /**
     * Only POST method is supported.
     */
    protected function checkEndpoint(): void
    {
        $method = isset($_SERVER['REQUEST_METHOD']) && is_string($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '';

        if ($method !== 'POST') {
            $this->sendRaw('', 405, 'application/json', ['Allow' => 'POST']);
        }
    }

    /**
     * User is authenticated by the ticket from request header, only from it.
     *
     * The ticket is used up by this call, whatever happens next.
     */
    protected function checkUser(): void
    {
        $name   = 'HTTP_' . strtoupper(str_replace('-', '_', self::HEADER));
        $ticket = isset($_SERVER[$name]) && is_string($_SERVER[$name]) ? trim($_SERVER[$name]) : '';
        $upload = $ticket === '' ? null : McpUploads::consume($ticket);

        // The access key that created the ticket must still be valid (not revoked, not expired, not read only, with media tools)
        $key = $upload instanceof McpUpload ? McpKeys::get($upload->key) : null;
        if ($upload instanceof McpUpload
            && $key instanceof McpKey
            && $key->user === $upload->user
            && !$key->readonly
            && $key->hasFamily(McpTool::FAMILY_MEDIA)
            && $this->setVerifiedUser($upload->user)
        ) {
            $this->upload = $upload;

            return;
        }

        $this->setVerifiedUser('');
        $this->fail(401, sprintf('Missing, used, expired or invalid ticket, send a ticket from the tool create_media_upload in the %s request header', self::HEADER));
    }

    protected function callEndpoint(): void
    {
        if (!$this->upload instanceof McpUpload) {
            $this->fail(401, 'Missing ticket');
        }

        $bits = $this->api->getBody();
        if ($bits === '') {
            $this->fail(400, 'The request body is empty, send the file content as the raw body of the request');
        }

        if (strlen($bits) > App::config()->maxUploadSize()) {
            $this->fail(413, sprintf('The file is too big, the limit is %d bytes', App::config()->maxUploadSize()));
        }

        try {
            $res = (new Tool\CreateMediaUpload())->receive($this->upload, $bits);
        } catch (McpToolException $e) {
            $this->fail(400, $e->getMessage());
        }

        $this->sendRaw((string) json_encode($res, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 201);
    }

    /**
     * Send an error and stop.
     *
     * @param   int     $code       The HTTP status code
     * @param   string  $message    The error message, for the assistant
     */
    private function fail(int $code, string $message): never
    {
        $this->sendRaw((string) json_encode(['error' => $message], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $code);
    }
}
