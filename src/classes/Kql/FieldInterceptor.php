<?php

namespace JohannSchopplich\Headless\Kql;

use Kirby\Kql\Interceptors\Content\Field;

/**
 * KQL's field interceptor, also refusing the plugin's permalink and block
 * methods on a value the query supplies, where they would turn a draft's
 * UUID into its URL or parse blocks of the query's own making.
 */
class FieldInterceptor extends Field
{
    public const CONTENT_METHODS = [
        ...parent::CONTENT_METHODS,
        'resolvepermalinks',
        'toresolvedblocks',
        'toresolvedlayouts'
    ];
}
