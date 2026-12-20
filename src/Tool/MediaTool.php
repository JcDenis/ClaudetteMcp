<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp\Tool;

use Dotclear\App;
use Dotclear\Helper\File\MediaFile;
use Dotclear\Helper\Html\Html;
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
