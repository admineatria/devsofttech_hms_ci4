<?php

namespace Config;

use App\Filters\ApiAuthFilter;
use App\Filters\LoginThrottleFilter;
use App\Filters\SecureHeadersFilter;
use App\Filters\SingleActiveSessionFilter;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeadersFilter::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'singleSession' => SingleActiveSessionFilter::class,
        'apiAuth'       => ApiAuthFilter::class,
        'loginThrottle' => LoginThrottleFilter::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'pagecache',     // Web Page Caching
            'performance',   // Performance Metrics
            'secureheaders', // Unconditional security headers on all responses (including 404)
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array{
     *     before: array<string, array{except: list<string>|string}>|list<string>,
     *     after: array<string, array{except: list<string>|string}>|list<string>
     * }
     */
    public array $globals = [
        'before' => [
            'loginThrottle',
            'singleSession',
            'invalidchars',
            'csrf' => [
                'except' => [
                    'api/*',
                    'nhcx/api/*',
                    'AbdmGateway/*',
                    'AbdmHiu/*',
                    'records',
                    'records/*',
                    'v3/*',
                    'stt-proxy',
                    'stt-proxy/*',
                    'billing/charges',
                    'billing/charges/*',
                    'Medical/mobile_save_draft',
                    'Medical/mobile_save_audit',
                    'Medical/stock_audit_reconcile',
                    'Medical/mobile_*',
                    'medical/mobile_save_draft',
                    'medical/mobile_save_audit',
                    'medical/stock_audit_reconcile',
                    'medical/mobile_*',
                    'Opd_prescription/opd_medicince_*',
                    'opd_prescription/opd_medicince_*',
                ],
            ],
            // 'honeypot',
        ],
        'after' => [
            'secureheaders',
            // 'honeypot',
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [
        'loginThrottle' => [
            'before' => [
                'login',
                'login/*',
                'register',
                'register/*',
            ],
        ],
    ];
}
