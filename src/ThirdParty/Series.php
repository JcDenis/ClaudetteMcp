<?php

declare(strict_types=1);

namespace Dotclear\Plugin\ClaudetteMcp\ThirdParty;

use ArrayObject;
use Dotclear\App;

/**
 * @brief       ClaudetteMcp support of the plugin series.
 * @ingroup     ClaudetteMcp
 *
 * The plugin series (by Franck Paul) groups entries in series,
 * with the meta type "serie" of Dotclear core, like tags.
 *
 * @author      Jean-Christian Paul Denis
 * @copyright   AGPL-3.0
 */
class Series
{
    public static function register(): void
    {
        App::behavior()->addBehavior('ClaudetteMcpAddTool', function (ArrayObject $tools): void {
            if (App::plugins()->moduleExists('series')) {
                $tools->append(new Series\ListSeries());
                $tools->append(new Series\SetPostSeries());
            }
        });
    }
}
