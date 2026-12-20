<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp\ThirdParty\Series;

use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Plugin\ClaudetteMcp\Tool\PostTool;

/**
 * @brief       ClaudetteMcp series tools helper.
 * @ingroup     ClaudetteMcp
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
abstract class SeriesTool extends PostTool
{
    /**
     * The meta type of the plugin series.
     */
    protected const META_TYPE = 'serie';

    public function family(): string
    {
        return self::FAMILY_POSTS;
    }

    /**
     * The plugin series must be enabled (it can be disabled or removed after ClaudetteMcp is loaded).
     */
    public function available(): bool
    {
        return App::plugins()->moduleExists('series');
    }

    /**
     * Public URL of a serie.
     */
    protected function serieUrl(string $serie): string
    {
        return App::blog()->url() . App::url()->getURLFor(self::META_TYPE, rawurlencode($serie));
    }

    /**
     * Series of an entry, sorted.
     *
     * @return  array<int, string>
     */
    protected function seriesOf(MetaRecord $rs): array
    {
        $series = array_values(App::meta()->getMetaArray($rs->strField('post_meta'))[self::META_TYPE] ?? []);
        $series = array_values(array_filter(array_map(strval(...), $series), fn (string $s): bool => $s !== ''));
        sort($series, SORT_NATURAL | SORT_FLAG_CASE);

        return $series;
    }
}
