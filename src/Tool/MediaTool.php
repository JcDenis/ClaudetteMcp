<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp\Tool;

use Dotclear\App;
use Dotclear\Helper\File\Files;
use Dotclear\Helper\File\MediaFile;
use Dotclear\Helper\Html\Html;
use Dotclear\Plugin\ClaudetteMcp\McpSvgCleaner;
use Dotclear\Plugin\ClaudetteMcp\McpToolException;
use Exception;
use SimpleXMLElement;

/**
 * @brief       ClaudetteMcp media tools helper.
 * @ingroup     ClaudetteMcp
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
abstract class MediaTool extends PostTool
{
    /**
     * Check if current user can use the media library.
     */
    protected function canMedia(): bool
    {
        return $this->can(App::auth()::PERMISSION_MEDIA, App::auth()::PERMISSION_MEDIA_ADMIN);
    }

    /**
     * Get a media current user can see.
     *
     * Private media of other users are found only by media administrators.
     *
     * @throws  McpToolException    If media is not found
     */
    protected function file(int $id): MediaFile
    {
        $file = null;
        if ($id > 0) {
            try {
                $file = App::media()->getFile($id);
            } catch (Exception) {
                // Not found: $file stays null
            }
        }

        if (!$file instanceof MediaFile) {
            throw new McpToolException('Media not found, see list_media');
        }

        return $file;
    }

    /**
     * Check the name and the directory of a new file of the media library.
     *
     * @param   string  $name   The file name, without directory
     * @param   string  $dir    The directory, relative to the media library root
     *
     * @throws  McpToolException    If the name or the directory can not be used
     *
     * @return  string  The file name the media library will use
     */
    protected function newFileName(string $name, string $dir): string
    {
        if ($name === '' || str_contains($name, '/') || str_contains($name, '\\')) {
            throw new McpToolException('A file needs a name without directory');
        }

        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'svgz') {
            throw new McpToolException('A compressed SVG file (svgz) can not be checked, send it as a plain SVG file');
        }

        try {
            App::media()->chdir($dir);
            App::media()->getDir();
        } catch (Exception) {
            throw new McpToolException('Directory not found, see list_media');
        }

        // Same name as the one the media library will use
        $name = Files::tidyFileName($name);
        if ($name === '' || file_exists(App::media()->getPwd() . '/' . $name)) {
            throw new McpToolException(sprintf('A file named "%s" already exists in this directory, choose another name', $name));
        }

        return $name;
    }

    /**
     * Save a new file in the media library.
     *
     * A SVG file is cleaned first. An existing file is never replaced.
     *
     * @param   string  $name   The file name, without directory
     * @param   string  $dir    The directory, relative to the media library root
     * @param   string  $bits   The file content
     *
     * @throws  McpToolException    If the file can not be saved
     *
     * @return  array<string, mixed>    The file description
     */
    protected function store(string $name, string $dir, string $bits): array
    {
        $name = $this->newFileName($name, $dir);
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        if ($bits === '') {
            throw new McpToolException('The file content is empty');
        }

        // A SVG file is cleaned, whatever the way it was sent
        $removed = [];
        if ($ext === 'svg') {
            $cleaner = new McpSvgCleaner();
            $bits    = $cleaner->clean($bits);
            $removed = $cleaner->removed();
        }

        if (strlen($bits) > App::config()->maxUploadSize()) {
            throw new McpToolException(sprintf('The file is too big, the limit is %d bytes', App::config()->maxUploadSize()));
        }

        try {
            $id = (int) App::media()->uploadBits($name, $bits);
        } catch (Exception) {
            $id = 0;
        }

        if ($id < 1) {
            throw new McpToolException('The blog refused this file: its type is not allowed or the directory is not writable');
        }

        $res = $this->describeFile($this->file($id));
        if ($ext === 'svg') {
            $res['cleaned'] = $removed === [] ? 'nothing removed' : 'removed: ' . implode(', ', $removed);
        }

        return $res;
    }

    /**
     * Describe a media.
     *
     * @return  array<string, mixed>
     */
    protected function describeFile(MediaFile $file): array
    {
        $vars = get_object_vars($file);

        return [
            'id'    => isset($vars['media_id'])    && is_numeric($vars['media_id']) ? (int) $vars['media_id'] : 0,
            'name'  => $file->basename,
            'path'  => $file->relname,
            'title' => isset($vars['media_title']) && is_string($vars['media_title']) ? $vars['media_title'] : '',
            'type'  => (string) $file->type,
            'size'  => $file->size,
            'date'  => isset($vars['media_dtstr']) && is_string($vars['media_dtstr']) ? $vars['media_dtstr'] : '',
            'url'   => $file->file_url,
            'alt'         => $this->metaValue($file, 'AltText'),
            'description' => $this->metaValue($file, 'Description'),
            'private'     => (bool) ($vars['media_priv'] ?? false),
        ];
    }

    /**
     * Get a value of the media metadata (AltText, Description, ...).
     */
    protected function metaValue(MediaFile $file, string $name): string
    {
        if ($file->media_meta instanceof SimpleXMLElement) {
            foreach ($file->media_meta as $k => $v) {
                if ($k === $name) {
                    return Html::decodeEntities($v->__toString());
                }
            }
        }

        return '';
    }

    /**
     * Get media link type argument.
     *
     * @param   array<string, mixed>    $args   The arguments
     *
     * @throws  McpToolException    If link type can not be used
     */
    protected function link(array $args): string
    {
        $link = $this->str($args, 'link', 'attachment');
        if (!isset($this->links()[$link])) {
            throw new McpToolException('Unknown link type, use one of: ' . implode(', ', array_keys($this->links())));
        }

        return $link;
    }

    /**
     * Get arguments shared by tools linking a media to an entry.
     *
     * @return  array<string, array<string, mixed>>
     */
    protected function linkProperties(): array
    {
        $types = [];
        foreach ($this->links() as $link) {
            $types[] = '"' . $link->type . '" is ' . $link->description . ($link->single ? ' (an entry has only one)' : '');
        }

        return [
            'post_id' => [
                'type'        => 'integer',
                'description' => 'The entry ID (see list_posts).',
            ],
            'media_id' => [
                'type'        => 'integer',
                'description' => 'The media ID (see list_media).',
            ],
            'link' => [
                'type'        => 'string',
                'enum'        => array_keys($this->links()),
                'description' => 'The link type, default: attachment. ' . implode(', ', $types) . '.',
            ],
        ];
    }
}
