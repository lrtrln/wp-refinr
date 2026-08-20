<?php

/**
 * Class Refine
 *
 * This class provides a set of optimization options for WordPress.
 *
 * @version 1.3.4
 */

namespace Refine;

use \WP_Error as WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if (!defined('ABSPATH') && (!defined('WP_CLI') || !WP_CLI)) {
    exit;
}

class Refine
{
    /**
     * Name of the wp_options entry storing the module configuration.
     */
    private const OPTION_KEY = 'refine_settings';

    public const INTERACTIVE_PAGE_SIZE = 12;

    /**
     * Registry of every available optimisation toggle.
     *
     * @var array<string, array{label:string, description:string, default:bool}>
     */
    private const OPTIONS = [
        'blockExternalHTTP'        => [
            'label'       => 'Block external HTTP requests',
            'description' => 'Prevent outbound HTTP requests on the front-end unless you are in the admin.',
            'default'     => false,
        ],
        'deferCSS'                 => [
            'label'       => 'Defer CSS loading',
            'description' => 'Dequeue styles during rendering and re-inject them asynchronously via loadCSS.',
            'default'     => false,
        ],
        'deferJS'                  => [
            'label'       => 'Defer JavaScript loading',
            'description' => 'Adds the defer attribute to enqueued scripts outside of wp-admin and the customizer.',
            'default'     => true,
        ],
        'disableComments'          => [
            'label'       => 'Disable comments',
            'description' => 'Removes comment support across the site and hides the admin UI.',
            'default'     => false,
        ],
        'disableEmbed'             => [
            'label'       => 'Disable embeds',
            'description' => 'Removes oEmbed scripts, discovery links and REST endpoints.',
            'default'     => false,
        ],
        'disableEmoji'             => [
            'label'       => 'Disable emoji support',
            'description' => 'Removes emoji scripts, styles and TinyMCE plugin.',
            'default'     => true,
        ],
        'disableFeeds'             => [
            'label'       => 'Disable RSS feeds',
            'description' => 'Disables feed endpoints and terminates feed requests.',
            'default'     => false,
        ],
        'disableHeartbeat'         => [
            'label'       => 'Disable Heartbeat API',
            'description' => 'Stops the WordPress heartbeat script from running in the admin.',
            'default'     => false,
        ],
        'disablejQuery'            => [
            'label'       => 'Disable jQuery',
            'description' => 'Deregisters the bundled jQuery handle on the front-end.',
            'default'     => false,
        ],
        'disablejQueryMigrate'     => [
            'label'       => 'Disable jQuery Migrate',
            'description' => 'Removes jquery-migrate from the default jQuery dependencies.',
            'default'     => true,
        ],
        'disableRestApi'           => [
            'label'       => 'Disable REST API',
            'description' => 'Removes REST API discovery links and turns off JSON endpoints.',
            'default'     => false,
        ],
        'disableRSD'               => [
            'label'       => 'Disable RSD links',
            'description' => 'Removes Really Simple Discovery links from wp_head.',
            'default'     => true,
        ],
        'disableShortlinks'        => [
            'label'       => 'Disable shortlinks',
            'description' => 'Removes shortlink tags from wp_head.',
            'default'     => true,
        ],
        'disableVersionNumbers'    => [
            'label'       => 'Strip version numbers from assets',
            'description' => 'Removes the ver query string from enqueued scripts and styles.',
            'default'     => true,
        ],
        'disableWLWManifest'       => [
            'label'       => 'Disable WLW manifest',
            'description' => 'Removes the Windows Live Writer manifest link.',
            'default'     => true,
        ],
        'disableWPVersion'         => [
            'label'       => 'Hide WordPress version',
            'description' => 'Removes generator meta tags exposing the WordPress version.',
            'default'     => true,
        ],
        'disableXMLRPC'            => [
            'label'       => 'Disable XML-RPC',
            'description' => 'Turns off XML-RPC endpoints and related headers.',
            'default'     => true,
        ],
        'disableThemeEditor'       => [
            'label'       => 'Disable theme editor',
            'description' => 'Defines DISALLOW_FILE_EDIT to prevent editing themes in the admin.',
            'default'     => true,
        ],
        'disableBlockCssInline'    => [
            'label'       => 'Disable block CSS inline',
            'description' => 'Dequeues Gutenberg block styles on the front-end.',
            'default'     => false,
        ],
        'disableBlockJsInline'     => [
            'label'       => 'Disable block JS inline',
            'description' => 'Dequeues Gutenberg inline block scripts on the front-end.',
            'default'     => false,
        ],
        'disableFontLibrary'       => [
            'label'       => 'Disable Font Library',
            'description' => 'Removes the Font Library feature and related admin UI.',
            'default'     => false,
        ],
        'disableSiteMap'           => [
            'label'       => 'Disable default sitemap',
            'description' => 'Turns off the core XML sitemap feature.',
            'default'     => false,
        ],
        'disableAutoUpdate'        => [
            'label'       => 'Disable automatic updates',
            'description' => 'Prevents WordPress, theme and plugin automatic updates.',
            'default'     => false,
        ],
        'disableCapitalPDangit'    => [
            'label'       => 'Disable capital_P_dangit',
            'description' => 'Stops WordPress from autocorrecting “wordpress” to “WordPress”.',
            'default'     => true,
        ],
        'disableWpMail'            => [
            'label'       => 'Disable wp_mail',
            'description' => 'Prevents wp_mail from sending any email.',
            'default'     => false,
        ],
        'disableWpSitemap'         => [
            'label'       => 'Disable WP sitemap',
            'description' => 'Alias for disabling the core sitemap endpoints.',
            'default'     => false,
        ],
        'disableIntermediateImage' => [
            'label'       => 'Disable intermediate image sizes',
            'description' => 'Stops WordPress from generating the default resized image formats.',
            'default'     => false,
        ],
        'disallowThemeInstall'     => [
            'label'       => 'Disallow theme installations',
            'description' => 'Prevents theme uploads and hides the installer UI.',
            'default'     => false,
        ],
        'disallowPluginInstall'    => [
            'label'       => 'Disallow plugin installations',
            'description' => 'Blocks plugin uploads and hides the install screens.',
            'default'     => false,
        ],
        'jqueryToFooter'           => [
            'label'       => 'Move jQuery to footer',
            'description' => 'Loads the core jQuery handle in the footer instead of the header.',
            'default'     => true,
        ],
        'limitCommentsJS'          => [
            'label'       => 'Limit comment-reply script',
            'description' => 'Loads the comment reply script only when the page needs it.',
            'default'     => true,
        ],
        'limitRevisions'           => [
            'label'       => 'Limit post revisions',
            'description' => 'Limits WordPress revisions to five unless overridden.',
            'default'     => true,
        ],
        'removeCommentsStyle'      => [
            'label'       => 'Remove comments widget style',
            'description' => 'Removes inline styles injected by the Recent Comments widget.',
            'default'     => true,
        ],
        'slowHeartbeat'            => [
            'label'       => 'Slow heartbeat',
            'description' => 'Increases the heartbeat interval to reduce admin AJAX load.',
            'default'     => true,
        ],
        'removeQueryString'        => [
            'label'       => 'Remove asset query strings',
            'description' => 'Strips ?ver query parameters from enqueued asset URLs.',
            'default'     => false,
        ],
        'blockUserEnumeration'     => [
            'label'       => 'Block user enumeration',
            'description' => 'Redirects author archive requests to the homepage.',
            'default'     => false,
        ],
        'redirect404ToHomepage'    => [
            'label'       => 'Redirect 404 to homepage',
            'description' => 'Redirects 404 requests to the site front page.',
            'default'     => false,
        ],
        'enableSvgUpload'          => [
            'label'       => 'Enable safe SVG uploads',
            'description' => 'Allows administrators to upload sanitised SVG files.',
            'default'     => false,
        ],
        'removeDashboardWidgets'   => [
            'label'       => 'Remove dashboard widgets',
            'description' => 'Cleans up default dashboard widgets and welcome panel.',
            'default'     => false,
        ],
    ];

    /**
     * Singleton instance of the service.
     */
    private static ?self $instance = null;
    /**
     * Holds the configurations for the optimizations.
     *
     * @var array $optimize An array of optimization settings.
     */
    private array $optimize = [];

    /**
     * Stores styles that need to be deferred.
     *
     * @var array
     */
    private array $styles = [];

    /**
     * Provide metadata for interactive UIs (e.g., wplus).
     *
     * @return array<string,mixed>
     */
    public static function getInteractiveConfiguration(): array
    {
        $schema = [];

        foreach (self::getOptionSchema() as $key => $meta) {
            $schema[] = [
                'key'         => $key,
                'label'       => $meta['label'],
                'description' => $meta['description'],
                'default'     => $meta['default'],
            ];
        }

        return [
            'type'    => 'toggle-list',
            'version' => 1,
            'title'   => 'Refine options',
            'actions' => [
                'list'   => 'refine interactive',
                'toggle' => 'refine interactive --toggle=%s --value=%s',
            ],
            'defaults' => [
                'per_page' => self::INTERACTIVE_PAGE_SIZE,
            ],
            'schema' => $schema,
        ];
    }

    /**
     * Constructor.
     *
     * @param array $optimizations An array of optimisation options to conduct.
     *
     * @since 1.0
     */
    public function __construct(array $optimizations = [])
    {
        self::$instance   = $this;
        $this->optimize   = self::sanitizeSettings($optimizations);
        $this->optimize();
    }

    /**
     * Bootstrap the service and register CLI bindings.
     */
    public static function bootstrap(): void
    {
        if (false === get_option(self::OPTION_KEY, false)) {
            add_option(self::OPTION_KEY, self::getDefaultOptions());
        }

        $settings = self::loadSettings();
        new self($settings);

        add_action('rest_api_init', [self::class, 'registerRestRoutes']);
    }

    /**
     * Retrieve the singleton instance.
     */
    public static function instance(): ?self
    {
        return self::$instance;
    }

    /**
     * Return the available optimisation schema.
     *
     * @return array<string, array{label:string, description:string, default:bool}>
     */
    public static function getOptionSchema(): array
    {
        return self::OPTIONS;
    }

    /**
     * Describe the interactive list for generic dashboards.
     */
    public static function getInteractiveList(int $page = 1, int $perPage = self::INTERACTIVE_PAGE_SIZE): array
    {
        $page    = max(1, $page);
        $perPage = max(1, $perPage);
        $schema  = self::getOptionSchema();
        $state   = self::loadSettings();
        $total   = count($schema);
        $pages   = max(1, (int) ceil($total / $perPage));
        $page    = min($page, $pages);
        $offset  = ($page - 1) * $perPage;
        $slice   = array_slice($schema, $offset, $perPage, true);

        $items = [];
        foreach ($slice as $key => $meta) {
            $items[] = [
                'key'         => $key,
                'label'       => $meta['label'],
                'description' => $meta['description'],
                'checked'     => !empty($state[$key]),
            ];
        }

        return [
            'type'        => 'toggle-list',
            'title'       => 'Refine options',
            'description' => 'Toggle optimisation options.',
            'page'        => $page,
            'per_page'    => $perPage,
            'total_items' => $total,
            'total_pages' => $pages,
            'items'       => $items,
        ];
    }

    /**
     * Toggle an option and return the updated payload.
     */
    public static function toggleInteractiveOption(string $key, bool $enable, int $page = 1, int $perPage = self::INTERACTIVE_PAGE_SIZE): array
    {
        if (!array_key_exists($key, self::getOptionSchema())) {
            return [
                'error' => sprintf('Unknown option "%s".', $key),
            ];
        }

        $settings          = self::loadSettings();
        $settings[$key]    = $enable;
        self::saveSettings($settings);

        return array_merge(
            self::getInteractiveList($page, $perPage),
            [
                'message' => sprintf('%s %s.', $enable ? 'Enabled' : 'Disabled', self::getOptionSchema()[$key]['label']),
            ]
        );
    }

    /**
     * Return the defaults for every toggle.
     *
     * @return array<string,bool>
     */
    public static function getDefaultOptions(): array
    {
        $defaults = [];

        foreach (self::OPTIONS as $key => $meta) {
            $defaults[$key] = (bool) $meta['default'];
        }

        return $defaults;
    }

    /**
     * Load persisted settings merged with defaults.
     *
     * @return array<string,bool>
     */
    public static function loadSettings(): array
    {
        $stored = get_option(self::OPTION_KEY, []);

        return self::sanitizeSettings(is_array($stored) ? $stored : []);
    }

    /**
     * Persist optimisation settings.
     *
     * @param array<string,bool|int|string> $settings Raw settings map.
     * @param bool                           $mergeWithCurrent Whether to merge with the current stored settings.
     *
     * @return array<string,bool> Sanitised settings that were saved.
     */
    public static function saveSettings(array $settings, bool $mergeWithCurrent = true): array
    {
        $base      = $mergeWithCurrent ? self::loadSettings() : [];
        $sanitised = self::sanitizeSettings(array_merge($base, $settings));
        update_option(self::OPTION_KEY, $sanitised);

        if (self::$instance instanceof self) {
            self::$instance->optimize = $sanitised;
        }

        return $sanitised;
    }

    /**
     * Register REST API routes for external dashboards (e.g. wplus).
     */
    public static function registerRestRoutes(): void
    {
        register_rest_route(
            'refine/v1',
            '/interactive',
            [
                [
                    'methods'             => WP_REST_Server::READABLE,
                    'callback'            => [self::class, 'restInteractiveList'],
                    'permission_callback' => [self::class, 'restCanManage'],
                    'args'                => [
                        'page'     => ['type' => 'integer', 'default' => 1],
                        'per_page' => ['type' => 'integer', 'default' => 12],
                    ],
                ],
                [
                    'methods'             => WP_REST_Server::EDITABLE,
                    'callback'            => [self::class, 'restInteractiveToggle'],
                    'permission_callback' => [self::class, 'restCanManage'],
                    'args'                => [
                        'key'      => ['type' => 'string', 'required' => true],
                        'enable'   => ['type' => 'boolean', 'required' => true],
                        'page'     => ['type' => 'integer', 'default' => 1],
                        'per_page' => ['type' => 'integer', 'default' => 12],
                    ],
                ],
            ]
        );

        register_rest_route(
            'refine/v1',
            '/options',
            [
                [
                    'methods'  => WP_REST_Server::READABLE,
                    'callback' => [self::class, 'restGetOptions'],
                ],
                [
                    'methods'  => WP_REST_Server::EDITABLE,
                    'callback' => [self::class, 'restUpdateOptions'],
                    'args'     => [
                        'settings' => [
                            'type'     => 'object',
                            'required' => true,
                        ],
                    ],
                ],
            ]
        );
    }

    /**
     * REST handler: return schema + current settings.
     */
    public static function restGetOptions(WP_REST_Request $request): WP_REST_Response
    {
        unset($request);

        return new WP_REST_Response([
            'settings' => self::loadSettings(),
            'schema'   => self::getOptionSchema(),
        ]);
    }

    /**
     * REST handler: persist submitted settings.
     */
    public static function restUpdateOptions(WP_REST_Request $request): WP_REST_Response
    {
        $payload  = $request->get_json_params();
        $settings = [];

        if (is_array($payload) && isset($payload['settings']) && is_array($payload['settings'])) {
            $settings = $payload['settings'];
        }

        $saved = self::saveSettings($settings);

        return new WP_REST_Response([
            'settings' => $saved,
            'schema'   => self::getOptionSchema(),
        ]);
    }

    public static function restInteractiveList(WP_REST_Request $request): WP_REST_Response
    {
        $page    = (int) $request['page'];
        $perPage = (int) $request['per_page'];

        return new WP_REST_Response(
            self::getInteractiveList($page, $perPage)
        );
    }

    public static function restInteractiveToggle(WP_REST_Request $request): WP_REST_Response
    {
        $payload = self::toggleInteractiveOption(
            (string) $request['key'],
            (bool) $request['enable'],
            (int) $request['page'],
            (int) $request['per_page']
        );

        return new WP_REST_Response($payload);
    }

    /**
     * REST permission callback.
     */
    public static function restCanManage(): bool
    {
        return current_user_can('manage_options');
    }

    /**
     * Expose the current optimisation map.
     *
     * @return array<string,bool>
     */
    public function getSettings(): array
    {
        return $this->optimize;
    }

    /**
     * Normalise provided settings against the defaults.
     *
     * @param array<string,mixed> $settings
     *
     * @return array<string,bool>
     */
    private static function sanitizeSettings(array $settings): array
    {
        $sanitised = [];

        foreach (self::getDefaultOptions() as $key => $default) {
            if (array_key_exists($key, $settings)) {
                $sanitised[$key] = filter_var(
                    $settings[$key],
                    FILTER_VALIDATE_BOOLEAN,
                    FILTER_NULL_ON_FAILURE
                );

                if ($sanitised[$key] === null) {
                    $sanitised[$key] = (bool) $default;
                }
            } else {
                $sanitised[$key] = (bool) $default;
            }
        }

        return $sanitised;
    }

    /**
     * Run each enabled optimisation.
     *
     * @since 1.0
     * @return void
     */
    private function optimize()
    {
        foreach ($this->optimize as $key => $value) {

            if ($value === true && method_exists($this, $key)) {
                $this->$key();
            }
        }
    }

    /**
     * Adds a filter to block external HTTP requests.
     *
     * This function uses WordPress's add_filter() function to add a filter to block external HTTP requests.
     * The filter is added to the 'pre_http_request' hook and returns a new WP_Error object with the message
     * 'http_request_failed'. The filter is only added if the current request is not an admin request.
     *
     * @since 1.0
     * @return void
     */
    private function blockExternalHTTP()
    {
        if (!is_admin()) {
            add_filter('pre_http_request', [$this, 'preemptExternalHttp'], 100, 3);
        }
    }

    public function preemptExternalHttp($preempt, $args, $url)
    {
        unset($preempt, $args, $url);

        return new WP_Error('http_request_failed', __('Request blocked by Refine HTTP protection.'));
    }

    /**
     * Defers all CSS using loadCSS.
     *
     * @since 1.0
     * @return void
     */
    private function deferCSS()
    {

        add_action('wp_enqueue_scripts', [$this, 'captureDeferredStyles'], 9999);
        add_action('wp_head', [$this, 'printDeferredStyles'], 9999);
    }

    public function captureDeferredStyles()
    {
        if (is_customize_preview()) {
            return;
        }

        global $wp_styles;

        $this->styles = [];

        foreach ($wp_styles->queue as $style) {
            $this->styles[] = $wp_styles->registered[$style];
            $dependencies   = $wp_styles->registered[$style]->deps;

            if (!$dependencies) {
                continue;
            }

            foreach ($dependencies as $dependency) {
                $this->styles[] = $wp_styles->registered[$dependency];
            }
        }

        $this->styles = array_unique($this->styles, SORT_REGULAR);

        foreach ($this->styles as $style) {
            wp_dequeue_style($style->handle);
        }
    }

    public function printDeferredStyles()
    {
        if (is_customize_preview()) {
            return;
        }

        // Based on Filament Group loadCSS (MIT): https://github.com/filamentgroup/loadCSS
        $output = '<script>function loadCSS(a,b,c,d){"use strict";var e=window.document.createElement("link"),f=b||window.document.getElementsByTagName("script")[0],g=window.document.styleSheets;return e.rel="stylesheet",e.href=a,e.media="only x",d&&(e.onload=d),f.parentNode.insertBefore(e,f),e.onloadcssdefined=function(b){for(var c,d=0;d<g.length;d++)g[d].href&&g[d].href.indexOf(a)>-1&&(c=!0);c?b():setTimeout(function(){e.onloadcssdefined(b)})},e.onloadcssdefined(function(){e.media=c||"all"}),e}';
        foreach ($this->styles as $style) {
            if (isset($style->extra['conditional'])) {
                continue;
            }

            if (strpos($style->src, 'http') === false) {
                $style->src = site_url() . $style->src;
            }

            $output .= 'loadCSS("' . $style->src . '", "", "' . $style->args . '");';
        }
        $output .= '</script>';

        echo $output;
    }

    /**
     * Defers all JS
     *
     * @since 1.0
     * @return void
     */
    private function deferJS()
    {
        // Deferred JS breaks the customizer or the Gutenberg editor, so skip it here.
        if (is_customize_preview() || is_admin()) {
            return;
        }

        add_filter('script_loader_tag', [$this, 'filterDeferScriptLoaderTag'], 10, 1);
    }

    public function filterDeferScriptLoaderTag($tag)
    {
        return str_replace(' src', ' defer="defer" src', $tag);
    }

    /**
     * Disables the support and appearance of comments
     *
     * @since 1.0
     * @return void
     */
    private function disableComments()
    {

        // by default, comments are closed.
        if (is_admin()) {
            update_option('default_comment_status', 'closed');
        }

        // Close comments and pings.
        add_filter('comments_open', '__return_false', 20, 2);
        add_filter('pings_open', '__return_false', 20, 2);

        // Disables admin support for post types and menus
        add_action('admin_init', [$this, 'removeCommentsSupportFromPostTypes']);

        // Remove the comments menu from the left dashboard menu.
        add_action('admin_menu', [$this, 'removeCommentsMenu']);

        // Removes comment menu from admin bar
        add_action('wp_before_admin_bar_render', [$this, 'removeAdminBarComments']);
    }

    public function removeCommentsSupportFromPostTypes()
    {
        $post_types = get_post_types();

        foreach ($post_types as $post_type) {
            if (post_type_supports($post_type, 'comments')) {
                remove_post_type_support($post_type, 'comments');
                remove_post_type_support($post_type, 'trackbacks');
            }
        }
    }

    public function removeCommentsMenu()
    {
        remove_menu_page('edit-comments.php');
    }

    public function removeAdminBarComments()
    {
        global $wp_admin_bar;
        $wp_admin_bar->remove_menu('comments');
    }

    /**
     * Removes the embed JavaScript and references.
     *
     * @since 1.0
     * @return void
     */
    private function disableEmbed()
    {

        add_action('wp_enqueue_scripts', [$this, 'deregisterWpEmbedScript'], 100);

        add_action('init', [$this, 'removeEmbedFeatures']);
    }

    public function deregisterWpEmbedScript()
    {
        wp_deregister_script('wp-embed');
    }

    public function removeEmbedFeatures()
    {
        remove_action('wp_head', 'wp_oembed_add_host_js');
        remove_action('wp_head', 'wp_oembed_add_discovery_links');
        remove_action('rest_api_init', 'wp_oembed_register_route');
        remove_filter('oembed_dataparse', 'wp_filter_oembed_result', 10);
        add_filter('embed_oembed_discover', '__return_false');
    }

    /**
     * Disables access to the REST API.
     *
     * @since 1.0
     * @return void
     */
    private function disableRestApi()
    {

        // Remove the references to the JSON api
        remove_action('wp_head', 'rest_output_link_wp_head', 10);
        remove_action('wp_head', 'wp_oembed_add_discovery_links', 10);
        remove_action('rest_api_init', 'wp_oembed_register_route');
        add_filter('embed_oembed_discover', '__return_false');
        remove_filter('oembed_dataparse', 'wp_filter_oembed_result', 10);
        remove_action('wp_head', 'wp_oembed_add_discovery_links');
        remove_action('wp_head', 'wp_oembed_add_host_js');
        remove_action('template_redirect', 'rest_output_link_header', 11, 0);

        // Disable the API completely
        add_filter('json_enabled', '__return_false');
        add_filter('json_jsonp_enabled', '__return_false');
        add_filter('rest_enabled', '__return_false');
        add_filter('rest_jsonp_enabled', '__return_false');
    }

    /**
     * Removes WP Emoji
     *
     * @since 1.0
     * @return void
     */
    private function disableEmoji()
    {
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('admin_print_styles', 'print_emoji_styles');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');

        /**
         * Removes Emoji from the TinyMCE Editor
         *
         * @param array $plugins The plugins hooked onto the TinyMCE Editor
         */
        add_filter('tiny_mce_plugins', [$this, 'filterTinyMcePluginsWithoutEmoji'], 10, 1);
    }

    public function filterTinyMcePluginsWithoutEmoji($plugins)
    {
        if (!is_array($plugins)) {
            return [];
        }

        return array_diff($plugins, ['wpemoji']);
    }

    /**
     * Removes links to RSS feeds
     *
     * @since 1.0
     * @return void
     */
    private function disableFeeds()
    {
        remove_action('wp_head', 'feed_links_extra', 3);
        remove_action('wp_head', 'feed_links', 2);
        add_action('do_feed', [$this, 'disableFeedsHook'], 1);
        add_action('do_feed_rdf', [$this, 'disableFeedsHook'], 1);
        add_action('do_feed_rss', [$this, 'disableFeedsHook'], 1);
        add_action('do_feed_rss2', [$this, 'disableFeedsHook'], 1);
        add_action('do_feed_atom', [$this, 'disableFeedsHook'], 1);
    }

    /**
     * Removes the actual feed links
     *
     * @since 1.0
     * @return void
     */
    public function disableFeedsHook()
    {
        wp_die('<p>' . __('Feed disabled by Refine.') . '</p>');
    }

    /**
     * Removes the WP Heartbeat API. Caution: this disables the autosave functionality.
     *
     * @since 1.0
     * @return void
     */
    private function disableHeartbeat()
    {
        add_action('admin_enqueue_scripts', [$this, 'deregisterHeartbeatScript']);
    }

    public function deregisterHeartbeatScript()
    {
        wp_deregister_script('heartbeat');
    }

    /**
     * Deregisters jQuery.
     *
     * @since 1.0
     * @return void
     */
    private function disablejQuery()
    {
        add_action('wp_enqueue_scripts', [$this, 'deregisterJQuery'], 100);
    }

    public function deregisterJQuery()
    {
        wp_deregister_script('jquery');
    }

    /**
     * Deregisters jQuery Migrate by removing the dependency.
     *
     * @since 1.0
     * @return void
     */
    private function disablejQueryMigrate()
    {

        add_filter('wp_default_scripts', [$this, 'removeJQueryMigrateDependency']);
    }

    public function removeJQueryMigrateDependency($scripts)
    {
        if (!empty($scripts->registered['jquery'])) {
            $scripts->registered['jquery']->deps = array_diff($scripts->registered['jquery']->deps, ['jquery-migrate']);
        }
    }

    /**
     * Disables RSD Links, used by pingbacks
     *
     * @since 1.0
     * @return void
     */
    private function disableRSD()
    {
        remove_action('wp_head', 'rsd_link');
    }

    /**
     * Removes the WP Shortlink
     *
     * @since 1.0
     * @return void
     */
    private function disableShortlinks()
    {
        remove_action('wp_head', 'wp_shortlink_wp_head', 10, 0);
    }

    /**
     * Removes the version hook on scripts and styles.
     *
     * @since 1.0
     */
    private function disableVersionNumbers()
    {
        add_filter('style_loader_src', [$this, 'disableVersionNumbersHook'], 9999);
        add_filter('script_loader_src', [$this, 'disableVersionNumbersHook'], 9999);
    }

    /**
     * Removes version numbers from scripts and styles.
     * The absence of version numbers increases the likelihood of scripts and styles being cached.
     *
     * @since 1.0
     * @param string $src The URL of the script or style.
     */
    public function disableVersionNumbersHook($src)
    {

        if (strpos($src, 'ver=' . get_bloginfo('version'))) {
            $src = remove_query_arg('ver', $src);
        }

        return $src;
    }

    /**
     * Removes WLW manifest bloat
     *
     * @since 1.0
     * @return void
     */
    private function disableWLWManifest()
    {
        remove_action('wp_head', 'wlwmanifest_link');
    }

    /**
     * Removes the WP Version as generated by WP
     *
     * @since 1.0
     * @return void
     */
    private function disableWPVersion()
    {
        remove_action('wp_head', 'wp_generator');
        add_filter('the_generator', '__return_null');
    }

    /**
     * Disables XML RPC. Warning, makes some functions unavailable!
     *
     * @since 1.0
     * @return void
     */
    private function disableXMLRPC()
    {

        if (is_admin()) {
            update_option('default_ping_status', 'closed'); // Might do something else here to reduce our queries
        }

        add_filter('xmlrpc_enabled', '__return_false');
        add_filter('pre_update_option_enable_xmlrpc', '__return_false');
        add_filter('pre_option_enable_xmlrpc', '__return_zero');

        /**
         * Unsets XML-RPC headers.
         *
         * @since 1.0
         * @param array $headers The array of wp headers
         */
        add_filter('wp_headers', [$this, 'removeXmlrpcPingbackHeader'], 10, 1);

        /**
         * Unsets XML-RPC methods for pingbacks.
         *
         * @since 1.0
         * @param array $methods The array of xmlrpc methods
         */
        add_filter('xmlrpc_methods', [$this, 'filterXmlrpcMethods'], 10, 1);
    }

    public function removeXmlrpcPingbackHeader($headers)
    {
        if (isset($headers['X-Pingback'])) {
            unset($headers['X-Pingback']);
        }

        return $headers;
    }

    public function filterXmlrpcMethods($methods)
    {
        unset($methods['pingback.ping']);
        unset($methods['pingback.extensions.getPingbacks']);

        return $methods;
    }

    /**
     * Disable the generation of intermediate image sizes.
     *
     * This function removes the default image sizes (thumbnail, medium, medium_large, large)
     * from the list of image sizes that WordPress generates during the image upload process.
     * The $sizes array is modified by unsetting these specific sizes, preventing their creation.
     *
     * @since 1.3.3
     * @param array $sizes Array of intermediate image sizes.
     *
     * @return array Modified array of image sizes with the specified sizes removed.
     */
    private function disableIntermediateImage()
    {
        add_filter('intermediate_image_sizes_advanced', [$this, 'filterIntermediateImageSizes']);
    }

    public function filterIntermediateImageSizes($sizes)
    {
        unset($sizes['thumbnail']);
        unset($sizes['medium']);
        unset($sizes['medium_large']);
        unset($sizes['large']);

        return $sizes;
    }

    private function disallowThemeInstall()
    {
        add_filter('wp_handle_upload_prefilter', [$this, 'disallowThemeZipUpload']);

        add_action('admin_print_styles-theme-install.php', [$this, 'hideThemeUploadToggle']);

        add_action('admin_menu', [$this, 'removeThemeInstallMenus'], 999);
    }

    public function disallowThemeZipUpload($file)
    {
        if (isset($_FILES['themezip']) && pathinfo($file['name'], PATHINFO_EXTENSION) === 'zip') {
            $file['type']  = 'disallowed';
            $file['error'] = esc_html__("Theme upload is not allowed.", 'wpmastertoolkit');
        }

        return $file;
    }

    public function hideThemeUploadToggle()
    {
        print <<<HTML
        <style>
            .upload-view-toggle {
                display: none !important;
            }
        </style>
        HTML;
    }

    public function removeThemeInstallMenus()
    {
        remove_submenu_page('themes.php', 'theme-install.php');
        remove_submenu_page('themes.php', 'themes.php');
    }

    private function disallowPluginInstall()
    {
        add_filter('wp_handle_upload_prefilter', [$this, 'disallowPluginZipUpload']);

        add_action('admin_print_styles-plugin-install.php', [$this, 'hidePluginUploadToggle']);

        add_action('admin_menu', [$this, 'removePluginInstallMenu'], 999);

        add_action('admin_head', [$this, 'hidePluginInstallButton']);
    }

    public function disallowPluginZipUpload($file)
    {
        if (isset($_FILES['pluginzip']) && pathinfo($file['name'], PATHINFO_EXTENSION) === 'zip') {
            $file['type']  = 'disallowed';
            $file['error'] = esc_html__("Plugin upload is not allowed.", 'wpmastertoolkit');
        }

        return $file;
    }

    public function hidePluginUploadToggle()
    {
        print <<<HTML
        <style>
            .upload-view-toggle {
                display: none !important;
            }
        </style>
        HTML;
    }

    public function removePluginInstallMenu()
    {
        remove_submenu_page('plugins.php', 'plugin-install.php');
    }

    public function hidePluginInstallButton()
    {
        print <<<HTML
            <style>
                .plugins-php .page-title-action { display: none !important; }
            </style>
        HTML;
    }

    /**
     * Puts jQuery in the footer.
     *
     * @since 1.0
     * @return void
     */
    private function jqueryToFooter()
    {
        add_action('wp_enqueue_scripts', [$this, 'moveJQueryToFooter']);
    }

    public function moveJQueryToFooter()
    {
        wp_deregister_script('jquery');
        wp_register_script('jquery', includes_url('/js/jquery/jquery.js'), false, null, true);
        wp_enqueue_script('jquery');
    }

    /**
     * Limits the comment reply JS to the places where it's needed
     *
     * @since 1.0
     * @return void
     */
    private function limitCommentsJS()
    {

        add_action('wp_print_scripts', [$this, 'controlCommentReplyScript'], 100);
    }

    public function controlCommentReplyScript()
    {
        if (is_singular()
            && (get_option('thread_comments') == 1)
            && comments_open()
            && get_comments_number()) {
            wp_enqueue_script('comment-reply');
        } else {
            wp_dequeue_script('comment-reply');
        }
    }

    /**
     * Limits post revisions
     *
     * @since 1.0
     * @return void
     */
    private function limitRevisions()
    {

        add_filter('wp_revisions_to_keep', [$this, 'filterRevisionsToKeep'], 10, 2);
    }

    public function filterRevisionsToKeep($num, $post)
    {
        unset($post);

        if (defined('WP_POST_REVISIONS')) {
            if (WP_POST_REVISIONS === false) {
                return 0;
            }

            if (is_numeric(WP_POST_REVISIONS)) {
                return (int) WP_POST_REVISIONS;
            }
        }

        return 5;
    }

    /**
     * Removes the styling added to the header for recent comments
     *
     * @since 1.0
     * @return void
     */
    private function removeCommentsStyle()
    {
        add_action('widgets_init', [$this, 'deregisterRecentCommentsStyle']);
    }

    public function deregisterRecentCommentsStyle()
    {
        global $wp_widget_factory;
        remove_action(
            'wp_head',
            [$wp_widget_factory->widgets['WP_Widget_Recent_Comments'], 'recent_comments_style']
        );
    }

    /**
     * Adds a filter to modify the heartbeat settings.
     *
     * This function uses WordPress's add_filter() function to add a filter to modify the heartbeat settings.
     * The filter is added to the 'heartbeat_settings' hook and sets the interval to 60 seconds.
     *
     * @since 1.0
     * @return void
     */
    private function slowHeartbeat()
    {

        add_filter('heartbeat_settings', [$this, 'modifyHeartbeatSettings']);
    }

    public function modifyHeartbeatSettings($settings)
    {
        $settings['interval'] = 60;

        return $settings;
    }

    /**
     * Adds filters to remove query strings from script and style loader URLs.
     *
     * This function uses WordPress's add_filter() function to add two filters to remove query strings from
     * script and style loader URLs. The filters are added to the 'script_loader_src' and 'style_loader_src' hooks.
     * The 'removeQueryStringsSplit' method is used as the callback function for both filters.
     * The filters are only added if the current request is not an admin request.
     *
     * @since 1.0
     * @return void
     */
    private function removeQueryString()
    {
        if (!is_admin()) {
            add_filter('script_loader_src', [$this, 'removeQueryStringsSplit'], 15);
            add_filter('style_loader_src', [$this, 'removeQueryStringsSplit'], 15);
        }
    }

    /**
     * Removes query strings from a URL.
     *
     * This function uses regular expressions to remove query strings from a URL.
     * The function takes a single parameter, which is the URL to remove query strings from.
     * The function splits the URL into two parts using the '?' character as the delimiter.
     * The function then splits the first part into two parts using the '&' character as the delimiter.
     * The function returns the first part of the URL, which is the URL without the query strings.
     *
     * @param string $src The URL to remove query strings from.
     * @since 1.0
     * @return string The URL without the query strings.
     */
    public function removeQueryStringsSplit($src)
    {
        $output = preg_split("/(&ver|\?ver)/", $src);

        return $output[0];
    }

    /**
     * Disable Dashicons on Front-end
     * Dashicons are utilized in the admin console, and if not using them to
     * load any icons on front-end then you may want to disable it.
     *
     * @since 1.0
     * @return void
     */
    private function disableDashicons()
    {
        add_action('wp_enqueue_scripts', [$this, 'maybeDisableDashicons']);
    }

    public function maybeDisableDashicons()
    {
        if (current_user_can('update_core')) {
            wp_dequeue_style('dashicons');
            wp_deregister_style('dashicons');
        }
    }

    /**
     * Prevents user enumeration on author pages.
     *
     * This function hooks into the 'template_redirect' action in WordPress
     * and redirects users to the home page if the current page is an author
     * page, effectively preventing user enumeration.
     *
     * @since 1.1
     * @return void
     */
    private function blockUserEnumeration()
    {
        add_action('template_redirect', [$this, 'redirectAuthorArchive']);
    }

    public function redirectAuthorArchive()
    {
        if (!is_author()) {
            return;
        }

        $redirect_url = home_url('/');
        wp_redirect($redirect_url, 301);

        exit;
    }

    /**
     * Redirects 404 errors to the homepage.
     *
     * This function hooks into the 'wp' action in WordPress and checks if the
     * current page is a 404 error, and if it's not an admin page, a cron job,
     * or an XML-RPC request, it performs a 301 permanent redirect to the site's
     * homepage.
     *
     * @since 1.1
     * @return void
     */
    private function redirect404ToHomepage()
    {
        add_filter('wp', [$this, 'maybeRedirect404ToHomepage']);
    }

    public function maybeRedirect404ToHomepage()
    {
        if (!is_404()
            || is_admin()
            || (defined('DOING_CRON') && DOING_CRON)
            || (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST)) {
            return;
        }

        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . home_url());

        exit();
    }

    /**
     * Enables SVG file uploads in WordPress.
     *
     * This function hooks into WordPress filters to allow the uploading of SVG
     * files. It modifies the file type and extension checks to include SVG
     * files and adds the SVG MIME type to the allowed list.
     *
     * @since 1.1
     * @return void
     */
    private function enableSvgUpload()
    {
        add_filter('wp_check_filetype_and_ext', [$this, 'allowSvgFiletype'], 10, 4);

        add_filter('upload_mimes', [$this, 'allowSvgMimeForAdmins']);

        add_filter('wp_handle_upload_prefilter', [$this, 'sanitizeSvgUpload']);
    }

    public function allowSvgFiletype($data, $file, $filename, $mimes)
    {
        if (!current_user_can('manage_options')) {
            return $data;
        }

        $filetype = wp_check_filetype($filename, $mimes);

        if ($filetype['ext'] !== 'svg') {
            return $data;
        }

        return [
            'ext'             => 'svg',
            'type'            => 'image/svg+xml',
            'proper_filename' => $data['proper_filename'],
        ];
    }

    public function allowSvgMimeForAdmins($mimes)
    {
        if (current_user_can('manage_options')) {
            $mimes['svg'] = 'image/svg+xml';
        }

        return $mimes;
    }

    public function sanitizeSvgUpload($file)
    {
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($extension !== 'svg') {
            return $file;
        }

        if (!current_user_can('manage_options')) {
            $file['error'] = esc_html__('You are not allowed to upload SVG files.', 'lrtrln');

            return $file;
        }

        $content = file_get_contents($file['tmp_name']);

        if ($content === false) {
            $file['error'] = esc_html__('Unable to read uploaded SVG file.', 'lrtrln');

            return $file;
        }

        $sanitized = $this->sanitizeSvg($content);

        if ($sanitized === false) {
            $file['error'] = esc_html__('SVG upload blocked: file contains disallowed content.', 'lrtrln');

            return $file;
        }

        if (file_put_contents($file['tmp_name'], $sanitized) === false) {
            $file['error'] = esc_html__('Unable to sanitize SVG upload.', 'lrtrln');
        }

        return $file;
    }

    private function sanitizeSvg(string $content)
    {
        $previousEntityLoaderState = libxml_disable_entity_loader(true);
        $previousInternalErrors    = libxml_use_internal_errors(true);

        $document = new \DOMDocument();
        $document->preserveWhiteSpace = false;
        $document->formatOutput       = false;

        if (!$document->loadXML($content, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            libxml_use_internal_errors($previousInternalErrors);
            libxml_disable_entity_loader($previousEntityLoaderState);

            return false;
        }

        if (strtolower($document->documentElement->tagName) !== 'svg') {
            libxml_use_internal_errors($previousInternalErrors);
            libxml_disable_entity_loader($previousEntityLoaderState);

            return false;
        }

        // Remove processing instructions and comments.
        foreach (iterator_to_array($document->childNodes) as $node) {
            if ($node->nodeType === XML_PI_NODE || $node->nodeType === XML_COMMENT_NODE) {
                $document->removeChild($node);
            }
        }

        $allowedElements = [
            'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
            'text', 'tspan', 'defs', 'clipPath', 'linearGradient', 'radialGradient', 'stop',
            'pattern', 'mask', 'symbol', 'use', 'title', 'desc', 'metadata', 'image',
        ];

        $allowedAttributes = [
            'id', 'class', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
            'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'd', 'points', 'x', 'y',
            'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'viewBox',
            'xmlns', 'xmlns:xlink', 'xlink:href', 'transform', 'style', 'opacity', 'fill-opacity',
            'stroke-opacity', 'gradientUnits', 'gradientTransform', 'patternUnits', 'patternTransform',
            'offset', 'stop-color', 'stop-opacity', 'preserveAspectRatio', 'font-family', 'font-size',
            'font-weight', 'letter-spacing', 'text-anchor', 'dominant-baseline', 'dx', 'dy', 'data-name',
        ];

        $disallowedValuePatterns = [
            '/javascript:/i',
            '/data:/i',
            '/expression\s*\(/i',
        ];

        $xpath = new \DOMXPath($document);

        foreach ($xpath->query('//*') as $node) {
            if (!in_array($node->nodeName, $allowedElements, true)) {
                $node->parentNode?->removeChild($node);

                continue;
            }

            if ($node->hasAttributes()) {
                foreach (iterator_to_array($node->attributes) as $attribute) {
                    $name  = $attribute->nodeName;
                    $value = $attribute->nodeValue ?? '';

                    if (!in_array($name, $allowedAttributes, true)) {
                        $node->removeAttributeNode($attribute);

                        continue;
                    }

                    foreach ($disallowedValuePatterns as $pattern) {
                        if (preg_match($pattern, $value)) {
                            $node->removeAttributeNode($attribute);

                            continue 2;
                        }
                    }

                    if ($name === 'style' && preg_match('/url\s*\(/i', $value)) {
                        $node->removeAttributeNode($attribute);
                    }
                }
            }
        }

        $sanitized = $document->saveXML($document->documentElement);

        libxml_use_internal_errors($previousInternalErrors);
        libxml_disable_entity_loader($previousEntityLoaderState);

        return $sanitized ?: false;
    }

    /**
     * Removes unnecessary widgets from the WordPress dashboard.
     *
     * This function removes specific dashboard widgets using the global
     * variable $wp_meta_boxes. It targets widgets like the welcome panel,
     * quick press, primary, right now, and activity feed.
     *
     * @since 1.1
     * @return void
     */
    private function removeDashboardWidgets()
    {
        add_action('wp_dashboard_setup', [$this, 'cleanupDashboardWidgets']);
    }

    public function cleanupDashboardWidgets()
    {
        global $wp_meta_boxes;
        remove_action('welcome_panel', 'wp_welcome_panel');
        unset($wp_meta_boxes['dashboard']['side']['core']['dashboard_quick_press']);
        unset($wp_meta_boxes['dashboard']['side']['core']['dashboard_primary']);
        unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_right_now']);
        unset($wp_meta_boxes['dashboard']['normal']['core']['dashboard_activity']);
    }

    /**
     * Disables the theme editor in WordPress.
     *
     * This function defines the 'DISALLOW_FILE_EDIT' constant, which prevents
     * users from accessing the theme editor in the WordPress admin panel.
     *
     * @since 1.1
     * @return void
     */
    private function disableThemeEditor()
    {
        define('DISALLOW_FILE_EDIT', true);
    }

    /**
     * Disable block CSS inline styles.
     *
     * This function dequeues specific stylesheets related to Gutenberg blocks
     * in order to prevent them from being included inline in the HTML output.
     * These stylesheets are dequeued during the 'wp_enqueue_scripts' action hook.
     *
     * @since 1.2
     * @access private
     * @return void
     */
    private function disableBlockCssInline()
    {
        add_action('wp_enqueue_scripts', [$this, 'dequeueBlockCss']);
    }

    public function dequeueBlockCss()
    {
        wp_dequeue_style('global-styles');
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-paragraph');
        wp_dequeue_style('core-block-supports');
        wp_dequeue_style('wp-block-navigation');
        wp_dequeue_style('wp-block-navigation-link');
        wp_dequeue_style('wp-block-template-skip-link');
        wp_dequeue_style('wp-block-group');
        wp_dequeue_style('wp-block-post-title');
        wp_dequeue_style('wp-block-site-title');
        wp_dequeue_style('wp-block-post-featured-image');
    }

    /**
     * Disable block JavaScript inline scripts.
     *
     * This function dequeues a specific JavaScript file related to Gutenberg blocks
     * in order to prevent it from being included inline in the HTML output.
     * This JavaScript file is dequeued during the 'wp_enqueue_scripts' action hook.
     *
     * @since 1.2
     * @access private
     *
     * @return void
     */
    private function disableBlockJsInline()
    {
        add_action('wp_enqueue_scripts', [$this, 'dequeueBlockInlineScript']);
    }

    public function dequeueBlockInlineScript()
    {
        wp_dequeue_script('wp-block-template-skip-link');
    }

    /**
     * Disable the Font Library feature.
     *
     *
     * @since 1.3
     * @access private
     *
     * @return void
     */
    private function disableFontLibrary()
    {
        add_filter('block_editor_settings_all', [$this, 'disableFontLibrarySetting']);

        add_action('init', [$this, 'unregisterFontLibraryPostTypes']);

        add_action('admin_menu', [$this, 'removeFontLibraryMenu']);
    }

    public function disableFontLibrarySetting($settings)
    {
        $settings['fontLibraryEnabled'] = false;

        return $settings;
    }

    public function unregisterFontLibraryPostTypes()
    {
        unregister_post_type('wp_font_family');
        unregister_post_type('wp_font_face');
    }

    public function removeFontLibraryMenu()
    {
        remove_submenu_page('themes.php', 'manage-fonts');
    }

    /**
     * Disable sitemap.
     *
     *
     * @since 1.3
     * @access private
     *
     * @return void
     */
    private function disableSiteMap()
    {
        add_filter('wp_sitemaps_enabled', '__return_false');
        remove_action('init', 'wp_sitemaps_get_server');
    }

    /**
     * Disable auto update.
     *
     *
     * @since 1.3
     * @access private
     *
     * @return void
     */
    private function disableAutoUpdate()
    {
        if (!defined('AUTOMATIC_UPDATER_DISABLED')) {
            define('AUTOMATIC_UPDATER_DISABLED', true);
        }

        if (!defined('WP_AUTO_UPDATE_CORE')) {
            define('WP_AUTO_UPDATE_CORE', false);
        }

        add_filter('pre_option_auto_update_core_dev', '__return_false');
        add_filter('pre_option_auto_update_core_minor', '__return_false');
        add_filter('pre_option_auto_update_core_major', '__return_false');
        add_filter('pre_option_auto_core_update_failed', '__return_false');
        add_filter('pre_option_auto_update_themes', '__return_false');
        add_filter('pre_option_auto_update_plugins', '__return_false');
    }

    /**
     * Disable correct automatically every single “Wordpress”, without a capital P,
     *
     * @since 1.3
     * @access private
     */
    private function disableCapitalPDangit()
    {
        remove_filter('wp_title', 'capital_P_dangit', 11);
        remove_filter('the_title', 'capital_P_dangit', 11);
        remove_filter('the_content', 'capital_P_dangit', 11);
        remove_filter('widget_text_content', 'capital_P_dangit', 11);
        remove_filter('comment_text', 'capital_P_dangit', 31);
    }

    private function disableWpMail()
    {
        add_filter('pre_wp_mail', '__return_false');
    }

    private function disableWpSitemap()
    {
        add_filter('wp_sitemaps_enabled', '__return_false');
    }
}
