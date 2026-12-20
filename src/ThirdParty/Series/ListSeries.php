<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp\ThirdParty\Series;

use Dotclear\App;

/**
 * @brief       ClaudetteMcp tool: list series (plugin series).
 * @ingroup     ClaudetteMcp
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class ListSeries extends SeriesTool
{
    public function name(): string
    {
        return 'list_series';
    }

    public function title(): string
    {
        return 'List blog series of entries';
    }

    public function description(): string
    {
        return 'Without "serie": list the series of the blog (plugin series), with their number of entries. ' .
            'With "serie": list the entries of this serie, in reading order (oldest first), without their content. ' .
            'A serie groups entries like a tag, and the blog shows links to the previous and next entries of the serie. ' .
            'Only published entries are listed by default; other statuses only for their author or a content administrator.';
    }

    public function properties(): array
    {
        return [
            'serie' => [
                'type'        => 'string',
                'description' => 'A serie name: list its entries instead of the series.',
            ],
            'status' => [
                'type'        => 'string',
                'enum'        => ['published', 'unpublished', 'scheduled', 'pending', 'all'],
                'description' => 'With "serie": entries status, default: published.',
            ],
        ];
    }

    public function call(array $args): array
    {
        $serie = $this->str($args, 'serie');

        if ($serie === '') {
            $rs = App::meta()->getMetadata([
                'meta_type' => self::META_TYPE,
                'order'     => 'meta_id ASC',
            ]);

            $series = [];
            while ($rs->fetch()) {
                $id       = $rs->strField('meta_id');
                $series[] = [
                    'serie'    => $id,
                    'nb_posts' => $rs->intField('count'),
                    'url'      => $this->serieUrl($id),
                ];
            }

            return ['series' => $series];
        }

        $params               = $this->visibility($this->str($args, 'status', 'published'), $this->types());
        $params['meta_type']  = self::META_TYPE;
        $params['meta_id']    = $serie;
        $params['no_content'] = true;
        $params['order']      = 'post_dt ASC';

        $rs    = App::meta()->getPostsByMeta($params);
        $posts = [];
        while ($rs->fetch()) {
            $posts[] = $this->describe($rs);
        }

        return [
            'serie' => $serie,
            'url'   => $this->serieUrl($serie),
            'total' => count($posts),
            'posts' => $posts,
        ];
    }
}
