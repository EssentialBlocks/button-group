<?php

/**
 * Plugin Name:     Button Group
 * Description:     Create Two Buttons To Be Stacked Together
 * Version:         1.3.4
 * Author:          WPDeveloper
 * Author URI:      https://wpdeveloper.net
 * License:         GPL-3.0-or-later
 * License URI:     https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:     button-group
 * Requires at least: 6.0
 * Requires PHP:   7.4
 * Tested up to:   7.0
 *
 * @package         button-group
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Registers all block assets so that they can be enqueued through the block editor
 * in the corresponding context.
 *
 * @see https://developer.wordpress.org/block-editor/tutorials/block-tutorial/applying-styles-with-stylesheets/
 */

if ( ! defined( 'BUTTONGROUP_BLOCK_VERSION' ) ) {
    define( 'BUTTONGROUP_BLOCK_VERSION', '1.3.4' );
}
if ( ! defined( 'BUTTONGROUP_BLOCK_ADMIN_URL' ) ) {
    define( 'BUTTONGROUP_BLOCK_ADMIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'BUTTONGROUP_BLOCK_ADMIN_PATH' ) ) {
    define( 'BUTTONGROUP_BLOCK_ADMIN_PATH', dirname( __FILE__ ) );
}

require_once __DIR__ . '/includes/font-loader.php';
require_once __DIR__ . '/includes/helpers.php';

/*
 * `lib/style-handler` ships as a git submodule. It is present in every packaged
 * release, but an un-initialised submodule in a fresh clone would otherwise
 * fatal the whole site on load.
 */
if ( file_exists( __DIR__ . '/lib/style-handler/style-handler.php' ) ) {
    require_once __DIR__ . '/lib/style-handler/style-handler.php';
}

function create_block_button_group_block_init() {
    $script_asset_path = BUTTONGROUP_BLOCK_ADMIN_PATH . "/dist/index.asset.php";
    if ( ! file_exists( $script_asset_path ) ) {
        /*
         * The build output is missing. Bail out instead of throwing: an
         * uncaught throw on `init` takes down the entire site, and on PHP 5.x
         * the `Error` class does not exist at all.
         */
        return;
    }
    $index_js     = BUTTONGROUP_BLOCK_ADMIN_URL . 'dist/index.js';
    $script_asset = require $script_asset_path;
    if ( ! is_array( $script_asset ) || ! isset( $script_asset['dependencies'] ) || ! is_array( $script_asset['dependencies'] ) ) {
        return;
    }
    $asset_version    = isset( $script_asset['version'] ) ? $script_asset['version'] : BUTTONGROUP_BLOCK_VERSION;
    $all_dependencies = array_merge( $script_asset['dependencies'], [
        'wp-blocks',
        'wp-i18n',
        'wp-element',
        'wp-block-editor',
        'buttongroup-block-controls-util',
        'essential-blocks-eb-animation'
    ] );

    wp_register_script(
        'create-block-buttongroup-block-editor-script',
        $index_js,
        $all_dependencies,
        $asset_version,
        true
    );

    $load_animation_js = BUTTONGROUP_BLOCK_ADMIN_URL . 'assets/js/eb-animation-load.js';
    wp_register_script(
        'essential-blocks-eb-animation',
        $load_animation_js,
        [],
        BUTTONGROUP_BLOCK_VERSION,
        true
    );

    $animate_css = BUTTONGROUP_BLOCK_ADMIN_URL . 'assets/css/animate.min.css';
    wp_register_style(
        'essential-blocks-animation',
        $animate_css,
        [],
        BUTTONGROUP_BLOCK_VERSION
    );

    /**
     * Font Awesome 5 under this plugin's own handle.
     *
     * It was registered as `fontawesome-frontend-css`, a handle shared with the other
     * Essential Blocks standalone plugins. `WP_Dependencies::add()` keeps the first
     * registration, and `button-group` sorts early in `active_plugins`, so this FA5 build
     * took the handle for the whole site: siblings that ship Font Awesome 6 (Social Share's
     * default `fa-x-twitter`, Pricing Table's FA6 picker icons) lost every FA6-only glyph.
     * This block's saved icons are FA5 classes, so it keeps FA5 -- privately.
     */
    $fontawesome_css = BUTTONGROUP_BLOCK_ADMIN_URL . 'lib/resources/css/font-awesome5.css';
    wp_register_style(
        'button-group-fontawesome',
        $fontawesome_css,
        [],
        BUTTONGROUP_BLOCK_VERSION
    );

    wp_register_style(
        'fontpicker-default-theme',
        BUTTONGROUP_BLOCK_ADMIN_URL . 'lib/resources/css/fonticonpicker.base-theme.react.css',
        [],
        BUTTONGROUP_BLOCK_VERSION,
        'all'
    );

    wp_register_style(
        'fontpicker-material-theme',
        BUTTONGROUP_BLOCK_ADMIN_URL . 'lib/resources/css/fonticonpicker.material-theme.react.css',
        [],
        BUTTONGROUP_BLOCK_VERSION,
        'all'
    );

    $style_css = BUTTONGROUP_BLOCK_ADMIN_URL . 'dist/style.css';
    //Editor Style
    wp_register_style(
        'create-block-buttongroup-block-editor-style',
        $style_css,
        [
            'button-group-fontawesome',
            'fontpicker-default-theme',
            'fontpicker-material-theme',
            'essential-blocks-animation',
            // The editor canvas is an iframe that only gets the block's own styles
            // and their dependencies, so Dashicons must be pulled in from here.
            'dashicons'
        ],
        BUTTONGROUP_BLOCK_VERSION
    );
    //Frontend Style
    wp_register_style(
        'create-block-buttongroup-block-frontend-style',
        $style_css,
        ['button-group-fontawesome', 'essential-blocks-animation'],
        BUTTONGROUP_BLOCK_VERSION
    );

    if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'essential-blocks/button-group' ) ) {
        register_block_type(
            Button_Group_Helper::get_block_register_path( "button-group/button-group", BUTTONGROUP_BLOCK_ADMIN_PATH ),
            [
                'editor_script'   => 'create-block-buttongroup-block-editor-script',
                'editor_style'    => 'create-block-buttongroup-block-editor-style',
                'render_callback' => function ( $attributes, $content ) {
                    if ( ! is_admin() ) {
                        wp_enqueue_style( 'create-block-buttongroup-block-frontend-style' );
                        wp_enqueue_script( 'essential-blocks-eb-animation' );
                        // Dashicons only load on the front end for the admin bar, so
                        // enqueue them when this block actually uses one.
                        if ( button_group_uses_dashicons( $attributes ) ) {
                            wp_enqueue_style( 'dashicons' );
                        }
                        // Google fonts are derived from this block's own typography
                        // attributes, so published posts work without a re-save.
                        Button_Group_Font_Loader::enqueue_for_attributes( $attributes );
                    }
                    return button_group_strip_empty_links( $content );
                }
            ]
        );
    }
}
add_action( 'init', 'create_block_button_group_block_init' );

/**
 * Remove the empty link left in content saved by 1.3.3 and earlier.
 *
 * Those versions saved a button with no link (or "#") as
 * `<a class="eb-button-parent ..." href="" rel="noopener">`, which reloads the
 * page on click. The editor migrates this when the post is next saved; this
 * gives posts that are never re-saved the same markup on the front end.
 *
 * @param string $content Saved block HTML.
 * @return string
 */
function button_group_strip_empty_links( $content ) {
    if ( ! is_string( $content ) || false === strpos( $content, 'href=""' ) ) {
        return $content;
    }
    $result = preg_replace(
        '/(<a\s+class="eb-button-parent[^"]*")\s+href=""(?:\s+target="_blank")?(?:\s+rel="[^"]*")?/',
        '$1',
        $content
    );
    return null === $result ? $content : $result;
}

/**
 * Whether a Button Group block shows any Dashicon (button icons or connector icon).
 *
 * @param array $attributes Block attributes.
 * @return bool
 */
function button_group_uses_dashicons( $attributes ) {
    $icons = [];
    if ( ! empty( $attributes['showButtonOneIcon'] ) ) {
        $icons[] = isset( $attributes['buttonOneIcon'] ) ? $attributes['buttonOneIcon'] : '';
    }
    if ( ! empty( $attributes['showButtonTwoIcon'] ) ) {
        $icons[] = isset( $attributes['buttonTwoIcon'] ) ? $attributes['buttonTwoIcon'] : '';
    }
    $show_connector = ! isset( $attributes['showConnector'] ) || $attributes['showConnector'];
    if ( $show_connector && isset( $attributes['connectorType'] ) && 'icon' === $attributes['connectorType'] ) {
        $icons[] = isset( $attributes['innerButtonIcon'] ) ? $attributes['innerButtonIcon'] : '';
    }
    foreach ( $icons as $icon ) {
        if ( is_string( $icon ) && false !== strpos( $icon, 'dashicons' ) ) {
            return true;
        }
    }
    return false;
}

/**
 * Block icons are filled #6C3BFF, which almost disappears on the highlighted row of
 * the "/" inserter, a selected List View row and the drag chip. Recolour them there,
 * as Essential Blocks does. The handle is shared, so the stylesheet prints once when
 * several of these plugins are active.
 */
function button_group_block_icon_selected_style() {
    wp_enqueue_style(
        'eb-block-icon-selected',
        plugins_url( 'assets/css/block-icon-selected.css', __FILE__ ),
        [],
        BUTTONGROUP_BLOCK_VERSION
    );
}
add_action( 'enqueue_block_editor_assets', 'button_group_block_icon_selected_style' );

/**
 * Let Essential Blocks' animation assets win on the front end when it is active.
 *
 * Both plugins register these handles and the first registration wins. This
 * plugin's loader doesn't set `window.ebAnimationLoaded`, so Essential Blocks'
 * failsafe would reveal every animated block without playing it. Essential Blocks
 * registers its own at priority 20 and handles the same `.eb___animated` classes.
 */
function button_group_use_essential_blocks_animation() {
    if ( defined( 'ESSENTIAL_BLOCKS_VERSION' ) ) {
        wp_deregister_script( 'essential-blocks-eb-animation' );
        wp_deregister_style( 'essential-blocks-animation' );
    }
}
add_action( 'wp_enqueue_scripts', 'button_group_use_essential_blocks_animation', 19 );
