<?php
/**
 * Plugin Name: GCPlugin
 * Description: Game Cure Studio plugin with updates delivered through GitHub Releases.
 * Version: 1.0.31
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Game Cure Studio
 * Update URI: https://github.com/MohammadZain/websiteGCPlugin
 * Text Domain: gcplugin
 *
 * @package GCPlugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GCPLUGIN_VERSION', '1.0.31' );
define( 'GCPLUGIN_FILE', __FILE__ );
define( 'GCPLUGIN_GITHUB_REPOSITORY', 'MohammadZain/websiteGCPlugin' );

final class GCPlugin_GitHub_Updater {
	const CACHE_KEY = 'gcplugin_github_release';
	const CACHE_TTL = 6 * HOUR_IN_SECONDS;

	private $release_checked = false;
	private $release = null;

	public function __construct() {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'add_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_information' ), 10, 3 );
		add_filter( 'plugin_action_links_' . plugin_basename( GCPLUGIN_FILE ), array( $this, 'add_plugin_action_links' ) );
		add_filter( 'custom_menu_order', '__return_true' );
		add_filter( 'menu_order', array( $this, 'move_plugin_menu_before_appearance' ) );
		add_action( 'admin_menu', array( $this, 'add_admin_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'maybe_flush_news_rewrite_rules' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_item' ), 100 );
		add_action( 'wp_dashboard_setup', array( $this, 'add_dashboard_widget' ) );
		add_action( 'admin_post_gcplugin_check_updates', array( $this, 'check_for_updates' ) );
		add_action( 'admin_post_gcplugin_create_page', array( $this, 'create_page' ) );
		add_action( 'admin_post_gcplugin_update_page', array( $this, 'update_page' ) );
		add_action( 'admin_post_gcplugin_update_page_slug', array( $this, 'update_page_slug' ) );
		add_action( 'admin_post_gcplugin_delete_page', array( $this, 'delete_page' ) );
		add_action( 'admin_post_gcplugin_save_news', array( $this, 'save_news' ) );
		add_action( 'admin_post_gcplugin_delete_news', array( $this, 'delete_news' ) );
		add_action( 'admin_notices', array( $this, 'show_update_notice' ) );
		add_action( 'admin_notices', array( $this, 'show_page_notice' ) );
		add_action( 'admin_notices', array( $this, 'show_news_notice' ) );
		add_action( 'init', array( $this, 'register_news_post_type' ), 5 );
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'pre_get_posts', array( $this, 'set_news_archive_page_size' ) );
		add_filter( 'the_content', array( $this, 'insert_news_content_images' ), 20 );
	}

	public function add_admin_page() {
		add_menu_page(
			__( 'GC-Plugin', 'gcplugin' ),
			__( 'GC-Plugin', 'gcplugin' ),
			'manage_options',
			'gcplugin',
			array( $this, 'render_admin_page' ),
			'dashicons-games'
		);
		add_submenu_page(
			'gcplugin',
			__( 'Featured Homepage Game', 'gcplugin' ),
			__( 'Featured Game', 'gcplugin' ),
			'manage_options',
			'gcplugin-featured-game',
			array( $this, 'render_featured_game_page' )
		);
		add_submenu_page(
			'gcplugin',
			__( 'Homepage Hero Text', 'gcplugin' ),
			__( 'Homepage Text', 'gcplugin' ),
			'manage_options',
			'gcplugin-homepage-text',
			array( $this, 'render_homepage_hero_page' )
		);
		add_submenu_page(
			'gcplugin',
			__( 'Top Bar Buttons', 'gcplugin' ),
			__( 'Top Bar Buttons', 'gcplugin' ),
			'manage_options',
			'gcplugin-top-bar-buttons',
			array( $this, 'render_top_bar_buttons_page' )
		);
		add_submenu_page(
			'gcplugin',
			__( 'Games', 'gcplugin' ),
			__( 'Games', 'gcplugin' ),
			'manage_options',
			'gcplugin-games',
			array( $this, 'render_games_page' )
		);
		add_submenu_page(
			'gcplugin',
			__( 'News', 'gcplugin' ),
			__( 'News', 'gcplugin' ),
			'manage_options',
			'gcplugin-news',
			array( $this, 'render_news_page' )
		);
		add_submenu_page(
			'gcplugin',
			__( 'Pages', 'gcplugin' ),
			__( 'Pages', 'gcplugin' ),
			'manage_options',
			'gcplugin-pages',
			array( $this, 'render_pages_page' )
		);

		global $submenu;
		if ( isset( $submenu['gcplugin'] ) ) {
			foreach ( $submenu['gcplugin'] as &$submenu_item ) {
				if ( isset( $submenu_item[2] ) && 'gcplugin' === $submenu_item[2] ) {
					$submenu_item[0] = __( 'Home', 'gcplugin' );
					$submenu_item[3] = __( 'Home', 'gcplugin' );
					break;
				}
			}
			unset( $submenu_item );
		}
	}

	public function move_plugin_menu_before_appearance( $menu_order ) {
		if ( ! is_array( $menu_order ) ) {
			return $menu_order;
		}

		$plugin_position = array_search( 'gcplugin', $menu_order, true );

		if ( false === $plugin_position || false === array_search( 'themes.php', $menu_order, true ) ) {
			return $menu_order;
		}

		array_splice( $menu_order, $plugin_position, 1 );
		$appearance_position = array_search( 'themes.php', $menu_order, true );
		array_splice( $menu_order, $appearance_position, 0, array( 'gcplugin' ) );

		return $menu_order;
	}

	public function register_settings() {
		register_setting(
			'gcplugin_settings',
			'gcplugin_featured_game',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_featured_game' ),
				'default'           => array(
					'title'       => '',
					'description' => '',
					'image_id'    => 0,
					'play_url'    => '',
				),
			)
		);
		register_setting(
			'gcplugin_hero_settings',
			'gcplugin_homepage_hero',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_homepage_hero' ),
				'default'           => $this->get_homepage_hero_defaults(),
			)
		);
		register_setting(
			'gcplugin_top_bar_settings',
			'gcplugin_top_bar_buttons',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_top_bar_buttons' ),
				'default'           => $this->get_default_top_bar_buttons(),
			)
		);
		register_setting(
			'gcplugin_games_settings',
			'gcplugin_games',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_games' ),
				'default'           => array(),
			)
		);
	}

	private function get_default_top_bar_buttons() {
		return array(
			array(
				'label'      => __( 'Our Games', 'gcplugin' ),
				'url'        => home_url( '/#games' ),
				'text_color' => '#c8ced6',
			),
			array(
				'label'      => __( 'The Studio', 'gcplugin' ),
				'url'        => home_url( '/#studio' ),
				'text_color' => '#c8ced6',
			),
			array(
				'label'      => __( 'Get in the Game', 'gcplugin' ),
				'url'        => home_url( '/#contact' ),
				'text_color' => '#c8ced6',
			),
			array(
				'label'      => __( 'Play our games', 'gcplugin' ),
				'url'        => 'https://play.google.com/store/apps/dev?id=8291642527152064706&hl=en',
				'text_color' => '#00e5a0',
			),
		);
	}

	public function sanitize_top_bar_buttons( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}

		$buttons = array();

		foreach ( $input as $button ) {
			if ( ! is_array( $button ) ) {
				continue;
			}

			$label = isset( $button['label'] ) ? sanitize_text_field( $button['label'] ) : '';
			$url   = isset( $button['url'] ) ? esc_url_raw( $button['url'], array( 'http', 'https' ) ) : '';

			if ( '' === $label || '' === $url ) {
				continue;
			}

			$color = isset( $button['text_color'] ) ? sanitize_hex_color( $button['text_color'] ) : '';

			$buttons[] = array(
				'label'      => $label,
				'url'        => $url,
				'text_color' => $color ? $color : '#c8ced6',
			);
		}

		return $buttons;
	}

	public function sanitize_games( $input ) {
		if ( ! is_array( $input ) ) {
			return array();
		}

		$games = array();

		foreach ( $input as $game ) {
			if ( ! is_array( $game ) ) {
				continue;
			}

			$image_id = isset( $game['image_id'] ) ? absint( $game['image_id'] ) : 0;
			if ( $image_id && ! wp_attachment_is_image( $image_id ) ) {
				$image_id = 0;
			}
			$display_order = isset( $game['display_order'] ) && is_scalar( $game['display_order'] )
				? absint( $game['display_order'] )
				: count( $games ) + 1;

			$games[] = array(
				'image_id'      => $image_id,
				'title'         => isset( $game['title'] ) ? sanitize_text_field( $game['title'] ) : '',
				'description'   => isset( $game['description'] ) ? sanitize_textarea_field( $game['description'] ) : '',
				'play_url'      => isset( $game['play_url'] ) ? esc_url_raw( $game['play_url'], array( 'https' ) ) : '',
				'platforms'     => $this->normalize_game_platforms( isset( $game['platforms'] ) ? $game['platforms'] : array() ),
				'privacy_url'   => isset( $game['privacy_url'] ) ? esc_url_raw( $game['privacy_url'] ) : '',
				'display_order' => max( 1, $display_order ),
			);
		}

		return $games;
	}

	private function normalize_game_platforms( $platforms ) {
		if ( ! is_array( $platforms ) ) {
			$platforms = is_string( $platforms ) ? preg_split( '/[,|]/', $platforms ) : array();
		}

		$normalized = array();
		foreach ( $platforms as $platform ) {
			if ( ! is_scalar( $platform ) ) {
				continue;
			}

			$platform = strtolower( sanitize_text_field( (string) $platform ) );
			if ( false !== strpos( $platform, 'android' ) ) {
				$normalized[] = 'android';
			}
			if ( false !== strpos( $platform, 'ios' ) || false !== strpos( $platform, 'iphone' ) || false !== strpos( $platform, 'apple' ) ) {
				$normalized[] = 'ios';
			}
			if ( false !== strpos( $platform, 'steam' ) ) {
				$normalized[] = 'steam';
			}
		}

		return array_values( array_unique( $normalized ) );
	}

	private function get_homepage_hero_defaults() {
		return array(
			'eyebrow'             => __( 'Independent mobile game studio', 'gcplugin' ),
			'heading'             => __( 'Built for the thrill of the next', 'gcplugin' ),
			'heading_highlight'   => __( 'level.', 'gcplugin' ),
			'description'         => __( 'We create action-packed mobile worlds made for quick escapes, big moments, and one-more-round kind of fun.', 'gcplugin' ),
			'primary_button_text' => __( 'Explore our games', 'gcplugin' ),
			'primary_button_url'  => '#games',
			'note'                => __( 'Made for mobile. Ready when you are.', 'gcplugin' ),
			'games_section_eyebrow'        => __( 'Pick your next mission', 'gcplugin' ),
			'games_section_heading_line_1' => __( 'Games made to', 'gcplugin' ),
			'games_section_heading_line_2' => __( 'jump right into.', 'gcplugin' ),
			'games_section_description'    => __( 'From high-speed pursuits to covert operations, choose your kind of action and take it with you.', 'gcplugin' ),
			'worldwide_active_players' => 10,
			'total_installs'      => 60000,
			'games_on_google_play' => 2,
			'phantom_combat_reviews' => 183,
		);
	}

	public function sanitize_homepage_hero( $input ) {
		if ( ! is_array( $input ) ) {
			return $this->get_homepage_hero_defaults();
		}

		$defaults = $this->get_homepage_hero_defaults();
		$hero     = array();

		foreach (
			array(
				'eyebrow',
				'heading',
				'heading_highlight',
				'primary_button_text',
				'note',
				'games_section_eyebrow',
				'games_section_heading_line_1',
				'games_section_heading_line_2',
			) as $field
		) {
			$hero[ $field ] = isset( $input[ $field ] ) ? sanitize_text_field( $input[ $field ] ) : '';
		}

		$hero['description'] = isset( $input['description'] ) ? sanitize_textarea_field( $input['description'] ) : '';
		$hero['games_section_description'] = isset( $input['games_section_description'] )
			? sanitize_textarea_field( $input['games_section_description'] )
			: $defaults['games_section_description'];
		$hero['primary_button_url'] = isset( $input['primary_button_url'] )
			? esc_url_raw( $input['primary_button_url'] )
			: $defaults['primary_button_url'];
		$worldwide_active_players = isset( $input['worldwide_active_players'] ) && is_scalar( $input['worldwide_active_players'] )
			? absint( $input['worldwide_active_players'] )
			: $defaults['worldwide_active_players'];
		$hero['worldwide_active_players'] = max( 10, $worldwide_active_players );
		foreach ( array( 'total_installs', 'games_on_google_play', 'phantom_combat_reviews' ) as $counter_field ) {
			$hero[ $counter_field ] = isset( $input[ $counter_field ] ) && is_scalar( $input[ $counter_field ] )
				? absint( $input[ $counter_field ] )
				: $defaults[ $counter_field ];
		}

		return $hero;
	}

	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'toplevel_page_gcplugin' === $hook_suffix ) {
			wp_enqueue_style(
				'gcplugin-admin',
				plugin_dir_url( GCPLUGIN_FILE ) . 'assets/css/admin.css',
				array(),
				GCPLUGIN_VERSION
			);
			return;
		}

		if ( 'gcplugin_page_gcplugin-featured-game' === $hook_suffix ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'gcplugin-admin',
				plugin_dir_url( GCPLUGIN_FILE ) . 'assets/js/admin.js',
				array(),
				GCPLUGIN_VERSION,
				true
			);
			wp_localize_script(
				'gcplugin-admin',
				'gcpluginMedia',
				array(
					'title'  => __( 'Choose featured game photo', 'gcplugin' ),
					'button' => __( 'Use this photo', 'gcplugin' ),
				)
			);
			return;
		}

		$current_page = isset( $_GET['page'] ) && is_string( $_GET['page'] )
			? sanitize_key( wp_unslash( $_GET['page'] ) )
			: '';

		if ( 'gcplugin-games' === $current_page ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'gcplugin-games',
				plugin_dir_url( GCPLUGIN_FILE ) . 'assets/js/games.js',
				array(),
				GCPLUGIN_VERSION,
				true
			);
			wp_localize_script(
				'gcplugin-games',
				'gcpluginGamesMedia',
				array(
					'title'  => __( 'Choose game image', 'gcplugin' ),
					'button' => __( 'Use this image', 'gcplugin' ),
				)
			);
			return;
		}

		if ( 'gcplugin-news' === $current_page ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'gcplugin-news',
				plugin_dir_url( GCPLUGIN_FILE ) . 'assets/js/news.js',
				array(),
				GCPLUGIN_VERSION,
				true
			);
			wp_localize_script(
				'gcplugin-news',
				'gcpluginNewsMedia',
				array(
					'title'               => __( 'Choose news cover image', 'gcplugin' ),
					'button'              => __( 'Use this image', 'gcplugin' ),
					'remove'              => __( 'Remove image', 'gcplugin' ),
					'contentTitle'        => __( 'Choose article images', 'gcplugin' ),
					'contentButton'       => __( 'Add images', 'gcplugin' ),
					'removeContentImage'  => __( 'Remove', 'gcplugin' ),
				)
			);
			return;
		}

		if ( 'gcplugin-pages' === $current_page ) {
			wp_enqueue_media();
			wp_enqueue_script(
				'gcplugin-pages',
				plugin_dir_url( GCPLUGIN_FILE ) . 'assets/js/pages.js',
				array(),
				GCPLUGIN_VERSION,
				true
			);
			wp_localize_script(
				'gcplugin-pages',
				'gcpluginPageMedia',
				array(
					'title'  => __( 'Choose page photos', 'gcplugin' ),
					'button' => __( 'Add selected photos', 'gcplugin' ),
					'remove' => __( 'Remove', 'gcplugin' ),
				)
			);
			return;
		}

		if ( 'gcplugin-top-bar-buttons' !== $current_page ) {
			return;
		}

		wp_enqueue_script(
			'gcplugin-top-bar-buttons',
			plugin_dir_url( GCPLUGIN_FILE ) . 'assets/js/top-bar-buttons.js',
			array(),
			GCPLUGIN_VERSION,
			true
		);
	}

	public function sanitize_featured_game( $input ) {
		if ( ! is_array( $input ) ) {
			return array(
				'title'       => '',
				'description' => '',
				'image_id'    => 0,
				'play_url'    => '',
			);
		}

		$image_id = isset( $input['image_id'] ) ? absint( $input['image_id'] ) : 0;

		if ( $image_id && ! wp_attachment_is_image( $image_id ) ) {
			$image_id = 0;
		}

		return array(
			'title'       => isset( $input['title'] ) ? sanitize_text_field( $input['title'] ) : '',
			'description' => isset( $input['description'] ) ? sanitize_textarea_field( $input['description'] ) : '',
			'image_id'    => $image_id,
			'play_url'    => isset( $input['play_url'] ) ? esc_url_raw( $input['play_url'], array( 'https' ) ) : '',
		);
	}

	public function register_shortcodes() {
		add_shortcode( 'gcplugin_featured_game', array( $this, 'render_featured_game' ) );
	}

	public function register_news_post_type() {
		register_post_type(
			'gcplugin_news',
			array(
				'labels'              => array(
					'name'          => __( 'Studio News', 'gcplugin' ),
					'singular_name' => __( 'News Item', 'gcplugin' ),
				),
				'public'              => true,
				'publicly_queryable'  => true,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'has_archive'         => 'news',
				'rewrite'             => array(
					'slug'       => 'news',
					'with_front' => false,
				),
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
			)
		);
	}

	public function maybe_flush_news_rewrite_rules() {
		if ( '1' === get_option( 'gcplugin_news_rewrite_rules_version' ) ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( 'gcplugin_news_rewrite_rules_version', '1' );
	}

	public function set_news_archive_page_size( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'gcplugin_news' ) ) {
			return;
		}

		$query->set( 'posts_per_page', 10 );
	}

	public function render_featured_game() {
		$game = get_option( 'gcplugin_featured_game', array() );

		if ( ! is_array( $game ) || empty( $game['title'] ) || empty( $game['image_id'] ) ) {
			return '';
		}

		$image_url = wp_get_attachment_image_url( absint( $game['image_id'] ), 'large' );

		if ( ! $image_url ) {
			return '';
		}

		$description = isset( $game['description'] ) ? $game['description'] : '';
		$play_url    = isset( $game['play_url'] ) ? $game['play_url'] : '';
		$output      = '<img src="' . esc_url( $image_url ) . '" alt="' . esc_attr( $game['title'] ) . '" width="512" height="512" fetchpriority="high">';
		$output     .= '<div class="hero-sticker">';
		$output     .= '<span class="sticker-icon" aria-hidden="true">⌁</span>';
		$output     .= '<div><span>' . esc_html__( 'Featured game', 'gcplugin' ) . '</span>';
		$output     .= '<strong>' . esc_html( $game['title'] ) . '</strong>';

		if ( '' !== $description ) {
			$output .= '<p class="gcplugin-featured-description">' . esc_html( $description ) . '</p>';
		}

		if ( '' !== $play_url ) {
			$output .= '<a class="gcplugin-featured-link" href="' . esc_url( $play_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Play on Google Play', 'gcplugin' ) . '<span aria-hidden="true"> ↗</span></a>';
		}

		$output .= '</div></div>';

		return $output;
	}

	public function add_admin_bar_item( $admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$admin_bar->add_node(
			array(
				'id'    => 'gcplugin',
				'title' => esc_html__( 'GC-Plugin', 'gcplugin' ),
				'href'  => admin_url( 'admin.php?page=gcplugin' ),
			)
		);
	}

	public function add_dashboard_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'gcplugin_dashboard_widget',
			__( 'GC-Plugin', 'gcplugin' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	public function render_dashboard_widget() {
		?>
		<p><?php esc_html_e( 'Manage GCPlugin and view its GitHub release source.', 'gcplugin' ); ?></p>
		<p>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=gcplugin' ) ); ?>">
				<?php esc_html_e( 'Open GC-Plugin', 'gcplugin' ); ?>
			</a>
			<a class="button button-primary" href="<?php echo esc_url( $this->get_check_updates_url() ); ?>">
				<?php esc_html_e( 'Check for updates', 'gcplugin' ); ?>
			</a>
		</p>
		<?php
	}

	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gcplugin' ) );
		}

		$release = $this->get_latest_release();

		if ( is_wp_error( $release ) ) {
			$latest_version = __( 'Unavailable', 'gcplugin' );
			$status_class   = 'gcplugin-status-error';
			$status_message = $release->get_error_message();
		} elseif ( version_compare( $release['version'], GCPLUGIN_VERSION, '>' ) ) {
			$latest_version = $release['version'];
			$status_class   = 'gcplugin-status-update';
			$status_message = sprintf(
				/* translators: %s: latest available plugin version. */
				__( 'A new version is available: %s', 'gcplugin' ),
				$release['version']
			);
		} else {
			$latest_version = $release['version'];
			$status_class   = 'gcplugin-status-current';
			$status_message = __( 'GCPlugin is up to date.', 'gcplugin' );
		}
		?>
		<div class="wrap">
			<div class="gcplugin-home-cover">
				<span class="gcplugin-home-kicker"><?php esc_html_e( 'GAME CURE STUDIO', 'gcplugin' ); ?></span>
				<h1><?php esc_html_e( 'GC-Plugin Home', 'gcplugin' ); ?></h1>
				<p><?php esc_html_e( 'Manage your homepage content and keep your plugin up to date.', 'gcplugin' ); ?></p>
			</div>

			<div class="gcplugin-home-grid">
				<section class="gcplugin-home-card gcplugin-update-card">
					<h2><?php esc_html_e( 'Plugin updates', 'gcplugin' ); ?></h2>
					<p class="gcplugin-update-status <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_message ); ?></p>
					<dl>
						<div><dt><?php esc_html_e( 'Installed version', 'gcplugin' ); ?></dt><dd><?php echo esc_html( GCPLUGIN_VERSION ); ?></dd></div>
						<div><dt><?php esc_html_e( 'Latest release', 'gcplugin' ); ?></dt><dd><?php echo esc_html( $latest_version ); ?></dd></div>
					</dl>
					<p>
						<a class="button button-primary" href="<?php echo esc_url( $this->get_check_updates_url() ); ?>">
							<?php esc_html_e( 'Check for updates', 'gcplugin' ); ?>
						</a>
						<a class="button" href="<?php echo esc_url( 'https://github.com/' . GCPLUGIN_GITHUB_REPOSITORY . '/releases/latest' ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'View latest release', 'gcplugin' ); ?>
						</a>
					</p>
				</section>

				<section class="gcplugin-home-card">
					<h2><?php esc_html_e( 'Homepage settings', 'gcplugin' ); ?></h2>
					<p><?php esc_html_e( 'Choose which homepage content to edit.', 'gcplugin' ); ?></p>
					<p>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=gcplugin-featured-game' ) ); ?>">
					<?php esc_html_e( 'Edit featured game', 'gcplugin' ); ?>
				</a>
					</p>
					<p>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=gcplugin-homepage-text' ) ); ?>">
					<?php esc_html_e( 'Edit homepage text', 'gcplugin' ); ?>
				</a>
					</p>
					<p>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=gcplugin-top-bar-buttons' ) ); ?>">
					<?php esc_html_e( 'Edit top bar buttons', 'gcplugin' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=gcplugin-games' ) ); ?>">
					<?php esc_html_e( 'Manage games', 'gcplugin' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=gcplugin-pages' ) ); ?>">
					<?php esc_html_e( 'Manage pages', 'gcplugin' ); ?>
				</a>
					</p>
				</section>
			</div>
		</div>
		<?php
	}

	public function render_featured_game_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gcplugin' ) );
		}

		$game     = get_option( 'gcplugin_featured_game', array() );
		$game     = is_array( $game ) ? $game : array();
		$image_id = isset( $game['image_id'] ) ? absint( $game['image_id'] ) : 0;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Featured Homepage Game', 'gcplugin' ); ?></h1>
			<p><?php esc_html_e( 'Set the game shown in the homepage hero. Add a title and image; description and Google Play link are optional.', 'gcplugin' ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'gcplugin_settings' ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="gcplugin-featured-title"><?php esc_html_e( 'Game title', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-featured-title" name="gcplugin_featured_game[title]" type="text" value="<?php echo esc_attr( isset( $game['title'] ) ? $game['title'] : '' ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-featured-description"><?php esc_html_e( 'Description', 'gcplugin' ); ?></label></th>
							<td><textarea class="large-text" id="gcplugin-featured-description" name="gcplugin_featured_game[description]" rows="4"><?php echo esc_textarea( isset( $game['description'] ) ? $game['description'] : '' ); ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Game photo', 'gcplugin' ); ?></th>
							<td>
								<?php
								if ( $image_id ) {
									echo wp_get_attachment_image( $image_id, 'medium', false, array( 'id' => 'gcplugin-featured-image-preview', 'style' => 'display:block;max-width:240px;height:auto;margin-bottom:12px;' ) );
								} else {
									echo '<img id="gcplugin-featured-image-preview" alt="" style="display:none;max-width:240px;height:auto;margin-bottom:12px;">';
								}
								?>
								<input id="gcplugin-featured-image-id" name="gcplugin_featured_game[image_id]" type="hidden" value="<?php echo esc_attr( $image_id ); ?>">
								<button class="button" id="gcplugin-select-image" type="button"><?php esc_html_e( 'Choose photo', 'gcplugin' ); ?></button>
								<button class="button" id="gcplugin-remove-image" type="button" <?php disabled( ! $image_id ); ?>><?php esc_html_e( 'Remove photo', 'gcplugin' ); ?></button>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-featured-play-url"><?php esc_html_e( 'Google Play link', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-featured-play-url" name="gcplugin_featured_game[play_url]" type="url" value="<?php echo esc_attr( isset( $game['play_url'] ) ? $game['play_url'] : '' ); ?>" placeholder="https://play.google.com/store/apps/details?id=..."></td>
						</tr>
					</tbody>
				</table>
				<?php submit_button( __( 'Save featured game', 'gcplugin' ) ); ?>
			</form>
		</div>
		<?php
	}

	public function render_homepage_hero_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gcplugin' ) );
		}

		$hero = get_option( 'gcplugin_homepage_hero', array() );
		$hero = wp_parse_args( is_array( $hero ) ? $hero : array(), $this->get_homepage_hero_defaults() );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Homepage Hero Text', 'gcplugin' ); ?></h1>
			<p><?php esc_html_e( 'Edit the wording and links in the homepage hero section shown in your theme.', 'gcplugin' ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'gcplugin_hero_settings' ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="gcplugin-hero-eyebrow"><?php esc_html_e( 'Small heading', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-hero-eyebrow" name="gcplugin_homepage_hero[eyebrow]" type="text" value="<?php echo esc_attr( $hero['eyebrow'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-heading"><?php esc_html_e( 'Main heading', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-hero-heading" name="gcplugin_homepage_hero[heading]" type="text" value="<?php echo esc_attr( $hero['heading'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-heading-highlight"><?php esc_html_e( 'Highlighted heading text', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-hero-heading-highlight" name="gcplugin_homepage_hero[heading_highlight]" type="text" value="<?php echo esc_attr( $hero['heading_highlight'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-description"><?php esc_html_e( 'Description', 'gcplugin' ); ?></label></th>
							<td><textarea class="large-text" id="gcplugin-hero-description" name="gcplugin_homepage_hero[description]" rows="4"><?php echo esc_textarea( $hero['description'] ); ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-primary-button-text"><?php esc_html_e( 'Main button text', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-hero-primary-button-text" name="gcplugin_homepage_hero[primary_button_text]" type="text" value="<?php echo esc_attr( $hero['primary_button_text'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-primary-button-url"><?php esc_html_e( 'Main button link', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-hero-primary-button-url" name="gcplugin_homepage_hero[primary_button_url]" type="text" value="<?php echo esc_attr( $hero['primary_button_url'] ); ?>" placeholder="#games"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-note"><?php esc_html_e( 'Note under the buttons', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-hero-note" name="gcplugin_homepage_hero[note]" type="text" value="<?php echo esc_attr( $hero['note'] ); ?>"></td>
						</tr>
						<tr>
							<th colspan="2"><h2><?php esc_html_e( 'Games section text', 'gcplugin' ); ?></h2></th>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-games-section-eyebrow"><?php esc_html_e( 'Small heading', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-games-section-eyebrow" name="gcplugin_homepage_hero[games_section_eyebrow]" type="text" value="<?php echo esc_attr( $hero['games_section_eyebrow'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-games-section-heading-line-1"><?php esc_html_e( 'Main heading, first line', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-games-section-heading-line-1" name="gcplugin_homepage_hero[games_section_heading_line_1]" type="text" value="<?php echo esc_attr( $hero['games_section_heading_line_1'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-games-section-heading-line-2"><?php esc_html_e( 'Main heading, second line', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-games-section-heading-line-2" name="gcplugin_homepage_hero[games_section_heading_line_2]" type="text" value="<?php echo esc_attr( $hero['games_section_heading_line_2'] ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-games-section-description"><?php esc_html_e( 'Description', 'gcplugin' ); ?></label></th>
							<td><textarea class="large-text" id="gcplugin-games-section-description" name="gcplugin_homepage_hero[games_section_description]" rows="3"><?php echo esc_textarea( $hero['games_section_description'] ); ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-worldwide-active-players"><?php esc_html_e( 'Active players worldwide', 'gcplugin' ); ?></label></th>
							<td>
								<input id="gcplugin-hero-worldwide-active-players" name="gcplugin_homepage_hero[worldwide_active_players]" type="number" min="10" step="1" value="<?php echo esc_attr( max( 10, absint( $hero['worldwide_active_players'] ) ) ); ?>">
								<p class="description"><?php esc_html_e( 'Set the number shown on the homepage. This is a manually maintained display value, not live player tracking. The counter animates from 10 to this number.', 'gcplugin' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-total-installs"><?php esc_html_e( 'Total installs', 'gcplugin' ); ?></label></th>
							<td>
								<input id="gcplugin-hero-total-installs" name="gcplugin_homepage_hero[total_installs]" type="number" min="0" step="1" value="<?php echo esc_attr( absint( $hero['total_installs'] ) ); ?>">
								<p class="description"><?php esc_html_e( 'Enter a total number. The homepage adds + because Google Play reports per-game install tiers, not an exact studio-wide total. Current listed tiers are 10K+ for CHASE and 50K+ for Phantom Combat.', 'gcplugin' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-games-on-google-play"><?php esc_html_e( 'Total Games', 'gcplugin' ); ?></label></th>
							<td><input id="gcplugin-hero-games-on-google-play" name="gcplugin_homepage_hero[games_on_google_play]" type="number" min="0" step="1" value="<?php echo esc_attr( absint( $hero['games_on_google_play'] ) ); ?>"></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-hero-reviews"><?php esc_html_e( 'Reviews', 'gcplugin' ); ?></label></th>
							<td>
								<input id="gcplugin-hero-reviews" name="gcplugin_homepage_hero[phantom_combat_reviews]" type="number" min="0" step="1" value="<?php echo esc_attr( absint( $hero['phantom_combat_reviews'] ) ); ?>">
								<p class="description"><?php esc_html_e( 'Enter the review count you want to display and update it manually from your Google Play listings.', 'gcplugin' ); ?></p>
							</td>
						</tr>
					</tbody>
				</table>
				<?php submit_button( __( 'Save homepage text', 'gcplugin' ) ); ?>
			</form>
		</div>
		<?php
	}

	public function render_top_bar_buttons_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gcplugin' ) );
		}

		$saved_buttons = get_option( 'gcplugin_top_bar_buttons', false );
		$buttons       = is_array( $saved_buttons ) ? $saved_buttons : $this->get_default_top_bar_buttons();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Top Bar Buttons', 'gcplugin' ); ?></h1>
			<p><?php esc_html_e( 'Add, remove, and style the text links in your site header. Enter a page URL or a homepage section such as #games. The existing theme menu stays in place until you save these settings.', 'gcplugin' ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'gcplugin_top_bar_settings' ); ?>
				<input name="gcplugin_top_bar_buttons[_gcplugin_empty]" type="hidden" value="">
				<div id="gcplugin-top-bar-button-list" data-next-index="<?php echo esc_attr( count( $buttons ) ); ?>">
					<?php foreach ( $buttons as $index => $button ) : ?>
						<?php
						if ( ! is_array( $button ) ) {
							continue;
						}
						$button = wp_parse_args(
							$button,
							array(
								'label'      => '',
								'url'        => '',
								'text_color' => '#c8ced6',
							)
						);
						$color  = sanitize_hex_color( $button['text_color'] );
						$color  = $color ? $color : '#c8ced6';
						?>
						<div class="gcplugin-top-bar-button-row" style="padding:16px 0;border-bottom:1px solid #dcdcde;">
							<table class="form-table" role="presentation" style="margin:0;">
								<tbody>
									<tr>
										<th scope="row"><label for="gcplugin-top-bar-label-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Button text', 'gcplugin' ); ?></label></th>
										<td><input class="regular-text" id="gcplugin-top-bar-label-<?php echo esc_attr( $index ); ?>" name="gcplugin_top_bar_buttons[<?php echo esc_attr( $index ); ?>][label]" type="text" value="<?php echo esc_attr( $button['label'] ); ?>"></td>
									</tr>
									<tr>
										<th scope="row"><label for="gcplugin-top-bar-url-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Destination URL or section', 'gcplugin' ); ?></label></th>
										<td><input class="regular-text" id="gcplugin-top-bar-url-<?php echo esc_attr( $index ); ?>" name="gcplugin_top_bar_buttons[<?php echo esc_attr( $index ); ?>][url]" type="text" value="<?php echo esc_attr( $button['url'] ); ?>" placeholder="https://example.com or #games"></td>
									</tr>
									<tr>
										<th scope="row"><label for="gcplugin-top-bar-color-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Text color', 'gcplugin' ); ?></label></th>
										<td><input id="gcplugin-top-bar-color-<?php echo esc_attr( $index ); ?>" name="gcplugin_top_bar_buttons[<?php echo esc_attr( $index ); ?>][text_color]" type="color" value="<?php echo esc_attr( $color ); ?>"></td>
									</tr>
								</tbody>
							</table>
							<button class="button-link-delete gcplugin-remove-top-bar-button" type="button"><?php esc_html_e( 'Remove button', 'gcplugin' ); ?></button>
						</div>
					<?php endforeach; ?>
				</div>
				<template id="gcplugin-top-bar-button-template">
					<div class="gcplugin-top-bar-button-row" style="padding:16px 0;border-bottom:1px solid #dcdcde;">
						<table class="form-table" role="presentation" style="margin:0;">
							<tbody>
								<tr>
									<th scope="row"><label for="gcplugin-top-bar-label-__INDEX__"><?php esc_html_e( 'Button text', 'gcplugin' ); ?></label></th>
									<td><input class="regular-text" id="gcplugin-top-bar-label-__INDEX__" name="gcplugin_top_bar_buttons[__INDEX__][label]" type="text" value=""></td>
								</tr>
								<tr>
									<th scope="row"><label for="gcplugin-top-bar-url-__INDEX__"><?php esc_html_e( 'Destination URL or section', 'gcplugin' ); ?></label></th>
									<td><input class="regular-text" id="gcplugin-top-bar-url-__INDEX__" name="gcplugin_top_bar_buttons[__INDEX__][url]" type="text" value="" placeholder="https://example.com or #games"></td>
								</tr>
								<tr>
									<th scope="row"><label for="gcplugin-top-bar-color-__INDEX__"><?php esc_html_e( 'Text color', 'gcplugin' ); ?></label></th>
									<td><input id="gcplugin-top-bar-color-__INDEX__" name="gcplugin_top_bar_buttons[__INDEX__][text_color]" type="color" value="#c8ced6"></td>
								</tr>
							</tbody>
						</table>
						<button class="button-link-delete gcplugin-remove-top-bar-button" type="button"><?php esc_html_e( 'Remove button', 'gcplugin' ); ?></button>
					</div>
				</template>
				<p><button class="button" id="gcplugin-add-top-bar-button" type="button"><?php esc_html_e( 'Add button', 'gcplugin' ); ?></button></p>
				<?php submit_button( __( 'Save top bar buttons', 'gcplugin' ) ); ?>
			</form>
		</div>
		<?php
	}

	public function render_games_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gcplugin' ) );
		}

		$saved_games = get_option( 'gcplugin_games', array() );
		$games       = is_array( $saved_games ) ? $saved_games : array();
		$platform_options = array(
			'android' => __( 'Android', 'gcplugin' ),
			'ios'     => __( 'iOS', 'gcplugin' ),
			'steam'   => __( 'Steam', 'gcplugin' ),
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Games', 'gcplugin' ); ?></h1>
			<p><?php esc_html_e( 'Create and manage the game cards shown in the homepage Games section. Images are displayed as square 1:1 crops. Select available platforms to show their icons on each card; privacy policy links are optional.', 'gcplugin' ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'gcplugin_games_settings' ); ?>
				<input name="gcplugin_games[_gcplugin_empty]" type="hidden" value="">
				<div id="gcplugin-games-list" data-next-index="<?php echo esc_attr( count( $games ) ); ?>">
					<?php foreach ( $games as $index => $game ) : ?>
						<?php
						if ( ! is_array( $game ) ) {
							continue;
						}
						$game = wp_parse_args(
							$game,
							array(
								'image_id'    => 0,
								'title'       => '',
								'description' => '',
								'play_url'    => '',
								'platforms'   => '',
								'privacy_url' => '',
								'display_order' => $index + 1,
							)
						);
						$image_id = absint( $game['image_id'] );
						$game['platforms'] = $this->normalize_game_platforms( $game['platforms'] );
						?>
						<div class="gcplugin-game-row" style="padding:20px 0;border-bottom:1px solid #dcdcde;">
							<h2><?php echo esc_html( sprintf( __( 'Game %d', 'gcplugin' ), $index + 1 ) ); ?></h2>
							<table class="form-table" role="presentation">
								<tbody>
									<tr>
										<th scope="row"><?php esc_html_e( 'Game image', 'gcplugin' ); ?></th>
										<td>
											<?php
											if ( $image_id && wp_attachment_is_image( $image_id ) ) {
												echo wp_get_attachment_image( $image_id, 'medium', false, array( 'class' => 'gcplugin-game-image-preview', 'style' => 'display:block;width:180px;height:180px;object-fit:cover;margin-bottom:12px;' ) );
											} else {
												echo '<img class="gcplugin-game-image-preview" alt="" style="display:none;width:180px;height:180px;object-fit:cover;margin-bottom:12px;">';
											}
											?>
											<input class="gcplugin-game-image-id" name="gcplugin_games[<?php echo esc_attr( $index ); ?>][image_id]" type="hidden" value="<?php echo esc_attr( $image_id ); ?>">
											<button class="button gcplugin-game-select-image" type="button"><?php esc_html_e( 'Choose image', 'gcplugin' ); ?></button>
											<button class="button gcplugin-game-remove-image" type="button" <?php disabled( ! $image_id ); ?>><?php esc_html_e( 'Remove image', 'gcplugin' ); ?></button>
										</td>
									</tr>
									<tr>
										<th scope="row"><label for="gcplugin-game-title-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Title', 'gcplugin' ); ?></label></th>
										<td><input class="regular-text" id="gcplugin-game-title-<?php echo esc_attr( $index ); ?>" name="gcplugin_games[<?php echo esc_attr( $index ); ?>][title]" type="text" value="<?php echo esc_attr( $game['title'] ); ?>"></td>
									</tr>
									<tr>
										<th scope="row"><label for="gcplugin-game-order-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Display position', 'gcplugin' ); ?></label></th>
										<td>
											<input id="gcplugin-game-order-<?php echo esc_attr( $index ); ?>" name="gcplugin_games[<?php echo esc_attr( $index ); ?>][display_order]" type="number" min="1" step="1" value="<?php echo esc_attr( max( 1, absint( $game['display_order'] ) ) ); ?>">
											<p class="description"><?php esc_html_e( 'Lower numbers appear first. Use a unique number for each game; duplicate positions keep their existing order.', 'gcplugin' ); ?></p>
										</td>
									</tr>
									<tr>
										<th scope="row"><label for="gcplugin-game-description-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Small description', 'gcplugin' ); ?></label></th>
										<td><textarea class="large-text" id="gcplugin-game-description-<?php echo esc_attr( $index ); ?>" name="gcplugin_games[<?php echo esc_attr( $index ); ?>][description]" rows="2"><?php echo esc_textarea( $game['description'] ); ?></textarea></td>
									</tr>
									<tr>
										<th scope="row"><label for="gcplugin-game-play-url-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Play Store URL', 'gcplugin' ); ?></label></th>
										<td><input class="regular-text" id="gcplugin-game-play-url-<?php echo esc_attr( $index ); ?>" name="gcplugin_games[<?php echo esc_attr( $index ); ?>][play_url]" type="url" value="<?php echo esc_attr( $game['play_url'] ); ?>" placeholder="https://play.google.com/store/apps/details?id=..."></td>
									</tr>
									<tr>
										<th scope="row"><?php esc_html_e( 'Available platforms', 'gcplugin' ); ?></th>
										<td>
											<fieldset>
												<legend class="screen-reader-text"><?php esc_html_e( 'Available platforms', 'gcplugin' ); ?></legend>
												<?php foreach ( $platform_options as $platform_value => $platform_label ) : ?>
													<label style="margin-right:12px;"><input name="gcplugin_games[<?php echo esc_attr( $index ); ?>][platforms][]" type="checkbox" value="<?php echo esc_attr( $platform_value ); ?>" <?php checked( in_array( $platform_value, $game['platforms'], true ) ); ?>> <?php echo esc_html( $platform_label ); ?></label>
												<?php endforeach; ?>
											</fieldset>
										</td>
									</tr>
									<tr>
										<th scope="row"><label for="gcplugin-game-privacy-url-<?php echo esc_attr( $index ); ?>"><?php esc_html_e( 'Privacy policy URL (optional)', 'gcplugin' ); ?></label></th>
										<td><input class="regular-text" id="gcplugin-game-privacy-url-<?php echo esc_attr( $index ); ?>" name="gcplugin_games[<?php echo esc_attr( $index ); ?>][privacy_url]" type="url" value="<?php echo esc_attr( $game['privacy_url'] ); ?>" placeholder="https://example.com/privacy-policy"></td>
									</tr>
								</tbody>
							</table>
							<button class="button-link-delete gcplugin-remove-game" type="button"><?php esc_html_e( 'Remove game', 'gcplugin' ); ?></button>
						</div>
					<?php endforeach; ?>
				</div>
				<template id="gcplugin-game-template">
					<div class="gcplugin-game-row" style="padding:20px 0;border-bottom:1px solid #dcdcde;">
						<h2><?php esc_html_e( 'New game', 'gcplugin' ); ?></h2>
						<table class="form-table" role="presentation">
							<tbody>
								<tr>
									<th scope="row"><?php esc_html_e( 'Game image', 'gcplugin' ); ?></th>
									<td>
										<img class="gcplugin-game-image-preview" alt="" style="display:none;width:180px;height:180px;object-fit:cover;margin-bottom:12px;">
										<input class="gcplugin-game-image-id" name="gcplugin_games[__INDEX__][image_id]" type="hidden" value="">
										<button class="button gcplugin-game-select-image" type="button"><?php esc_html_e( 'Choose image', 'gcplugin' ); ?></button>
										<button class="button gcplugin-game-remove-image" type="button" disabled><?php esc_html_e( 'Remove image', 'gcplugin' ); ?></button>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="gcplugin-game-title-__INDEX__"><?php esc_html_e( 'Title', 'gcplugin' ); ?></label></th>
									<td><input class="regular-text" id="gcplugin-game-title-__INDEX__" name="gcplugin_games[__INDEX__][title]" type="text" value=""></td>
								</tr>
								<tr>
									<th scope="row"><label for="gcplugin-game-order-__INDEX__"><?php esc_html_e( 'Display position', 'gcplugin' ); ?></label></th>
									<td><input id="gcplugin-game-order-__INDEX__" name="gcplugin_games[__INDEX__][display_order]" type="number" min="1" step="1" value="__POSITION__"></td>
								</tr>
								<tr>
									<th scope="row"><label for="gcplugin-game-description-__INDEX__"><?php esc_html_e( 'Small description', 'gcplugin' ); ?></label></th>
									<td><textarea class="large-text" id="gcplugin-game-description-__INDEX__" name="gcplugin_games[__INDEX__][description]" rows="2"></textarea></td>
								</tr>
								<tr>
									<th scope="row"><label for="gcplugin-game-play-url-__INDEX__"><?php esc_html_e( 'Play Store URL', 'gcplugin' ); ?></label></th>
									<td><input class="regular-text" id="gcplugin-game-play-url-__INDEX__" name="gcplugin_games[__INDEX__][play_url]" type="url" value="" placeholder="https://play.google.com/store/apps/details?id=..."></td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Available platforms', 'gcplugin' ); ?></th>
									<td>
										<fieldset>
											<legend class="screen-reader-text"><?php esc_html_e( 'Available platforms', 'gcplugin' ); ?></legend>
											<?php foreach ( $platform_options as $platform_value => $platform_label ) : ?>
												<label style="margin-right:12px;"><input name="gcplugin_games[__INDEX__][platforms][]" type="checkbox" value="<?php echo esc_attr( $platform_value ); ?>"> <?php echo esc_html( $platform_label ); ?></label>
											<?php endforeach; ?>
										</fieldset>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="gcplugin-game-privacy-url-__INDEX__"><?php esc_html_e( 'Privacy policy URL (optional)', 'gcplugin' ); ?></label></th>
									<td><input class="regular-text" id="gcplugin-game-privacy-url-__INDEX__" name="gcplugin_games[__INDEX__][privacy_url]" type="url" value="" placeholder="https://example.com/privacy-policy"></td>
								</tr>
							</tbody>
						</table>
						<button class="button-link-delete gcplugin-remove-game" type="button"><?php esc_html_e( 'Remove game', 'gcplugin' ); ?></button>
					</div>
				</template>
				<p><button class="button" id="gcplugin-add-game" type="button"><?php esc_html_e( 'Add game', 'gcplugin' ); ?></button></p>
				<?php submit_button( __( 'Save games', 'gcplugin' ) ); ?>
			</form>
		</div>
		<?php
	}

	public function render_news_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage news.', 'gcplugin' ) );
		}

		$editing_news = null;
		if ( isset( $_GET['edit_news'] ) ) {
			$news_id     = is_scalar( $_GET['edit_news'] ) ? absint( wp_unslash( $_GET['edit_news'] ) ) : 0;
			$editing_news = get_post( $news_id );
			if ( ! $this->is_news_post( $editing_news ) ) {
				wp_die( esc_html__( 'This news item could not be found.', 'gcplugin' ) );
			}
		}
		$editing_image_id = $editing_news ? absint( get_post_thumbnail_id( $editing_news->ID ) ) : 0;
		$editing_content_image_ids = $editing_news ? get_post_meta( $editing_news->ID, '_gcplugin_news_content_images', true ) : array();
		if ( ! is_array( $editing_content_image_ids ) ) {
			$editing_content_image_ids = array();
		}

		$news_items = get_posts(
			array(
				'post_type'      => 'gcplugin_news',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$news_archive_url = get_post_type_archive_link( 'gcplugin_news' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'News', 'gcplugin' ); ?></h1>
			<p><?php esc_html_e( 'Publish and manage Game Cure Studio news. The public News page lists 10 published items per page with numbered pagination.', 'gcplugin' ); ?></p>
			<p><a class="button" href="<?php echo esc_url( $news_archive_url ? $news_archive_url : home_url( '/news/' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View News page', 'gcplugin' ); ?></a></p>

			<h2><?php echo $editing_news ? esc_html__( 'Edit news', 'gcplugin' ) : esc_html__( 'Add news', 'gcplugin' ); ?></h2>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input name="action" type="hidden" value="gcplugin_save_news">
				<input name="news_id" type="hidden" value="<?php echo esc_attr( $editing_news ? $editing_news->ID : 0 ); ?>">
				<?php wp_nonce_field( 'gcplugin_save_news_' . ( $editing_news ? $editing_news->ID : 0 ) ); ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="gcplugin-news-title"><?php esc_html_e( 'Title', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-news-title" name="news_title" type="text" value="<?php echo esc_attr( $editing_news ? get_the_title( $editing_news ) : '' ); ?>" required></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-news-slug"><?php esc_html_e( 'URL slug', 'gcplugin' ); ?></label></th>
							<td>
								<input class="regular-text" id="gcplugin-news-slug" name="news_slug" type="text" value="<?php echo esc_attr( $editing_news ? $editing_news->post_name : '' ); ?>" placeholder="studio-update" autocapitalize="none" spellcheck="false">
								<p class="description"><?php esc_html_e( 'Leave blank to generate the slug from the title.', 'gcplugin' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-news-description"><?php esc_html_e( 'Short description', 'gcplugin' ); ?></label></th>
							<td><textarea class="large-text" id="gcplugin-news-description" name="news_description" rows="3"><?php echo esc_textarea( $editing_news ? $editing_news->post_excerpt : '' ); ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Cover image (optional)', 'gcplugin' ); ?></th>
							<td>
								<?php
								if ( $editing_image_id && wp_attachment_is_image( $editing_image_id ) ) {
									$news_image = wp_get_attachment_image(
										$editing_image_id,
										'medium',
										false,
										array(
											'id'    => 'gcplugin-news-image-preview',
											'style' => 'display:block;width:240px;height:135px;object-fit:cover;margin-bottom:12px;',
										)
									);
									echo $news_image ? $news_image : '<img id="gcplugin-news-image-preview" alt="" style="display:none;width:240px;height:135px;object-fit:cover;margin-bottom:12px;">';
								} else {
									echo '<img id="gcplugin-news-image-preview" alt="" style="display:none;width:240px;height:135px;object-fit:cover;margin-bottom:12px;">';
								}
								?>
								<input id="gcplugin-news-image-id" name="news_image_id" type="hidden" value="<?php echo esc_attr( $editing_image_id ); ?>">
								<button class="button" id="gcplugin-news-select-image" type="button"><?php esc_html_e( 'Choose cover image', 'gcplugin' ); ?></button>
								<button class="button" id="gcplugin-news-remove-image" type="button" <?php disabled( ! $editing_image_id ); ?>><?php esc_html_e( 'Remove image', 'gcplugin' ); ?></button>
								<p class="description"><?php esc_html_e( 'The cover image appears on the News list and at the top of the article.', 'gcplugin' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Images within article (optional)', 'gcplugin' ); ?></th>
							<td>
								<div id="gcplugin-news-content-image-list" style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
									<?php foreach ( $editing_content_image_ids as $content_image_id ) : ?>
										<?php if ( ! wp_attachment_is_image( absint( $content_image_id ) ) ) : ?>
											<?php continue; ?>
										<?php endif; ?>
										<div class="gcplugin-news-content-image" data-photo-id="<?php echo esc_attr( absint( $content_image_id ) ); ?>" style="position:relative;">
											<?php echo wp_get_attachment_image( absint( $content_image_id ), 'thumbnail', false, array( 'style' => 'display:block;width:100px;height:100px;object-fit:cover;border:1px solid #dcdcde;' ) ); ?>
											<input name="news_content_images[]" type="hidden" value="<?php echo esc_attr( absint( $content_image_id ) ); ?>">
											<button class="button gcplugin-news-remove-content-image" type="button" aria-label="<?php esc_attr_e( 'Remove article image', 'gcplugin' ); ?>" style="position:absolute;right:4px;top:4px;"><?php esc_html_e( 'Remove', 'gcplugin' ); ?></button>
										</div>
									<?php endforeach; ?>
								</div>
								<button class="button" id="gcplugin-news-add-content-images" type="button"><?php esc_html_e( 'Add article images', 'gcplugin' ); ?></button>
								<p class="description"><?php esc_html_e( 'Selected images are automatically spaced between article paragraphs and resized to fit the article.', 'gcplugin' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-news-content"><?php esc_html_e( 'News content (HTML allowed)', 'gcplugin' ); ?></label></th>
							<td>
								<textarea class="large-text code" id="gcplugin-news-content" name="news_content" rows="12"><?php echo esc_textarea( $editing_news ? $editing_news->post_content : '' ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Add plain text or HTML such as headings, links, lists, and images. Unsafe HTML is removed when saved.', 'gcplugin' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-news-status"><?php esc_html_e( 'Status', 'gcplugin' ); ?></label></th>
							<td>
								<select id="gcplugin-news-status" name="news_status">
									<option value="draft" <?php selected( ! $editing_news || 'publish' !== $editing_news->post_status ); ?>><?php esc_html_e( 'Draft', 'gcplugin' ); ?></option>
									<option value="publish" <?php selected( $editing_news && 'publish' === $editing_news->post_status ); ?>><?php esc_html_e( 'Publish', 'gcplugin' ); ?></option>
								</select>
							</td>
						</tr>
					</tbody>
				</table>
				<?php submit_button( __( 'Save news', 'gcplugin' ) ); ?>
				<?php if ( $editing_news ) : ?>
					<a class="button" href="<?php echo esc_url( $this->get_news_admin_url() ); ?>"><?php esc_html_e( 'Cancel', 'gcplugin' ); ?></a>
				<?php endif; ?>
			</form>

			<?php if ( $news_items ) : ?>
				<hr>
				<h2><?php esc_html_e( 'Published and draft news', 'gcplugin' ); ?></h2>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Title', 'gcplugin' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'gcplugin' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Date', 'gcplugin' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Actions', 'gcplugin' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $news_items as $news_item ) : ?>
							<tr>
								<td><?php echo esc_html( get_the_title( $news_item ) ); ?></td>
								<td><?php echo esc_html( get_post_status_object( $news_item->post_status )->label ); ?></td>
								<td><?php echo esc_html( get_the_date( '', $news_item ) ); ?></td>
								<td>
									<a href="<?php echo esc_url( $this->get_news_admin_url( $news_item->ID ) ); ?>"><?php esc_html_e( 'Edit', 'gcplugin' ); ?></a>
									<?php if ( 'publish' === $news_item->post_status ) : ?>
										| <a href="<?php echo esc_url( get_permalink( $news_item->ID ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View', 'gcplugin' ); ?></a>
									<?php endif; ?>
									<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" style="display:inline-block;margin-left:8px;" onsubmit="return confirm('<?php echo esc_js( __( 'Move this news item to the Trash?', 'gcplugin' ) ); ?>');">
										<input name="action" type="hidden" value="gcplugin_delete_news">
										<input name="news_id" type="hidden" value="<?php echo esc_attr( $news_item->ID ); ?>">
										<?php wp_nonce_field( 'gcplugin_delete_news_' . $news_item->ID ); ?>
										<button class="button-link-delete" type="submit"><?php esc_html_e( 'Move to Trash', 'gcplugin' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	public function save_news() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to publish news.', 'gcplugin' ) );
		}

		$news_id = isset( $_POST['news_id'] ) && is_scalar( $_POST['news_id'] )
			? absint( wp_unslash( $_POST['news_id'] ) )
			: 0;
		check_admin_referer( 'gcplugin_save_news_' . $news_id );

		if ( $news_id && ! $this->is_news_post( get_post( $news_id ) ) ) {
			$this->set_news_notice( __( 'The selected news item could not be found.', 'gcplugin' ), 'error' );
			wp_safe_redirect( $this->get_news_admin_url() );
			exit;
		}

		$title = isset( $_POST['news_title'] ) && is_string( $_POST['news_title'] )
			? sanitize_text_field( wp_unslash( $_POST['news_title'] ) )
			: '';
		$slug = isset( $_POST['news_slug'] ) && is_string( $_POST['news_slug'] )
			? sanitize_title( wp_unslash( $_POST['news_slug'] ) )
			: '';
		if ( '' === $slug ) {
			$slug = sanitize_title( $title );
		}

		if ( '' === $title || '' === $slug ) {
			$this->set_news_notice( __( 'Enter a title and a valid URL slug for the news item.', 'gcplugin' ), 'error' );
			wp_safe_redirect( $this->get_news_admin_url( $news_id ) );
			exit;
		}

		$description = isset( $_POST['news_description'] ) && is_string( $_POST['news_description'] )
			? sanitize_textarea_field( wp_unslash( $_POST['news_description'] ) )
			: '';
		$content = isset( $_POST['news_content'] ) && is_string( $_POST['news_content'] )
			? wp_kses_post( wp_unslash( $_POST['news_content'] ) )
			: '';
		$status = isset( $_POST['news_status'] ) && is_string( $_POST['news_status'] ) && 'publish' === sanitize_key( wp_unslash( $_POST['news_status'] ) )
			? 'publish'
			: 'draft';
		$image_id = isset( $_POST['news_image_id'] ) && is_scalar( $_POST['news_image_id'] )
			? absint( wp_unslash( $_POST['news_image_id'] ) )
			: 0;
		if ( $image_id && ! wp_attachment_is_image( $image_id ) ) {
			$this->set_news_notice( __( 'Choose a valid cover image.', 'gcplugin' ), 'error' );
			wp_safe_redirect( $this->get_news_admin_url( $news_id ) );
			exit;
		}
		$content_image_ids = array();
		if ( isset( $_POST['news_content_images'] ) ) {
			$submitted_content_images = wp_unslash( $_POST['news_content_images'] );
			if ( ! is_array( $submitted_content_images ) ) {
				$this->set_news_notice( __( 'Choose valid article images.', 'gcplugin' ), 'error' );
				wp_safe_redirect( $this->get_news_admin_url( $news_id ) );
				exit;
			}
			foreach ( $submitted_content_images as $submitted_content_image_id ) {
				if ( ! is_scalar( $submitted_content_image_id ) ) {
					$this->set_news_notice( __( 'Choose valid article images.', 'gcplugin' ), 'error' );
					wp_safe_redirect( $this->get_news_admin_url( $news_id ) );
					exit;
				}
				$submitted_content_image_id = absint( $submitted_content_image_id );
				if ( ! $submitted_content_image_id || ! wp_attachment_is_image( $submitted_content_image_id ) ) {
					$this->set_news_notice( __( 'Choose valid article images.', 'gcplugin' ), 'error' );
					wp_safe_redirect( $this->get_news_admin_url( $news_id ) );
					exit;
				}
				if ( ! in_array( $submitted_content_image_id, $content_image_ids, true ) ) {
					$content_image_ids[] = $submitted_content_image_id;
				}
			}
		}

		$post_data = array(
			'post_type'    => 'gcplugin_news',
			'post_status'  => $status,
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_excerpt' => $description,
			'post_content' => $content,
		);
		$result = $news_id
			? wp_update_post( array_merge( $post_data, array( 'ID' => $news_id ) ), true )
			: wp_insert_post( $post_data, true );

		if ( is_wp_error( $result ) ) {
			$this->set_news_notice( $result->get_error_message(), 'error' );
			wp_safe_redirect( $this->get_news_admin_url( $news_id ) );
			exit;
		}
		if ( ! $result ) {
			$this->set_news_notice( __( 'The news item could not be saved.', 'gcplugin' ), 'error' );
			wp_safe_redirect( $this->get_news_admin_url( $news_id ) );
			exit;
		}
		if ( $content_image_ids ) {
			update_post_meta( $result, '_gcplugin_news_content_images', $content_image_ids );
		} else {
			delete_post_meta( $result, '_gcplugin_news_content_images' );
		}
		$saved_content_image_ids = get_post_meta( $result, '_gcplugin_news_content_images', true );
		$saved_content_image_ids = is_array( $saved_content_image_ids )
			? array_values( array_map( 'absint', $saved_content_image_ids ) )
			: array();
		if ( $content_image_ids !== $saved_content_image_ids ) {
			$this->set_news_notice( __( 'News was saved, but its article images could not be updated.', 'gcplugin' ), 'error' );
			wp_safe_redirect( $this->get_news_admin_url( $result ) );
			exit;
		}
		if ( $image_id !== absint( get_post_thumbnail_id( $result ) ) ) {
			$thumbnail_updated = $image_id
				? set_post_thumbnail( $result, $image_id )
				: delete_post_thumbnail( $result );
			if ( ! $thumbnail_updated ) {
				$this->set_news_notice( __( 'News was saved, but its cover image could not be updated.', 'gcplugin' ), 'error' );
				wp_safe_redirect( $this->get_news_admin_url( $result ) );
				exit;
			}
		}

		$this->set_news_notice( $news_id ? __( 'News updated.', 'gcplugin' ) : __( 'News published.', 'gcplugin' ), 'success' );
		wp_safe_redirect( $this->get_news_admin_url() );
		exit;
	}

	public function insert_news_content_images( $content ) {
		if ( is_admin() || ! is_singular( 'gcplugin_news' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$news_id = get_the_ID();
		$image_ids = get_post_meta( $news_id, '_gcplugin_news_content_images', true );
		if ( ! is_array( $image_ids ) || ! $image_ids ) {
			return $content;
		}

		$featured_image_id = absint( get_post_thumbnail_id( $news_id ) );
		$images = array();
		foreach ( $image_ids as $image_id ) {
			$image_id = absint( $image_id );
			if ( ! $image_id || $image_id === $featured_image_id || ! wp_attachment_is_image( $image_id ) ) {
				continue;
			}
			$image = wp_get_attachment_image(
				$image_id,
				'large',
				false,
				array(
					'class'    => 'gcplugin-news-inline-image__img',
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			);
			if ( $image ) {
				$images[] = '<figure class="gcplugin-news-inline-image">' . $image . '</figure>';
			}
		}

		if ( ! $images ) {
			return $content;
		}

		$paragraph_count = preg_match_all( '~</p\s*>~i', $content );
		if ( ! $paragraph_count ) {
			return $content . implode( '', $images );
		}

		$insertions = array();
		$image_count = count( $images );
		foreach ( $images as $index => $image ) {
			$paragraph_index = (int) ceil( ( $index + 1 ) * $paragraph_count / ( $image_count + 1 ) );
			if ( ! isset( $insertions[ $paragraph_index ] ) ) {
				$insertions[ $paragraph_index ] = '';
			}
			$insertions[ $paragraph_index ] .= $image;
		}

		$current_paragraph = 0;
		return preg_replace_callback(
			'~</p\s*>~i',
			function ( $matches ) use ( &$current_paragraph, $insertions ) {
				++$current_paragraph;
				return $matches[0] . ( isset( $insertions[ $current_paragraph ] ) ? $insertions[ $current_paragraph ] : '' );
			},
			$content
		);
	}

	public function delete_news() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to delete news.', 'gcplugin' ) );
		}

		$news_id = isset( $_POST['news_id'] ) && is_scalar( $_POST['news_id'] )
			? absint( wp_unslash( $_POST['news_id'] ) )
			: 0;
		check_admin_referer( 'gcplugin_delete_news_' . $news_id );

		if ( ! $this->is_news_post( get_post( $news_id ) ) ) {
			$this->set_news_notice( __( 'The selected news item could not be found.', 'gcplugin' ), 'error' );
		} elseif ( false === wp_trash_post( $news_id ) ) {
			$this->set_news_notice( __( 'The news item could not be moved to the Trash.', 'gcplugin' ), 'error' );
		} else {
			$this->set_news_notice( __( 'News item moved to the Trash.', 'gcplugin' ), 'success' );
		}

		wp_safe_redirect( $this->get_news_admin_url() );
		exit;
	}

	public function render_pages_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'gcplugin' ) );
		}

		$managed_pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 20,
				'meta_key'       => '_gcplugin_managed_page',
				'meta_value'     => '1',
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$editing_page = null;
		if ( isset( $_GET['edit_page'] ) ) {
			$edit_page_id = is_scalar( $_GET['edit_page'] ) ? absint( wp_unslash( $_GET['edit_page'] ) ) : 0;
			$editing_page = get_post( $edit_page_id );
			if ( ! $this->is_managed_page( $editing_page ) ) {
				wp_die( esc_html__( 'This page is not managed by GC-Plugin.', 'gcplugin' ) );
			}
		}
		$page_editor_data = $editing_page
			? $this->get_page_editor_data( $editing_page )
			: array(
				'description' => '',
				'photo_ids'   => array(),
			);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Pages', 'gcplugin' ); ?></h1>
			<p><?php esc_html_e( 'Create a page that uses your website theme’s normal header, footer, and page design. Add a title, description, and optional photos.', 'gcplugin' ); ?></p>
			<h2><?php echo $editing_page ? esc_html__( 'Edit page', 'gcplugin' ) : esc_html__( 'Create a page', 'gcplugin' ); ?></h2>
			<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input name="action" type="hidden" value="<?php echo esc_attr( $editing_page ? 'gcplugin_update_page' : 'gcplugin_create_page' ); ?>">
				<?php if ( $editing_page ) : ?>
					<input name="page_id" type="hidden" value="<?php echo esc_attr( $editing_page->ID ); ?>">
					<?php wp_nonce_field( 'gcplugin_update_page_' . $editing_page->ID ); ?>
				<?php else : ?>
					<?php wp_nonce_field( 'gcplugin_create_page' ); ?>
				<?php endif; ?>
				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row"><label for="gcplugin-page-title"><?php esc_html_e( 'Page title', 'gcplugin' ); ?></label></th>
							<td><input class="regular-text" id="gcplugin-page-title" name="page_title" type="text" value="<?php echo esc_attr( $editing_page ? get_the_title( $editing_page ) : '' ); ?>" required></td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-page-slug"><?php esc_html_e( 'URL slug', 'gcplugin' ); ?></label></th>
							<td>
								<input class="regular-text" id="gcplugin-page-slug" name="page_slug" type="text" value="<?php echo esc_attr( $editing_page ? $editing_page->post_name : '' ); ?>" placeholder="ourstory" autocapitalize="none" spellcheck="false">
								<p class="description"><?php esc_html_e( 'The final part of the page URL. Leave blank to generate it from the page title.', 'gcplugin' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-page-description"><?php esc_html_e( 'Description (HTML allowed)', 'gcplugin' ); ?></label></th>
							<td>
								<textarea class="large-text code" id="gcplugin-page-description" name="page_description" rows="8"><?php echo esc_textarea( $page_editor_data['description'] ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Basic HTML such as headings, links, lists, and bold text is supported. Unsafe HTML is removed when the page is saved.', 'gcplugin' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php esc_html_e( 'Photos (optional)', 'gcplugin' ); ?></th>
							<td>
								<div id="gcplugin-page-photo-list">
									<?php foreach ( $page_editor_data['photo_ids'] as $photo_id ) : ?>
										<?php
										$photo_image = wp_get_attachment_image(
											$photo_id,
											'thumbnail',
											false,
											array(
												'style' => 'display:block;width:100px;height:100px;object-fit:cover;border:1px solid #dcdcde;',
											)
										);
										if ( ! $photo_image ) {
											continue;
										}
										?>
										<div class="gcplugin-page-photo" data-photo-id="<?php echo esc_attr( $photo_id ); ?>" style="display:inline-flex;position:relative;margin:0 12px 12px 0;vertical-align:top;">
											<?php echo $photo_image; ?>
											<input name="gcplugin_page_photos[]" type="hidden" value="<?php echo esc_attr( $photo_id ); ?>">
											<button class="button-link-delete gcplugin-page-remove-photo" type="button" aria-label="<?php esc_attr_e( 'Remove', 'gcplugin' ); ?>" style="position:absolute;right:4px;top:4px;padding:2px 6px;background:#fff;"><?php esc_html_e( 'Remove', 'gcplugin' ); ?></button>
										</div>
									<?php endforeach; ?>
								</div>
								<button class="button" id="gcplugin-page-select-photos" type="button"><?php esc_html_e( 'Choose photos', 'gcplugin' ); ?></button>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="gcplugin-page-status"><?php esc_html_e( 'Page status', 'gcplugin' ); ?></label></th>
							<td>
								<select id="gcplugin-page-status" name="page_status">
									<option value="draft" <?php selected( ! $editing_page || 'publish' !== $editing_page->post_status ); ?>><?php esc_html_e( 'Draft — publish later', 'gcplugin' ); ?></option>
									<option value="publish" <?php selected( $editing_page && 'publish' === $editing_page->post_status ); ?>><?php esc_html_e( 'Publish now', 'gcplugin' ); ?></option>
								</select>
							</td>
						</tr>
					</tbody>
				</table>
				<?php submit_button( $editing_page ? __( 'Save page', 'gcplugin' ) : __( 'Create page', 'gcplugin' ) ); ?>
				<?php if ( $editing_page ) : ?>
					<a class="button" href="<?php echo esc_url( $this->get_pages_admin_url() ); ?>"><?php esc_html_e( 'Cancel', 'gcplugin' ); ?></a>
				<?php endif; ?>
			</form>

			<?php if ( $managed_pages ) : ?>
				<hr>
				<h2><?php esc_html_e( 'Pages created with GC-Plugin', 'gcplugin' ); ?></h2>
				<table class="widefat striped">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Title', 'gcplugin' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Page URL and slug', 'gcplugin' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'gcplugin' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Actions', 'gcplugin' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $managed_pages as $managed_page ) : ?>
							<tr>
								<td><?php echo esc_html( get_the_title( $managed_page ) ); ?></td>
								<td>
									<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
										<input name="action" type="hidden" value="gcplugin_update_page_slug">
										<input name="page_id" type="hidden" value="<?php echo esc_attr( $managed_page->ID ); ?>">
										<?php wp_nonce_field( 'gcplugin_update_page_slug_' . $managed_page->ID ); ?>
										<label class="screen-reader-text" for="gcplugin-page-slug-<?php echo esc_attr( $managed_page->ID ); ?>"><?php esc_html_e( 'URL slug', 'gcplugin' ); ?></label>
										<input class="regular-text" id="gcplugin-page-slug-<?php echo esc_attr( $managed_page->ID ); ?>" name="page_slug" type="text" value="<?php echo esc_attr( $managed_page->post_name ); ?>" required>
										<p class="description"><?php echo esc_html( get_permalink( $managed_page->ID ) ); ?></p>
										<button class="button" type="submit"><?php esc_html_e( 'Save URL', 'gcplugin' ); ?></button>
									</form>
								</td>
								<td><?php echo esc_html( get_post_status_object( $managed_page->post_status )->label ); ?></td>
								<td><a href="<?php echo esc_url( $this->get_pages_admin_url( $managed_page->ID ) ); ?>"><?php esc_html_e( 'Edit in GC-Plugin', 'gcplugin' ); ?></a>
									| <a href="<?php echo esc_url( get_edit_post_link( $managed_page->ID ) ); ?>"><?php esc_html_e( 'WordPress editor', 'gcplugin' ); ?></a>
									<?php if ( 'publish' === $managed_page->post_status ) : ?>
										| <a href="<?php echo esc_url( get_permalink( $managed_page->ID ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View', 'gcplugin' ); ?></a>
									<?php endif; ?>
									<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" style="display:inline-block;margin-left:8px;" onsubmit="return confirm('<?php echo esc_js( __( 'Move this page to the Trash?', 'gcplugin' ) ); ?>');">
										<input name="action" type="hidden" value="gcplugin_delete_page">
										<input name="page_id" type="hidden" value="<?php echo esc_attr( $managed_page->ID ); ?>">
										<?php wp_nonce_field( 'gcplugin_delete_page_' . $managed_page->ID ); ?>
										<button class="button-link-delete" type="submit"><?php esc_html_e( 'Move to Trash', 'gcplugin' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	public function create_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to create pages.', 'gcplugin' ) );
		}

		check_admin_referer( 'gcplugin_create_page' );

		$title = isset( $_POST['page_title'] ) && is_string( $_POST['page_title'] )
			? sanitize_text_field( wp_unslash( $_POST['page_title'] ) )
			: '';

		if ( '' === $title ) {
			$this->set_page_notice( __( 'Enter a title for the new page.', 'gcplugin' ), 'error' );
			wp_safe_redirect( admin_url( 'admin.php?page=gcplugin-pages' ) );
			exit;
		}

		$slug = isset( $_POST['page_slug'] ) && is_string( $_POST['page_slug'] )
			? sanitize_title( wp_unslash( $_POST['page_slug'] ) )
			: '';
		if ( '' === $slug ) {
			$slug = sanitize_title( $title );
		}

		$description = $this->get_page_description_from_request();
		$status      = isset( $_POST['page_status'] ) && is_string( $_POST['page_status'] ) && 'publish' === sanitize_key( wp_unslash( $_POST['page_status'] ) )
			? 'publish'
			: 'draft';
		$photo_ids   = $this->get_page_photo_ids_from_request();
		$content     = $this->build_page_content( $description, $photo_ids );

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => $status,
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $content,
				'meta_input'   => array(
					'_gcplugin_managed_page' => '1',
				),
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			$this->set_page_notice( $page_id->get_error_message(), 'error' );
		} else {
			$message = 'publish' === $status
				? __( 'Page created and published.', 'gcplugin' )
				: __( 'Page saved as a draft.', 'gcplugin' );
			$this->set_page_notice( $message, 'success', $page_id );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=gcplugin-pages' ) );
		exit;
	}

	public function update_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to edit pages.', 'gcplugin' ) );
		}

		$page_id = isset( $_POST['page_id'] ) && is_scalar( $_POST['page_id'] )
			? absint( wp_unslash( $_POST['page_id'] ) )
			: 0;
		check_admin_referer( 'gcplugin_update_page_' . $page_id );

		$page = get_post( $page_id );
		if ( ! $this->is_managed_page( $page ) ) {
			$this->set_page_notice( __( 'The selected page could not be found.', 'gcplugin' ), 'error' );
			wp_safe_redirect( $this->get_pages_admin_url() );
			exit;
		}

		$title = isset( $_POST['page_title'] ) && is_string( $_POST['page_title'] )
			? sanitize_text_field( wp_unslash( $_POST['page_title'] ) )
			: '';
		$slug  = isset( $_POST['page_slug'] ) && is_string( $_POST['page_slug'] )
			? sanitize_title( wp_unslash( $_POST['page_slug'] ) )
			: '';
		if ( '' === $slug ) {
			$slug = sanitize_title( $title );
		}

		if ( '' === $title || '' === $slug ) {
			$this->set_page_notice( __( 'Enter a page title and a valid URL slug.', 'gcplugin' ), 'error', $page_id );
			wp_safe_redirect( $this->get_pages_admin_url( $page_id ) );
			exit;
		}

		$description = $this->get_page_description_from_request();
		$photo_ids   = $this->get_page_photo_ids_from_request();
		$status      = isset( $_POST['page_status'] ) && is_string( $_POST['page_status'] ) && 'publish' === sanitize_key( wp_unslash( $_POST['page_status'] ) )
			? 'publish'
			: 'draft';
		$updated_id  = wp_update_post(
			array(
				'ID'           => $page_id,
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_content' => $this->build_page_content( $description, $photo_ids ),
				'post_status'  => $status,
			),
			true
		);

		if ( is_wp_error( $updated_id ) ) {
			$this->set_page_notice( $updated_id->get_error_message(), 'error', $page_id );
		} elseif ( ! $updated_id ) {
			$this->set_page_notice( __( 'The page could not be updated.', 'gcplugin' ), 'error', $page_id );
		} else {
			$this->set_page_notice( __( 'Page updated.', 'gcplugin' ), 'success', $page_id );
		}

		wp_safe_redirect( $this->get_pages_admin_url( $page_id ) );
		exit;
	}

	public function update_page_slug() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to update page URLs.', 'gcplugin' ) );
		}

		$page_id = isset( $_POST['page_id'] ) ? absint( wp_unslash( $_POST['page_id'] ) ) : 0;
		check_admin_referer( 'gcplugin_update_page_slug_' . $page_id );

		$page = get_post( $page_id );
		if ( ! $this->is_managed_page( $page ) ) {
			$this->set_page_notice( __( 'The selected page could not be found.', 'gcplugin' ), 'error' );
			wp_safe_redirect( admin_url( 'admin.php?page=gcplugin-pages' ) );
			exit;
		}

		$slug = isset( $_POST['page_slug'] ) && is_string( $_POST['page_slug'] )
			? sanitize_title( wp_unslash( $_POST['page_slug'] ) )
			: '';
		if ( '' === $slug ) {
			$this->set_page_notice( __( 'Enter a valid URL slug.', 'gcplugin' ), 'error', $page_id );
			wp_safe_redirect( admin_url( 'admin.php?page=gcplugin-pages' ) );
			exit;
		}

		if ( $slug === $page->post_name ) {
			$this->set_page_notice( __( 'The page URL is unchanged.', 'gcplugin' ), 'success', $page_id );
		} else {
			$updated_page_id = wp_update_post(
				array(
					'ID'        => $page_id,
					'post_name' => $slug,
				),
				true
			);

			if ( is_wp_error( $updated_page_id ) ) {
				$this->set_page_notice( $updated_page_id->get_error_message(), 'error', $page_id );
			} elseif ( ! $updated_page_id ) {
				$this->set_page_notice( __( 'The page URL could not be updated.', 'gcplugin' ), 'error', $page_id );
			} else {
				$this->set_page_notice( __( 'Page URL updated.', 'gcplugin' ), 'success', $page_id );
			}
		}

		wp_safe_redirect( admin_url( 'admin.php?page=gcplugin-pages' ) );
		exit;
	}

	public function delete_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to delete pages.', 'gcplugin' ) );
		}

		$page_id = isset( $_POST['page_id'] ) ? absint( wp_unslash( $_POST['page_id'] ) ) : 0;
		check_admin_referer( 'gcplugin_delete_page_' . $page_id );

		$page = get_post( $page_id );
		if ( ! $this->is_managed_page( $page ) ) {
			$this->set_page_notice( __( 'The selected page could not be found.', 'gcplugin' ), 'error' );
		} elseif ( false === wp_trash_post( $page_id ) ) {
			$this->set_page_notice( __( 'The page could not be moved to the Trash.', 'gcplugin' ), 'error' );
		} else {
			$this->set_page_notice( __( 'Page moved to the Trash. You can restore it from the WordPress Pages screen.', 'gcplugin' ), 'success' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=gcplugin-pages' ) );
		exit;
	}

	private function get_news_admin_url( $news_id = 0 ) {
		$url = admin_url( 'admin.php?page=gcplugin-news' );
		return $news_id ? add_query_arg( 'edit_news', absint( $news_id ), $url ) : $url;
	}

	private function is_news_post( $post ) {
		return $post && 'gcplugin_news' === $post->post_type;
	}

	private function set_news_notice( $message, $type ) {
		set_transient(
			'gcplugin_news_notice_' . get_current_user_id(),
			array(
				'message' => $message,
				'type'    => 'error' === $type ? 'error' : 'success',
			),
			MINUTE_IN_SECONDS
		);
	}

	public function show_news_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notice_key = 'gcplugin_news_notice_' . get_current_user_id();
		$notice     = get_transient( $notice_key );
		if ( ! is_array( $notice ) ) {
			return;
		}

		delete_transient( $notice_key );
		$type = isset( $notice['type'] ) && 'error' === $notice['type'] ? 'error' : 'success';
		?>
		<div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible">
			<p><?php echo esc_html( isset( $notice['message'] ) ? $notice['message'] : '' ); ?></p>
		</div>
		<?php
	}

	private function get_pages_admin_url( $edit_page_id = 0 ) {
		$url = admin_url( 'admin.php?page=gcplugin-pages' );
		return $edit_page_id ? add_query_arg( 'edit_page', absint( $edit_page_id ), $url ) : $url;
	}

	private function get_page_editor_data( $page ) {
		$content   = is_string( $page->post_content ) ? $page->post_content : '';
		$description = $content;
		$photo_ids = array();

		if ( preg_match( '/<div class="gcplugin-page-photos">.*?<\/div>/is', $content, $photo_block ) ) {
			preg_match_all( '/\bwp-image-(\d+)\b/', $photo_block[0], $photo_matches );
			$photo_ids = $this->normalize_page_photo_ids( isset( $photo_matches[1] ) ? $photo_matches[1] : array() );
			if ( $photo_ids ) {
				$description = str_replace( $photo_block[0], '', $content );
			}
		}

		return array(
			'description' => wp_kses_post( trim( $description ) ),
			'photo_ids'   => $photo_ids,
		);
	}

	private function get_page_description_from_request() {
		return isset( $_POST['page_description'] ) && is_string( $_POST['page_description'] )
			? wp_kses_post( wp_unslash( $_POST['page_description'] ) )
			: '';
	}

	private function get_page_photo_ids_from_request() {
		$photo_ids = isset( $_POST['gcplugin_page_photos'] ) && is_array( $_POST['gcplugin_page_photos'] )
			? wp_unslash( $_POST['gcplugin_page_photos'] )
			: array();

		return $this->normalize_page_photo_ids( $photo_ids );
	}

	private function normalize_page_photo_ids( $photo_ids ) {
		if ( ! is_array( $photo_ids ) ) {
			return array();
		}

		$normalized = array();
		foreach ( $photo_ids as $photo_id ) {
			if ( ! is_scalar( $photo_id ) ) {
				continue;
			}

			$photo_id = absint( $photo_id );
			if ( $photo_id && wp_attachment_is_image( $photo_id ) ) {
				$normalized[] = $photo_id;
			}
		}

		return array_values( array_unique( $normalized ) );
	}

	private function build_page_content( $description, $photo_ids ) {
		$content   = '' !== trim( $description ) ? wp_kses_post( wpautop( $description ) ) : '';
		$photo_html = '';

		foreach ( $this->normalize_page_photo_ids( $photo_ids ) as $photo_id ) {
			$image = wp_get_attachment_image( $photo_id, 'large', false, array( 'loading' => 'lazy' ) );
			if ( $image ) {
				$photo_html .= '<figure>' . $image . '</figure>';
			}
		}

		if ( '' !== $photo_html ) {
			$content .= '<div class="gcplugin-page-photos">' . $photo_html . '</div>';
		}

		return $content;
	}

	private function is_managed_page( $page ) {
		return $page && 'page' === $page->post_type && '1' === get_post_meta( $page->ID, '_gcplugin_managed_page', true );
	}

	private function set_page_notice( $message, $type, $page_id = 0 ) {
		set_transient(
			'gcplugin_page_notice_' . get_current_user_id(),
			array(
				'message' => $message,
				'type'    => $type,
				'page_id' => absint( $page_id ),
			),
			MINUTE_IN_SECONDS
		);
	}

	public function show_page_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notice_key = 'gcplugin_page_notice_' . get_current_user_id();
		$notice     = get_transient( $notice_key );
		if ( ! is_array( $notice ) ) {
			return;
		}

		delete_transient( $notice_key );
		$type = isset( $notice['type'] ) && 'error' === $notice['type'] ? 'error' : 'success';
		?>
		<div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible">
			<p>
				<?php echo esc_html( isset( $notice['message'] ) ? $notice['message'] : '' ); ?>
				<?php if ( ! empty( $notice['page_id'] ) ) : ?>
					<a href="<?php echo esc_url( get_edit_post_link( absint( $notice['page_id'] ) ) ); ?>"><?php esc_html_e( 'Edit page', 'gcplugin' ); ?></a>
					<?php if ( 'publish' === get_post_status( absint( $notice['page_id'] ) ) ) : ?>
						| <a href="<?php echo esc_url( get_permalink( absint( $notice['page_id'] ) ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View page', 'gcplugin' ); ?></a>
					<?php endif; ?>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	public function check_for_updates() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to check for plugin updates.', 'gcplugin' ) );
		}

		check_admin_referer( 'gcplugin_check_updates' );
		delete_transient( self::CACHE_KEY );
		wp_clean_update_cache();
		wp_update_plugins();

		$release = $this->get_latest_release();
		$notice  = is_wp_error( $release )
			? 'error'
			: ( version_compare( $release['version'], GCPLUGIN_VERSION, '>' ) ? 'available' : 'current' );

		set_transient( 'gcplugin_update_notice_' . get_current_user_id(), $notice, MINUTE_IN_SECONDS );
		$redirect_url = isset( $_GET['return_to'] ) && 'plugins' === sanitize_key( wp_unslash( $_GET['return_to'] ) )
			? admin_url( 'plugins.php' )
			: admin_url( 'admin.php?page=gcplugin' );

		wp_safe_redirect( $redirect_url );
		exit;
	}

	public function show_update_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notice_key = 'gcplugin_update_notice_' . get_current_user_id();
		$notice     = get_transient( $notice_key );

		if ( false === $notice ) {
			return;
		}

		delete_transient( $notice_key );

		if ( 'error' === $notice ) {
			$class   = 'notice-error';
			$message = __( 'GCPlugin could not check GitHub for updates. Please try again later.', 'gcplugin' );
		} elseif ( 'available' === $notice ) {
			$class   = 'notice-success';
			$message = __( 'A GCPlugin update is available. Install it from the Plugins or Updates page.', 'gcplugin' );
		} else {
			$class   = 'notice-success';
			$message = __( 'GCPlugin is up to date.', 'gcplugin' );
		}
		?>
		<div class="notice <?php echo esc_attr( $class ); ?> is-dismissible">
			<p><?php echo esc_html( $message ); ?></p>
		</div>
		<?php
	}

	private function get_check_updates_url( $return_to = 'gcplugin' ) {
		$url = admin_url( 'admin-post.php?action=gcplugin_check_updates' );

		if ( 'plugins' === $return_to ) {
			$url = add_query_arg( 'return_to', 'plugins', $url );
		}

		return wp_nonce_url(
			$url,
			'gcplugin_check_updates'
		);
	}

	public function add_plugin_action_links( $links ) {
		$links[] = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( $this->get_check_updates_url( 'plugins' ) ),
			esc_html__( 'Check for updates', 'gcplugin' )
		);

		return $links;
	}

	public function add_update( $transient ) {
		$plugin_file = plugin_basename( GCPLUGIN_FILE );

		if ( ! is_object( $transient ) || empty( $transient->checked[ $plugin_file ] ) ) {
			return $transient;
		}

		$release = $this->get_latest_release();

		if ( is_wp_error( $release ) || version_compare( $release['version'], GCPLUGIN_VERSION, '<=' ) ) {
			return $transient;
		}

		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}

		$transient->response[ $plugin_file ] = (object) array(
			'slug'        => 'gcplugin',
			'plugin'      => $plugin_file,
			'new_version' => $release['version'],
			'url'         => 'https://github.com/' . GCPLUGIN_GITHUB_REPOSITORY,
			'package'     => $release['package'],
		);

		return $transient;
	}

	public function plugin_information( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || 'gcplugin' !== $args->slug ) {
			return $result;
		}

		$release = $this->get_latest_release();

		if ( is_wp_error( $release ) ) {
			return $release;
		}

		$description = __( 'GCPlugin updates are delivered from Game Cure Studio GitHub releases.', 'gcplugin' );
		$changelog   = trim( $release['body'] );

		return (object) array(
			'name'          => 'GCPlugin',
			'slug'          => 'gcplugin',
			'version'       => $release['version'],
			'author'        => '<a href="https://gamecurestudio.com/">Game Cure Studio</a>',
			'homepage'      => 'https://gamecurestudio.com/',
			'requires'      => '6.0',
			'requires_php'  => '7.4',
			'download_link' => $release['package'],
			'sections'      => array(
				'description' => esc_html( $description ),
				'changelog'   => '' !== $changelog
					? wp_kses_post( wpautop( esc_html( $changelog ) ) )
					: esc_html__( 'See the GitHub release for details.', 'gcplugin' ),
			),
		);
	}

	private function get_latest_release() {
		if ( $this->release_checked ) {
			return $this->release;
		}

		$this->release_checked = true;
		$cached_release        = get_transient( self::CACHE_KEY );

		if ( is_array( $cached_release ) ) {
			$this->release = $cached_release;
			return $this->release;
		}

		$api_url = 'https://api.github.com/repos/' . GCPLUGIN_GITHUB_REPOSITORY . '/releases/latest';
		$response = wp_remote_get(
			$api_url,
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'GCPlugin/' . GCPLUGIN_VERSION . ' (WordPress)',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			$this->release = new WP_Error(
				'gcplugin_release_request_failed',
				__( 'GCPlugin could not check GitHub for updates. Please try again later.', 'gcplugin' )
			);
			return $this->release;
		}

		if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
			$this->release = new WP_Error(
				'gcplugin_release_unavailable',
				__( 'GCPlugin could not retrieve its latest GitHub release.', 'gcplugin' )
			);
			return $this->release;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if (
			! is_array( $data )
			|| empty( $data['tag_name'] )
			|| ! empty( $data['draft'] )
			|| ! empty( $data['prerelease'] )
			|| ! preg_match( '/^v?(\d+\.\d+\.\d+)$/', $data['tag_name'], $version_match )
			|| empty( $data['assets'] )
			|| ! is_array( $data['assets'] )
		) {
			$this->release = new WP_Error(
				'gcplugin_release_invalid',
				__( 'The latest GCPlugin GitHub release is missing a valid stable version tag or ZIP asset.', 'gcplugin' )
			);
			return $this->release;
		}

		$package = '';

		foreach ( $data['assets'] as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && 'gcplugin.zip' === $asset['name'] ) {
				$package = esc_url_raw( $asset['browser_download_url'], array( 'https' ) );
				break;
			}
		}

		$package_host = wp_parse_url( $package, PHP_URL_HOST );

		if ( ! $package || 'https' !== wp_parse_url( $package, PHP_URL_SCHEME ) || 'github.com' !== $package_host ) {
			$this->release = new WP_Error(
				'gcplugin_release_asset_missing',
				__( 'The latest GCPlugin GitHub release does not contain a valid gcplugin.zip asset.', 'gcplugin' )
			);
			return $this->release;
		}

		$this->release = array(
			'version' => $version_match[1],
			'package' => $package,
			'body'    => isset( $data['body'] ) && is_string( $data['body'] ) ? $data['body'] : '',
		);

		set_transient( self::CACHE_KEY, $this->release, self::CACHE_TTL );

		return $this->release;
	}
}

new GCPlugin_GitHub_Updater();
