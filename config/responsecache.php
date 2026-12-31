<?php

use App\ResponseCache\CspNonceReplacer;
use App\ResponseCache\InertiaRequestHasher;
use App\ResponseCache\PublicResponseCacheProfile;
use App\ResponseCache\SetCookieHeaderReplacer;
use Spatie\ResponseCache\Replacers\CsrfTokenReplacer;
use Spatie\ResponseCache\Serializers\JsonSerializer;

return [
    /*
     * Determine if the response cache middleware should be enabled.
     */
    'enabled' => env('RESPONSE_CACHE_ENABLED', true),

    'cache' => [
        /*
         * Here you may define the cache store that should be used
         * to store requests. This can be the name of any store
         * that is configured in your app's cache.php config
         */
        'store' => env('RESPONSE_CACHE_DRIVER', 'response_cache'),

        /*
         * The default number of seconds responses will be cached
         * when using the default CacheProfile settings.
         */
        'lifetime_in_seconds' => (int) env('RESPONSE_CACHE_LIFETIME', 60 * 60 * 24 * 7),

        /*
         * If your cache driver supports tags, you may specify a tag
         * name here. All responses will be tagged. When clearing
         * the responsecache only items with that tag flushed.
         *
         * You may use a string or an array here.
         */
        'tag' => env('RESPONSE_CACHE_TAG', ''),
    ],

    'bypass' => [
        /*
         * The header name that will force a bypass of the cache.
         * This is useful when you want to see the performance
         * of your application without the caching enabled.
         */
        'header_name' => env('CACHE_BYPASS_HEADER_NAME'),

        /*
         * The header value that will force a cache bypass.
         */
        'header_value' => env('CACHE_BYPASS_HEADER_VALUE'),
    ],

    'debug' => [
        /*
         * Determines if debug headers are added to cached
         * responses. This can be handy for debugging how
         * response caching is performing in your app.
         */
        'enabled' => env('APP_DEBUG', false),

        /*
         * The name of the http header containing the
         * point at which the response was cached.
         */
        'cache_time_header_name' => 'X-Cache-Time',

        /*
         * The name of the header for the cache status that
         * indicates whether a response was HIT or MISS.
         */
        'cache_status_header_name' => 'X-Cache-Status',

        /*
         * The header name for the cache age in seconds.
         */
        'cache_age_header_name' => 'X-Cache-Age',

        /*
         * The header name used for the response cache key.
         * This is only added when app.debug is enabled.
         */
        'cache_key_header_name' => 'X-Cache-Key',
    ],

    /*
     * Not used: PublicResponseCacheProfile does not cache requests with query
     * parameters other than page and category, so tracking parameters such as
     * utm_* and gclid reach the rendered page unchanged.
     */
    'ignored_query_parameters' => [],

    /*
     * Requests with these headers bypass the cache. The package default also
     * lists X-Inertia, but InertiaRequestHasher gives Inertia visits their own
     * cache entries, so they stay cacheable here.
     */
    'excluded_request_headers' => [
        'X-Livewire',
        'X-Livewire-Navigate',
    ],

    /*
     * The given class determines if a request should be cached.
     * By default all successful GET-requests will be cached.
     * You can provide your own by using the CacheProfile.
     */
    'cache_profile' => PublicResponseCacheProfile::class,

    /*
     * This class is responsible for generating a hash for
     * a request. Used for looking up cached responses.
     */
    'hasher' => InertiaRequestHasher::class,

    /*
     * This class is responsible for serializing responses.
     */
    'serializer' => JsonSerializer::class,

    /*
     * Here you may define the replacers that will replace
     * dynamic content from the response. Each replacer
     * must always implement the Replacer interface.
     */
    'replacers' => [
        CsrfTokenReplacer::class,
        CspNonceReplacer::class,
        SetCookieHeaderReplacer::class,
    ],

    'warm' => [
        'base_url' => env('RESPONSE_CACHE_WARM_BASE_URL', env('APP_URL')),
        'batch_size' => (int) env('RESPONSE_CACHE_WARM_BATCH_SIZE', 50),
        'requests_per_second' => (int) env('RESPONSE_CACHE_WARM_REQUESTS_PER_SECOND', 0),
        'concurrency' => (int) env('RESPONSE_CACHE_WARM_CONCURRENCY', 20),
        'sitemap_path' => '/sitemap.xml',
        'timeout_in_seconds' => 30,
        'additional_urls' => [
            '/nieuws?category=Leden',
            '/nieuws?category=Netwerk',
            '/nieuws?category=Inspiratie',
            '/nieuws?category=Bestuur',
            '/kennis?category=Leden',
            '/kennis?category=Netwerk',
            '/kennis?category=Inspiratie',
            '/kennis?category=Tooling',
        ],
    ],
];
