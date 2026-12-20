<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp\ThirdParty\Series;

use Dotclear\App;
use Dotclear\Plugin\ClaudetteMcp\McpToolException;

/**
 * @brief       ClaudetteMcp tool: set the series of an entry (plugin series).
 * @ingroup     ClaudetteMcp
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class SetPostSeries extends SeriesTool
{
    public function name(): string
    {
        return 'set_post_series';
    }

    public function title(): string
    {
        return 'Set the series of a blog entry';
    }

    public function description(): string
    {
        return 'Set the series of an entry (plugin series): the given list replaces its current series, an empty list removes them. ' .
            'A serie is created by its first entry (see list_series for existing ones). ' .
            'In a serie, entries are ordered by date. ' .
            'An entry can be changed only by its author or by a content administrator. ' .
            'On a published entry, the change is visible on the blog at once.';
    }

    public function properties(): array
    {
        return [
            'id' => [
                'type'        => 'integer',
                'description' => 'The entry ID (see list_posts).',
            ],
            'series' => [
                'type'        => 'array',
                'items'       => ['type' => 'string'],
                'description' => 'The complete list of series of the entry (it replaces existing series), empty to remove them.',
            ],
        ];
    }

    public function required(): array
    {
        return ['id', 'series'];
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function available(): bool
    {
        return parent::available() && $this->canWrite();
    }

    public function call(array $args): array
    {
        $id   = $this->int($args, 'id');
        $post = $this->fetch($id);

        if (!$this->editable($post)) {
            throw new McpToolException('You are not allowed to update this entry');
        }

        $meta = App::meta();
        $meta->delPostMeta($id, self::META_TYPE);
        foreach ($meta->splitMetaValues(implode(',', $this->strings($args, 'series'))) as $serie) {
            $meta->setPostMeta($id, self::META_TYPE, $serie);
        }

        // Read the entry again to give its series as stored
        $post = $this->fetch($id);

        return [
            'id'     => $id,
            'title'  => $post->strField('post_title'),
            'series' => $this->seriesOf($post),
        ];
    }
}
