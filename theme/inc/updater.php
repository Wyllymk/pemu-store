<?php
/**
 * One-click theme updates from GitHub releases.
 *
 * `npm run bundle` publishes `pemu-ventures.zip` as an asset on each GitHub
 * release. This file makes that release appear under Dashboard → Updates, so
 * the theme updates with one click — no plugins, no FTP.
 *
 * A failed check must never look like "up to date". The last release that was
 * read successfully is stored separately and is never overwritten by a
 * failure, failures are backed off for 15 minutes and shown as an admin
 * notice plus a Site Health test.
 *
 * @package pemu
 */

defined( 'ABSPATH' ) || exit;

const PEMU_UPDATER_RELEASE_OPTION = 'pemu_updater_release';
const PEMU_UPDATER_FAILURE_OPTION = 'pemu_updater_failure';
const PEMU_UPDATER_BACKOFF_OPTION = 'pemu_updater_backoff';
const PEMU_UPDATER_TRANSIENT      = 'pemu_github_release';
const PEMU_UPDATER_CACHE_TTL      = 6 * HOUR_IN_SECONDS;
const PEMU_UPDATER_BACKOFF_TTL    = 15 * MINUTE_IN_SECONDS;

/**
 * GitHub repository that publishes the theme releases.
 *
 * Override with `define( 'PEMU_GITHUB_REPO', 'owner/repo' )` in wp-config.php.
 *
 * @return string "owner/repo".
 */
function pemu_updater_repo(): string {
	if ( defined( 'PEMU_GITHUB_REPO' ) && is_string( PEMU_GITHUB_REPO ) && '' !== PEMU_GITHUB_REPO ) {
		return trim( PEMU_GITHUB_REPO, '/' );
	}

	return 'wyllymk/pemu-store';
}

/**
 * Theme slug used for the release zip and the auto-update option.
 *
 * @return string
 */
function pemu_updater_slug(): string {
	return 'pemu-ventures';
}

/**
 * Whether the given theme is the one this updater ships inside.
 *
 * @param WP_Theme|null $theme Theme to test.
 * @return bool
 */
function pemu_updater_is_this_theme( $theme ): bool {
	if ( ! $theme instanceof WP_Theme ) {
		return false;
	}

	if ( wp_normalize_path( (string) $theme->get_template_directory() ) === wp_normalize_path( dirname( __DIR__ ) ) ) {
		return true;
	}

	return 'pemu' === $theme->get( 'TextDomain' );
}

/**
 * Optional read-only GitHub token, for a private repository.
 *
 * @return string Token, or an empty string.
 */
function pemu_updater_token(): string {
	foreach ( array( 'PEMU_GITHUB_TOKEN', 'PEMU_THEME_GITHUB_TOKEN' ) as $constant ) {
		if ( defined( $constant ) && is_string( constant( $constant ) ) && '' !== trim( constant( $constant ) ) ) {
			return trim( constant( $constant ) );
		}
	}

	foreach ( array( 'PEMU_GITHUB_TOKEN', 'PEMU_THEME_GITHUB_TOKEN' ) as $env_name ) {
		$env = getenv( $env_name );
		if ( is_string( $env ) && '' !== trim( $env ) ) {
			return trim( $env );
		}
	}

	return '';
}

/**
 * Record a failed check and open the backoff window.
 *
 * @param string $message Human-readable reason.
 * @param int    $status  HTTP status, or 0 when the request never completed.
 * @return void
 */
function pemu_updater_record_failure( string $message, int $status = 0 ): void {
	update_option(
		PEMU_UPDATER_FAILURE_OPTION,
		array(
			'message' => $message,
			'status'  => $status,
			'time'    => time(),
			'token'   => '' !== pemu_updater_token(),
		),
		false
	);

	update_option( PEMU_UPDATER_BACKOFF_OPTION, time() + PEMU_UPDATER_BACKOFF_TTL, false );
	set_transient( PEMU_UPDATER_TRANSIENT, array(), PEMU_UPDATER_BACKOFF_TTL );
}

/**
 * Record a successful check and clear the failure state.
 *
 * @param array<string,mixed> $release Release details.
 * @return void
 */
function pemu_updater_record_success( array $release ): void {
	$release['checked'] = time();

	update_option( PEMU_UPDATER_RELEASE_OPTION, $release, false );
	delete_option( PEMU_UPDATER_FAILURE_OPTION );
	delete_option( PEMU_UPDATER_BACKOFF_OPTION );

	set_transient( PEMU_UPDATER_TRANSIENT, $release, PEMU_UPDATER_CACHE_TTL );
}

/**
 * Details of the latest failed check, when it is newer than the last success.
 *
 * @return array{message:string,status:int,time:int,token:bool}|null
 */
function pemu_updater_last_failure(): ?array {
	$failure = get_option( PEMU_UPDATER_FAILURE_OPTION );
	if ( ! is_array( $failure ) || empty( $failure['message'] ) ) {
		return null;
	}

	$release = get_option( PEMU_UPDATER_RELEASE_OPTION );
	if ( is_array( $release ) && ! empty( $release['checked'] ) && $release['checked'] > $failure['time'] ) {
		return null;
	}

	return $failure;
}

/**
 * Whether the backoff window is open.
 *
 * @return bool
 */
function pemu_updater_is_backed_off(): bool {
	return time() < (int) get_option( PEMU_UPDATER_BACKOFF_OPTION, 0 );
}

/**
 * Ask GitHub for the newest release.
 *
 * @return array{name:string,zip:string,url:string}|null
 */
function pemu_updater_fetch_release(): ?array {
	if ( pemu_updater_is_backed_off() ) {
		return null;
	}

	$repo = pemu_updater_repo();
	$url  = 'https://api.github.com/repos/' . $repo . '/releases/latest';

	$response = wp_remote_get(
		$url,
		array(
			'timeout' => 10,
			'headers' => array(
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		pemu_updater_record_failure( $response->get_error_message(), 0 );
		return null;
	}

	$status = (int) wp_remote_retrieve_response_code( $response );

	if ( 200 !== $status ) {
		$message = sprintf( 'GitHub answered HTTP %d for %s.', $status, $repo );
		if ( 404 === $status ) {
			$message .= '' === pemu_updater_token()
				? ' A 404 usually means the repository is private or has no published release yet. Define PEMU_GITHUB_TOKEN in wp-config.php with a read-only token.'
				: ' The repository, the token or a published release is missing — check the token access.';
		} elseif ( 403 === $status ) {
			$message .= ' This is usually the API rate limit; a token raises it from 60 to 5000 requests per hour.';
		}

		pemu_updater_record_failure( $message, $status );
		return null;
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
		pemu_updater_record_failure( 'GitHub returned a release without a tag name.', $status );
		return null;
	}

	$release = array(
		'name' => ltrim( (string) $data['tag_name'], 'v' ),
		'zip'  => '',
		'url'  => (string) ( $data['html_url'] ?? '' ),
	);

	$asset_name = pemu_updater_slug() . '.zip';

	foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
		if ( ( $asset['name'] ?? '' ) === $asset_name && ! empty( $asset['url'] ) ) {
			$release['zip'] = (string) $asset['url'];
			break;
		}
	}

	if ( '' === $release['zip'] ) {
		pemu_updater_record_failure(
			sprintf( 'Release %s has no %s asset attached, so it cannot be installed.', $release['name'], $asset_name ),
			$status
		);
		return null;
	}

	pemu_updater_record_success( $release );

	return $release;
}

/**
 * Best-known release details.
 *
 * A cold cache asks GitHub again, so a later release is not hidden forever.
 * A failed lookup falls back to the last successful read.
 *
 * @return array{name:string,zip:string,url:string}|null
 */
function pemu_updater_latest_release(): ?array {
	$cached = get_transient( PEMU_UPDATER_TRANSIENT );

	if ( is_array( $cached ) && ! empty( $cached['name'] ) ) {
		return $cached;
	}

	$fresh = pemu_updater_fetch_release();
	if ( is_array( $fresh ) && ! empty( $fresh['name'] ) ) {
		return $fresh;
	}

	$known = get_option( PEMU_UPDATER_RELEASE_OPTION );
	if ( is_array( $known ) && ! empty( $known['name'] ) && ! empty( $known['zip'] ) ) {
		return $known;
	}

	return null;
}

/**
 * Offer the latest GitHub release as a theme update when it is newer.
 *
 * @param object $transient Update transient.
 * @return object
 */
function pemu_updater_maybe_update( $transient ) {
	if ( empty( $transient->checked ) ) {
		return $transient;
	}

	$theme = wp_get_theme();
	if ( ! pemu_updater_is_this_theme( $theme ) ) {
		return $transient;
	}

	$release = pemu_updater_latest_release();
	if ( ! $release || empty( $release['zip'] ) ) {
		return $transient;
	}

	$current_version = $theme->get( 'Version' );
	if ( ! $current_version || version_compare( $release['name'], $current_version, '<=' ) ) {
		return $transient;
	}

	$transient->response[ $theme->get_stylesheet() ] = array(
		'theme'        => $theme->get_stylesheet(),
		'new_version'  => $release['name'],
		'url'          => $release['url'],
		'package'      => $release['zip'],
		'requires'     => $theme->get( 'RequiresWP' ),
		'requires_php' => $theme->get( 'RequiresPHP' ),
	);

	return $transient;
}
add_filter( 'pre_set_site_transient_update_themes', 'pemu_updater_maybe_update' );
add_filter( 'site_transient_update_themes', 'pemu_updater_maybe_update' );

/**
 * Install the release into the running theme directory.
 *
 * The repository keeps the theme in a nested `theme/` folder, so a plain
 * install would target the wrong directory and could remove the checkout.
 *
 * @param array<string,mixed> $options Options passed to the upgrader.
 * @return array<string,mixed>
 */
function pemu_updater_package_options( array $options ): array {
	$hook = isset( $options['hook_extra'] ) && is_array( $options['hook_extra'] ) ? $options['hook_extra'] : array();

	if ( ( $hook['type'] ?? '' ) !== 'theme' || ( $hook['action'] ?? '' ) !== 'update' || empty( $hook['theme'] ) ) {
		return $options;
	}

	$theme = wp_get_theme( $hook['theme'] );
	if ( ! pemu_updater_is_this_theme( $theme ) ) {
		return $options;
	}

	$options['destination'] = $theme->get_stylesheet_directory();

	return $options;
}
add_filter( 'upgrader_package_options', 'pemu_updater_package_options' );

/**
 * Auto-update switch state for this theme.
 *
 * @param WP_Theme|null $theme Theme to read.
 * @return bool
 */
function pemu_auto_updates_enabled( $theme ): bool {
	if ( ! $theme instanceof WP_Theme ) {
		return false;
	}

	return in_array(
		(string) $theme->get_stylesheet(),
		array_map( 'strval', (array) get_site_option( 'auto_update_themes', array() ) ),
		true
	);
}

/**
 * Turn the auto-update switch on or off for one theme.
 *
 * @param WP_Theme $theme   Theme to change.
 * @param bool     $enabled Whether auto-updates should run.
 * @return void
 */
function pemu_set_auto_updates( $theme, bool $enabled ): void {
	if ( ! $theme instanceof WP_Theme ) {
		return;
	}

	$stylesheet = (string) $theme->get_stylesheet();
	$auto       = array_values( array_filter( array_map( 'strval', (array) get_site_option( 'auto_update_themes', array() ) ) ) );

	if ( $enabled ) {
		if ( ! in_array( $stylesheet, $auto, true ) ) {
			$auto[] = $stylesheet;
		}
	} else {
		$auto = array_values( array_diff( $auto, array( $stylesheet ) ) );
	}

	update_site_option( 'auto_update_themes', $auto );
}

/**
 * Theme row links: release notes and the auto-update switch.
 *
 * @param array         $links Action links.
 * @param WP_Theme|null $theme Theme the row belongs to.
 * @return array
 */
function pemu_updater_theme_links( $links, $theme = null ) {
	if ( null !== $theme && ! pemu_updater_is_this_theme( $theme ) ) {
		return $links;
	}

	$release = pemu_updater_latest_release();
	if ( $release && ! empty( $release['url'] ) ) {
		$links[] = sprintf( '<a href="%s" target="_blank" rel="noopener">Release notes</a>', esc_url( $release['url'] ) );
	}

	if ( $theme instanceof WP_Theme && pemu_updater_is_this_theme( $theme ) ) {
		$enabled = pemu_auto_updates_enabled( $theme );
		$url     = wp_nonce_url(
			admin_url( 'admin-post.php?action=pemu_toggle_auto_update&theme=' . rawurlencode( $theme->get_stylesheet() ) ),
			'pemu_auto_update'
		);

		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $url ),
			$enabled
				? esc_html__( 'Auto-updates: On — turn off', 'pemu' )
				: esc_html__( 'Auto-updates: Off — turn on', 'pemu' )
		);
	}

	return $links;
}
add_filter( 'theme_action_links', 'pemu_updater_theme_links', 10, 2 );

/**
 * Handle the auto-update switch.
 *
 * @return void
 */
function pemu_updater_toggle_auto_update(): void {
	if ( ! current_user_can( 'switch_themes' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to change theme updates.', 'pemu' ), '', array( 'response' => 403 ) );
	}

	check_admin_referer( 'pemu_auto_update' );

	$stylesheet = isset( $_GET['theme'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['theme'] ) ) : '';
	$theme      = ( '' !== $stylesheet && false === validate_file( $stylesheet ) ) ? wp_get_theme( $stylesheet ) : wp_get_theme();

	if ( ! pemu_updater_is_this_theme( $theme ) ) {
		wp_die( esc_html__( 'Unknown theme.', 'pemu' ), '', array( 'response' => 400 ) );
	}

	pemu_set_auto_updates( $theme, ! pemu_auto_updates_enabled( $theme ) );

	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'themes.php' ) );
	exit;
}
add_action( 'admin_post_pemu_toggle_auto_update', 'pemu_updater_toggle_auto_update' );

/**
 * Apply the per-theme auto-update switch.
 *
 * @param bool  $update Whether WordPress decided to update.
 * @param mixed $item   Theme object from the automatic updater.
 * @return bool
 */
function pemu_updater_filter_auto_update( $update, $item = null ) {
	$stylesheet = is_object( $item ) && isset( $item->theme ) ? (string) $item->theme : '';

	if ( '' === $stylesheet ) {
		return $update;
	}

	$theme = wp_get_theme( $stylesheet );

	if ( ! pemu_updater_is_this_theme( $theme ) ) {
		return $update;
	}

	return pemu_auto_updates_enabled( $theme );
}
add_filter( 'auto_update_theme', 'pemu_updater_filter_auto_update', 20, 2 );

/**
 * Forget the cached lookup.
 *
 * @param bool $reset_backoff Whether to also close the backoff window.
 * @return void
 */
function pemu_updater_clear_cache( bool $reset_backoff = false ): void {
	delete_transient( PEMU_UPDATER_TRANSIENT );

	if ( $reset_backoff ) {
		delete_option( PEMU_UPDATER_BACKOFF_OPTION );
	}
}

/**
 * A manual check always queries GitHub.
 *
 * @return void
 */
function pemu_updater_manual_check(): void {
	pemu_updater_clear_cache( true );
}
add_action( 'load-update-core.php', 'pemu_updater_manual_check' );

/**
 * The Themes screen refreshes the comparison without closing the backoff.
 *
 * @return void
 */
function pemu_updater_refresh_on_themes_screen(): void {
	pemu_updater_clear_cache( false );
}
add_action( 'load-themes.php', 'pemu_updater_refresh_on_themes_screen' );

/**
 * After an upgrade, forget everything so the next check is authoritative.
 *
 * @return void
 */
function pemu_updater_after_upgrade(): void {
	pemu_updater_clear_cache( true );
	delete_option( PEMU_UPDATER_FAILURE_OPTION );
}
add_action( 'upgrader_process_complete', 'pemu_updater_after_upgrade' );

/**
 * Explain a failed update check where it matters.
 *
 * @return void
 */
function pemu_updater_admin_notice(): void {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'themes', 'update-core' ), true ) ) {
		return;
	}

	if ( ! current_user_can( 'install_themes' ) ) {
		return;
	}

	$failure = pemu_updater_last_failure();
	if ( ! $failure ) {
		return;
	}

	printf(
		'<div class="notice notice-warning"><p><strong>%s</strong> %s</p><p>%s</p></div>',
		esc_html__( 'Pemu Ventures theme update check failed.', 'pemu' ),
		esc_html( $failure['message'] ),
		wp_kses(
			sprintf(
				/* translators: 1: time ago, 2: Site Health screen URL */
				__( 'Last checked %1$s. Full detail is under <a href="%2$s">Tools → Site Health</a>.', 'pemu' ),
				esc_html( human_time_diff( (int) $failure['time'], time() ) . ' ' . __( 'ago', 'pemu' ) ),
				esc_url( admin_url( 'site-health.php' ) )
			),
			array( 'a' => array( 'href' => array() ) )
		)
	);
}
add_action( 'admin_notices', 'pemu_updater_admin_notice' );

/**
 * Surface the updater state under Tools → Site Health.
 *
 * @param array<string,array<string,mixed>> $tests Registered tests.
 * @return array<string,array<string,mixed>>
 */
function pemu_updater_site_health( $tests ) {
	$tests['direct']['pemu_updater'] = array(
		'label' => __( 'Pemu Ventures theme update channel', 'pemu' ),
		'test'  => 'pemu_updater_site_health_test',
	);

	return $tests;
}
add_filter( 'site_status_tests', 'pemu_updater_site_health' );

/**
 * Build the Site Health test result.
 *
 * @return array<string,mixed>
 */
function pemu_updater_site_health_test(): array {
	$repo      = pemu_updater_repo();
	$installed = wp_get_theme()->get( 'Version' );
	$failure   = pemu_updater_last_failure();
	$known     = get_option( PEMU_UPDATER_RELEASE_OPTION );

	if ( $failure ) {
		return array(
			'label'       => __( 'The theme cannot check for updates', 'pemu' ),
			'status'      => 'recommended',
			'badge'       => array(
				'label' => __( 'Security', 'pemu' ),
				'color' => 'orange',
			),
			'description' => sprintf(
				'<p>%s</p><p>%s</p>',
				esc_html( $failure['message'] ),
				esc_html(
					sprintf(
						/* translators: 1: installed version, 2: GitHub repository. */
						__( 'Installed version: %1$s. Repository: %2$s.', 'pemu' ),
						(string) $installed,
						$repo
					)
				)
			),
			'test'        => 'pemu_updater',
		);
	}

	$description = is_array( $known ) && ! empty( $known['name'] ) && ! empty( $known['checked'] )
		? sprintf(
			/* translators: 1: release version, 2: time ago, 3: installed version */
			__( 'The newest release found is %1$s (read %2$s ago). Installed version: %3$s.', 'pemu' ),
			$known['name'],
			human_time_diff( (int) $known['checked'], time() ),
			$installed
		)
		: __( 'No successful lookup has been recorded yet.', 'pemu' );

	return array(
		'label'       => __( 'The theme can check for updates', 'pemu' ),
		'status'      => 'good',
		'badge'       => array(
			'label' => __( 'Security', 'pemu' ),
			'color' => 'blue',
		),
		'description' => sprintf( '<p>%s</p>', esc_html( $description ) ),
		'test'        => 'pemu_updater',
	);
}

/**
 * Extra HTTP headers so private repositories work too.
 *
 * @param array<string,mixed> $args HTTP request arguments.
 * @param string              $url  Request URL.
 * @return array<string,mixed>
 */
function pemu_updater_http_args( $args, $url ) {
	$repo_api_url = 'https://api.github.com/repos/' . pemu_updater_repo();
	if ( 0 === strpos( $url, $repo_api_url ) ) {
		if ( false !== strpos( $url, '/releases/assets/' ) ) {
			$args['headers']['Accept'] = 'application/octet-stream';
		}

		$token = pemu_updater_token();
		if ( '' !== $token ) {
			$args['headers']['Authorization'] = 'Bearer ' . $token;
		}
	}
	return $args;
}
add_filter( 'http_request_args', 'pemu_updater_http_args', 10, 2 );
