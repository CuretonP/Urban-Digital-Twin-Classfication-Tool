<?php
/**
 * Plugin Name:       Geodesign UDT Dashboards
 * Description:       Interactive continuum dashboards: "A Building Block for Gamified Urban Digital Twins" and "A Taxonomy of Games for Urban Digital Twins", each rebuilt weekly from a shared spreadsheet. They open full-page in a new window, with a button back to the Future Environments Lab tools page.
 * Version:           1.2.0
 * Author:            Paul Cureton and Elliot Hartley
 * License:           GPL-2.0-or-later
 * Text Domain:       geodesign-udt-dashboards
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/includes/register.php';

/**
 * The dashboards: slug => bundled file, button label, register name and the
 * wording the dashboard uses (title, list heading, noun).
 */
function gudt_dashboards() {
	return array(
		'udt-continuum'  => array(
			'file'     => 'udt-continuum.html',
			'label'    => 'A Building Block for Gamified Urban Digital Twins',
			'register' => 'Projects register',
			'publish'  => true,
			'options'  => array(
				'title' => 'A Building Block for Gamified Urban Digital Twins',
				'key'   => '3D GIS, CIMs, UDTs>',
				'noun'  => 'projects',
			),
		),
		'games-taxonomy' => array(
			'file'     => 'games-taxonomy.html',
			'label'    => 'A Taxonomy of Games for Urban Digital Twins',
			'register' => 'Games register',
			'publish'  => false,   // to be published at a later date: switch on in the panel
			'options'  => array(
				'title' => 'A Taxonomy of Games for Urban Digital Twins',
				'key'   => 'Games>',
				'noun'  => 'games',
			),
		),
	);
}

/** Spreadsheet location saved for a dashboard (option gudt_link_<slug>). */
function gudt_get_link( $slug ) {
	$link = (string) get_option( 'gudt_link_' . $slug, '' );
	// version 1.1 kept the projects link under another name
	if ( '' === $link && 'udt-continuum' === $slug ) {
		$link = (string) get_option( 'gudt_projects_link', '' );
	}
	return $link;
}

/** Whether a dashboard is published (option gudt_published_<slug>, default from gudt_dashboards()). */
function gudt_is_published( $slug ) {
	$all = gudt_dashboards();
	$v   = get_option( 'gudt_published_' . $slug, null );
	return null === $v ? ! empty( $all[ $slug ]['publish'] ) : ( '1' === (string) $v );
}

/** Where a dashboard's latest data is kept (uploads/geodesign-udt/<slug>.json). */
function gudt_data_file( $slug ) {
	$up = wp_upload_dir();
	return trailingslashit( $up['basedir'] ) . 'geodesign-udt/' . $slug . '.json';
}

/** Full-page address of a dashboard. */
function gudt_dashboard_url( $slug ) {
	if ( get_option( 'permalink_structure' ) ) {
		return home_url( '/geodesign-dashboard/' . $slug . '/' );
	}
	return add_query_arg( 'geodesign_dashboard', $slug, home_url( '/' ) );
}

/** Address of the management panel. */
function gudt_panel_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'geodesign-dashboards' ), $args ), admin_url( 'admin.php' ) );
}

/* ======================================================================
 * Pretty address /geodesign-dashboard/<slug>/ and serving the page
 * ==================================================================== */

function gudt_rewrite_rules() {
	add_rewrite_rule( '^geodesign-dashboard/([a-z0-9-]+)/?$', 'index.php?geodesign_dashboard=$matches[1]', 'top' );
}
add_action( 'init', 'gudt_rewrite_rules' );

add_filter(
	'query_vars',
	function ( $vars ) {
		$vars[] = 'geodesign_dashboard';
		return $vars;
	}
);

add_action(
	'template_redirect',
	function () {
		$slug = get_query_var( 'geodesign_dashboard' );
		if ( ! $slug ) {
			return;
		}
		$all = gudt_dashboards();
		if ( ! isset( $all[ $slug ] ) || ( ! gudt_is_published( $slug ) && ! current_user_can( 'manage_options' ) ) ) {
			status_header( 404 );
			nocache_headers();
			exit;
		}
		$html = '';
		// latest data from the spreadsheet, if an update has run
		if ( is_readable( gudt_data_file( $slug ) ) ) {
			$data     = json_decode( (string) file_get_contents( gudt_data_file( $slug ) ), true );
			$template = (string) file_get_contents( __DIR__ . '/templates/dashboard-template.html' );
			if ( is_array( $data ) && $template ) {
				$html = gudt_render_dashboard( $template, $data );
			}
		}
		// otherwise the version bundled with the plugin
		if ( '' === $html ) {
			$path = __DIR__ . '/dashboards/' . $all[ $slug ]['file'];
			$html = is_readable( $path ) ? (string) file_get_contents( $path ) : '';
		}
		if ( '' === $html ) {
			status_header( 404 );
			exit;
		}
		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- complete page built from our template; data is JSON-encoded with HTML characters escaped
		exit;
	}
);

/* ======================================================================
 * Shortcode: a button that opens a dashboard in a new window
 *   [geodesign_dashboard name="udt-continuum"]
 *   [geodesign_dashboard name="games-taxonomy" label="Open the games taxonomy"]
 * ==================================================================== */

add_shortcode(
	'geodesign_dashboard',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'name'  => 'udt-continuum',
				'label' => '',
				'class' => 'wp-element-button',
			),
			$atts,
			'geodesign_dashboard'
		);
		$all  = gudt_dashboards();
		$slug = sanitize_key( $atts['name'] );
		if ( ! isset( $all[ $slug ] ) || ! gudt_is_published( $slug ) ) {
			return '';   // unpublished dashboards show no button
		}
		$label = '' !== $atts['label'] ? $atts['label'] : $all[ $slug ]['label'];
		// target="_blank" opens a new window. rel="opener" keeps the link back to this page
		// (browsers drop it by default), so the dashboard's "Back to Future Environments Lab"
		// button can bring this page forward and close the dashboard window. Same-site only.
		return sprintf(
			'<a class="%1$s geodesign-dashboard-link" href="%2$s" target="_blank" rel="opener">%3$s</a>',
			esc_attr( $atts['class'] ),
			esc_url( gudt_dashboard_url( $slug ) ),
			esc_html( $label )
		);
	}
);

/* ======================================================================
 * Updating a dashboard from its spreadsheet
 * ==================================================================== */

/** A SharePoint / OneDrive share link -> a direct download link. */
function gudt_download_url( $url ) {
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	if ( preg_match( '/(sharepoint\.com|1drv\.ms|onedrive\.live\.com)$/i', $host ) ) {
		$url = add_query_arg( 'download', '1', $url );
	}
	return $url;
}

/** Turn an .xlsx file into a dashboard's data file. Returns "n of total". */
function gudt_update_from_file( $slug, $path ) {
	$all  = gudt_dashboards();
	$data = gudt_register_data( gudt_xlsx_rows( $path ), $all[ $slug ]['options'] );
	$file = gudt_data_file( $slug );
	wp_mkdir_p( dirname( $file ) );
	$json = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	if ( ! $json || false === file_put_contents( $file, $json ) ) {
		throw new RuntimeException( 'Could not save the dashboard data in the uploads folder.' );
	}
	return count( $data['projects'] ) . ' of ' . $data['total'];
}

/** Download a dashboard's spreadsheet from its saved location and rebuild. */
function gudt_update_from_link( $slug ) {
	$link = trim( gudt_get_link( $slug ) );
	$tmp  = null;
	try {
		if ( '' === $link ) {
			throw new RuntimeException( 'No spreadsheet location saved yet.' );
		}
		$res = wp_remote_get(
			gudt_download_url( $link ),
			array(
				'timeout'     => 45,
				'redirection' => 10,
				'user-agent'  => 'Mozilla/5.0 (compatible; GeodesignUDTDashboards/1.2; WordPress)',
			)
		);
		if ( is_wp_error( $res ) ) {
			throw new RuntimeException( 'Download failed: ' . $res->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = wp_remote_retrieve_body( $res );
		if ( 200 !== $code || 'PK' !== substr( $body, 0, 2 ) ) {
			throw new RuntimeException( 'The location did not return the spreadsheet (HTTP ' . $code . '). Check that the .xlsx file itself (not its folder) is shared as "Anyone with the link can view".' );
		}
		$tmp = wp_tempnam( 'gudt-register.xlsx' );
		file_put_contents( $tmp, $body );
		$count = gudt_update_from_file( $slug, $tmp );
		gudt_record( $slug, true, 'Updated from the spreadsheet location: ' . $count . ' scored.' );
	} catch ( Exception $e ) {
		gudt_record( $slug, false, $e->getMessage() );
	}
	if ( $tmp ) {
		wp_delete_file( $tmp );
	}
}

/** Weekly job: every dashboard that has a location saved. */
add_action(
	'gudt_weekly_update',
	function () {
		foreach ( array_keys( gudt_dashboards() ) as $slug ) {
			if ( '' !== trim( gudt_get_link( $slug ) ) ) {
				gudt_update_from_link( $slug );
			}
		}
	}
);

function gudt_record( $slug, $ok, $message ) {
	update_option(
		'gudt_last_' . $slug,
		array(
			'ok'      => (bool) $ok,
			'message' => $message,
			'time'    => time(),
		),
		false
	);
}

/** Keep the weekly job scheduled (also after the plugin is updated without reactivation). */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'gudt_weekly_update' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', 'gudt_weekly_update' );
		}
	}
);

register_activation_hook(
	__FILE__,
	function () {
		gudt_rewrite_rules();
		flush_rewrite_rules();
	}
);
register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'gudt_weekly_update' );
		flush_rewrite_rules();
	}
);

/* ======================================================================
 * Management panel: admin menu "Geodesign Dashboards" (+ link on the Plugins screen)
 * ==================================================================== */

add_action(
	'admin_menu',
	function () {
		add_menu_page( 'Geodesign Dashboards', 'Geodesign Dashboards', 'manage_options', 'geodesign-dashboards', 'gudt_panel', 'dashicons-chart-area', 81 );
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( gudt_panel_url() ) . '">Settings</a>' );
		return $links;
	}
);

/** Old Settings > Geodesign Dashboards address (v1.1) -> the new panel. */
add_action(
	'admin_init',
	function () {
		global $pagenow;
		if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && 'geodesign-dashboards' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( gudt_panel_url() );
			exit;
		}
	}
);

add_action(
	'admin_post_gudt_save',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'gudt_save' );
		$all  = gudt_dashboards();
		$slug = isset( $_POST['gudt_slug'] ) ? sanitize_key( $_POST['gudt_slug'] ) : '';
		if ( ! isset( $all[ $slug ] ) ) {
			wp_die( 'Unknown dashboard.' );
		}
		$link = isset( $_POST['gudt_link'] ) ? esc_url_raw( trim( wp_unslash( $_POST['gudt_link'] ) ), array( 'https', 'http' ) ) : '';
		update_option( 'gudt_link_' . $slug, $link, false );
		if ( 'udt-continuum' === $slug ) {
			delete_option( 'gudt_projects_link' ); // old v1.1 name
		}

		$action = isset( $_POST['gudt_action'] ) ? sanitize_key( $_POST['gudt_action'] ) : 'save';
		update_option( 'gudt_published_' . $slug, empty( $_POST['gudt_published'] ) ? '0' : '1', false );
		if ( 'update' === $action ) {
			gudt_update_from_link( $slug );
		} elseif ( 'upload' === $action ) {
			try {
				if ( empty( $_FILES['gudt_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['gudt_file']['tmp_name'] ) ) {
					throw new RuntimeException( 'Choose an .xlsx file to upload.' );
				}
				$count = gudt_update_from_file( $slug, $_FILES['gudt_file']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- read only, never stored or served
				gudt_record( $slug, true, 'Updated from an uploaded file: ' . $count . ' scored.' );
			} catch ( Exception $e ) {
				gudt_record( $slug, false, $e->getMessage() );
			}
		} elseif ( 'reset' === $action ) {
			wp_delete_file( gudt_data_file( $slug ) );
			gudt_record( $slug, true, 'Back to the version bundled with the plugin.' );
		} else {
			gudt_record( $slug, true, ( gudt_is_published( $slug ) ? 'Published. ' : 'Not published (hidden from visitors). ' ) . ( '' === $link ? 'No spreadsheet location; the weekly update skips this dashboard.' : 'Spreadsheet location saved; it is read at each weekly update.' ) );
		}
		wp_safe_redirect( gudt_panel_url( array( 'tab' => $slug ) ) . '#' . $slug );
		exit;
	}
);

function gudt_panel() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$next = wp_next_scheduled( 'gudt_weekly_update' );
	?>
	<div class="wrap">
		<h1>Geodesign Dashboards</h1>
		<p>Each dashboard is rebuilt once a week from its spreadsheet. Next weekly update:
			<strong><?php echo $next ? esc_html( wp_date( 'l j F Y, H:i', $next ) ) : 'not scheduled'; ?></strong>.</p>

		<?php foreach ( gudt_dashboards() as $slug => $d ) : ?>
			<?php
			$link = gudt_get_link( $slug );
			$last = get_option( 'gudt_last_' . $slug );
			$live = is_readable( gudt_data_file( $slug ) );
			?>
			<div class="card" id="<?php echo esc_attr( $slug ); ?>" style="max-width:900px;margin-top:20px">
				<h2 class="title"><?php echo esc_html( $d['label'] ); ?></h2>

				<?php if ( is_array( $last ) ) : ?>
					<div class="notice inline <?php echo $last['ok'] ? 'notice-success' : 'notice-error'; ?>"><p>
						<strong><?php echo $last['ok'] ? 'Last action worked.' : 'Last update failed.'; ?></strong>
						<?php echo esc_html( $last['message'] ); ?>
						(<?php echo esc_html( wp_date( 'j F Y, H:i', $last['time'] ) ); ?>)
					</p></div>
				<?php endif; ?>

				<p><?php if ( gudt_is_published( $slug ) ) : ?><span style="color:#008a20;font-weight:600">Published</span><?php else : ?><span style="color:#b32d2e;font-weight:600">Not published</span> &ndash; hidden from visitors; you can preview it while logged in<?php endif; ?>
					&middot; Showing: <strong><?php echo $live ? 'the latest data from the spreadsheet' : 'the version bundled with the plugin'; ?></strong>
					&middot; <a href="<?php echo esc_url( gudt_dashboard_url( $slug ) ); ?>" target="_blank" rel="opener">Open dashboard</a>
					&middot; Shortcode <code>[geodesign_dashboard name="<?php echo esc_html( $slug ); ?>"]</code></p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<input type="hidden" name="action" value="gudt_save">
					<input type="hidden" name="gudt_slug" value="<?php echo esc_attr( $slug ); ?>">
					<?php wp_nonce_field( 'gudt_save' ); ?>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">Published</th>
							<td><label><input type="checkbox" name="gudt_published" value="1" <?php checked( gudt_is_published( $slug ) ); ?>> Show this dashboard on the website (its page and shortcode button)</label></td>
						</tr>
						<tr>
							<th scope="row"><label for="gudt_link_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $d['register'] ); ?> location</label></th>
							<td>
								<input type="url" class="large-text" id="gudt_link_<?php echo esc_attr( $slug ); ?>" name="gudt_link" value="<?php echo esc_attr( $link ); ?>" placeholder="https://…sharepoint.com/:x:/g/personal/…">
								<p class="description">Share link to the .xlsx file (SharePoint / OneDrive: select the file &rarr; Share &rarr; <em>Anyone with the link can view</em> &rarr; Copy link), or any web address that downloads it. Leave empty to stop weekly updates for this dashboard.</p>
							</td>
						</tr>
					</table>
					<p>
						<button class="button" name="gudt_action" value="save">Save</button>
						<button class="button button-primary" name="gudt_action" value="update">Save and update now</button>
					</p>
					<details>
						<summary>Other options</summary>
						<p>Upload the spreadsheet by hand (if it cannot be shared by link):
							<input type="file" name="gudt_file" accept=".xlsx">
							<button class="button" name="gudt_action" value="upload">Upload and update</button></p>
						<?php if ( $live ) : ?>
							<p><button class="button" name="gudt_action" value="reset" onclick="return confirm('Show the version bundled with the plugin until the next update?');">Go back to the bundled version</button></p>
						<?php endif; ?>
					</details>
				</form>
			</div>
		<?php endforeach; ?>
	</div>
	<?php
}
