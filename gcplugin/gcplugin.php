<?php
/**
 * Plugin Name: GCPlugin
 * Description: Game Cure Studio plugin with updates delivered through GitHub Releases.
 * Version: 1.0.7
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

define( 'GCPLUGIN_VERSION', '1.0.7' );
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
		add_action( 'admin_menu', array( $this, 'add_admin_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_item' ), 100 );
		add_action( 'wp_dashboard_setup', array( $this, 'add_dashboard_widget' ) );
		add_action( 'admin_post_gcplugin_check_updates', array( $this, 'check_for_updates' ) );
		add_action( 'admin_notices', array( $this, 'show_update_notice' ) );
		add_action( 'init', array( $this, 'register_shortcodes' ) );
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
	}

	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'toplevel_page_gcplugin' !== $hook_suffix ) {
			return;
		}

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
				'title'       => __( 'Choose featured game photo', 'gcplugin' ),
				'button'      => __( 'Use this photo', 'gcplugin' ),
			)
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

		$repository_url = 'https://github.com/' . GCPLUGIN_GITHUB_REPOSITORY;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'GC-Plugin', 'gcplugin' ); ?></h1>
			<h2><?php esc_html_e( 'Featured homepage game', 'gcplugin' ); ?></h2>
			<p><?php esc_html_e( 'Set the game shown in the homepage hero. Add a title and image; description and Google Play link are optional.', 'gcplugin' ); ?></p>
			<form action="options.php" method="post">
				<?php settings_fields( 'gcplugin_settings' ); ?>
				<?php $game = get_option( 'gcplugin_featured_game', array() ); ?>
				<?php $game = is_array( $game ) ? $game : array(); ?>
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
								$image_id = isset( $game['image_id'] ) ? absint( $game['image_id'] ) : 0;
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
			<p><?php esc_html_e( 'GCPlugin updates are delivered through stable GitHub Releases.', 'gcplugin' ); ?></p>
			<p>
				<?php
				printf(
					/* translators: %s: installed plugin version. */
					esc_html__( 'Installed version: %s', 'gcplugin' ),
					esc_html( GCPLUGIN_VERSION )
				);
				?>
			</p>
			<p>
				<a class="button" href="<?php echo esc_url( $repository_url ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'View GCPlugin on GitHub', 'gcplugin' ); ?>
				</a>
				<a class="button button-primary" href="<?php echo esc_url( $this->get_check_updates_url() ); ?>">
					<?php esc_html_e( 'Check for updates', 'gcplugin' ); ?>
				</a>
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
