<?php
/**
 * Dashboard and authenticated document actions.
 *
 * @package DigiterSmartCloudLite
 */
defined( 'ABSPATH' ) || exit;

final class DGCloud_Lite_Desk {
	const SLUG = 'digiter-smart-cloud-lite';
	const SHOP = 'https://digiter.org/shop/?product=digiter-smart-cloud';

	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ) );
		add_action( 'admin_post_dgcloud_lite_change', array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_dgcloud_lite_download', array( __CLASS__, 'download' ) );
		add_shortcode( 'digiter_smart_cloud_lite', array( __CLASS__, 'launcher' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DGCLOUD_LITE_FILE ), array( __CLASS__, 'links' ) );
	}

	public static function menu() {
		add_menu_page( __( 'Digiter Smart Cloud Lite', 'digiter-smart-cloud-lite' ), __( 'Smart Cloud Lite', 'digiter-smart-cloud-lite' ), 'upload_files', self::SLUG, array( __CLASS__, 'render' ), 'dashicons-cloud' );
	}

	public static function styles( $hook ) {
		if ( 'toplevel_page_' . self::SLUG === $hook ) {
			wp_enqueue_style( 'dgcloud-lite-desk', plugins_url( 'assets/desk.css', DGCLOUD_LITE_FILE ), array(), '1.0.2' );
		}
	}

	private static function url( $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	public static function launcher() {
		// Only a generic link is rendered on public or cached pages.
		return '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open my Smart Cloud workspace', 'digiter-smart-cloud-lite' ) . '</a>';
	}

	public static function links( $links ) {
		array_unshift( $links, self::launcher() );
		if ( current_user_can( 'manage_options' ) ) {
			$links[] = '<a href="' . esc_url( self::SHOP ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Digiter Shop', 'digiter-smart-cloud-lite' ) . '</a>';
		}
		return $links;
	}

	private static function require_access() {
		if ( ! DGCloud_Lite_Store::allowed() ) {
			wp_die( esc_html__( 'Your account needs permission to upload files to use this workspace.', 'digiter-smart-cloud-lite' ), '', array( 'response' => 403 ) );
		}
	}

	private static function input_file() {
		if ( ! isset( $_FILES['dgcloud_file']['tmp_name'], $_FILES['dgcloud_file']['name'], $_FILES['dgcloud_file']['error'] ) || UPLOAD_ERR_OK !== $_FILES['dgcloud_file']['error'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- The dispatcher checks the operation nonce before calling.
			return new WP_Error( 'upload', __( 'Select a file within the upload limit and try again.', 'digiter-smart-cloud-lite' ) );
		}
		// Use only PHP's genuine upload temporary file, never any client-supplied path.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.NonceVerification.Missing
		$tmp = $_FILES['dgcloud_file']['tmp_name'];
		if ( ! is_string( $tmp ) || ! is_uploaded_file( $tmp ) ) {
			return new WP_Error( 'upload', __( 'The uploaded file could not be verified.', 'digiter-smart-cloud-lite' ) );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in handle().
		$name = is_string( $_FILES['dgcloud_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['dgcloud_file']['name'] ) ) : '';
		$limit = DGCloud_Lite_Store::limit();
		if ( filesize( $tmp ) > $limit ) {
			return new WP_Error( 'size', __( 'The file exceeds the workspace upload limit.', 'digiter-smart-cloud-lite' ) );
		}
		$bytes = file_get_contents( $tmp, false, null, 0, $limit + 1 );
		if ( false === $bytes ) {
			return new WP_Error( 'upload', __( 'The uploaded file could not be read.', 'digiter-smart-cloud-lite' ) );
		}
		return DGCloud_Lite_Store::create( $name, $bytes );
	}

	public static function handle() {
		self::require_access();
		if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
			wp_die( esc_html__( 'Submit this action from the workspace.', 'digiter-smart-cloud-lite' ), '', array( 'response' => 405 ) );
		}
		$op = isset( $_POST['dgcloud_op'] ) && is_string( $_POST['dgcloud_op'] ) ? sanitize_key( wp_unslash( $_POST['dgcloud_op'] ) ) : '';
		$id = isset( $_POST['dgcloud_id'] ) && is_scalar( $_POST['dgcloud_id'] ) ? absint( $_POST['dgcloud_id'] ) : 0;
		check_admin_referer( 'dgcloud_lite_' . $op . '_' . $id );
		if ( in_array( $op, array( 'note', 'edit' ), true ) && ( ! isset( $_POST['dgcloud_body'] ) || ! is_string( $_POST['dgcloud_body'] ) ) ) {
			wp_die( esc_html__( 'The document form was incomplete. Reopen it and try again.', 'digiter-smart-cloud-lite' ), '', array( 'response' => 400 ) );
		}
		$revision = isset( $_POST['dgcloud_revision'] ) && is_scalar( $_POST['dgcloud_revision'] ) ? absint( $_POST['dgcloud_revision'] ) : 0;
		$name = isset( $_POST['dgcloud_name'] ) && is_string( $_POST['dgcloud_name'] ) ? sanitize_file_name( wp_unslash( $_POST['dgcloud_name'] ) ) : '';
		// Text documents keep their original printable text, including angle brackets. Store validates UTF-8, control characters and size; the editor escapes the value as textarea content.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$body = isset( $_POST['dgcloud_body'] ) && is_string( $_POST['dgcloud_body'] ) ? wp_unslash( $_POST['dgcloud_body'] ) : '';
		switch ( $op ) {
			case 'upload':
				$result = self::input_file();
				break;
			case 'note':
				if ( '' !== $name && ! str_ends_with( strtolower( $name ), '.txt' ) ) {
					$name .= '.txt';
				}
				$result = DGCloud_Lite_Store::create( $name, $body );
				break;
			case 'purge':
				if ( ! isset( $_POST['dgcloud_confirm'] ) || 'yes' !== $_POST['dgcloud_confirm'] ) {
					wp_die( esc_html__( 'Confirm permanent deletion in Trash first.', 'digiter-smart-cloud-lite' ), '', array( 'response' => 400 ) );
				}
				$result = DGCloud_Lite_Store::change( $op, $id, $revision );
				break;
			default:
				$result = DGCloud_Lite_Store::change( $op, $id, $revision, $name, $body );
		}
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 'conflict' === $result->get_error_code() ? 409 : 400, 'back_link' => true ) );
		}
		wp_safe_redirect( self::url( array( 'dgcloud_view' => 'purge' === $op ? 'trash' : 'files', 'dgcloud_done' => $op ) ), 303 );
		exit;
	}

	public static function download() {
		self::require_access();
		$id = isset( $_GET['dgcloud_id'] ) && is_scalar( $_GET['dgcloud_id'] ) ? absint( $_GET['dgcloud_id'] ) : 0;
		check_admin_referer( 'dgcloud_lite_download_' . $id );
		$file = DGCloud_Lite_Store::document( $id );
		if ( ! $file ) {
			wp_die( esc_html__( 'This file is unavailable.', 'digiter-smart-cloud-lite' ), '', array( 'response' => 404 ) );
		}
		nocache_headers();
		header( 'X-Content-Type-Options: nosniff' );
		header( "Content-Security-Policy: sandbox; default-src 'none'" );
		header( 'Content-Type: application/octet-stream' );
		header( "Content-Disposition: attachment; filename=\"document." . sanitize_key( pathinfo( $file->filename, PATHINFO_EXTENSION ) ) . "\"; filename*=UTF-8''" . rawurlencode( $file->filename ) );
		header( 'Content-Length: ' . strlen( $file->file_body ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Authenticated binary attachment, never embedded as HTML.
		echo $file->file_body;
		exit;
	}

	private static function fields( $op, $file = null ) {
		$id = $file ? (int) $file->id : 0;
		?>
		<input type="hidden" name="action" value="dgcloud_lite_change">
		<input type="hidden" name="dgcloud_op" value="<?php echo esc_attr( $op ); ?>">
		<input type="hidden" name="dgcloud_id" value="<?php echo esc_attr( $id ); ?>">
		<?php if ( $file ) : ?>
			<input type="hidden" name="dgcloud_revision" value="<?php echo esc_attr( $file->revision ); ?>">
		<?php endif; ?>
		<?php wp_nonce_field( 'dgcloud_lite_' . $op . '_' . $id, '_wpnonce', false ); ?>
		<?php
	}

	private static function actions( $file, $trash ) {
		$post = admin_url( 'admin-post.php' );
		if ( $trash ) {
			?>
			<form method="post" action="<?php echo esc_url( $post ); ?>"><?php self::fields( 'restore', $file ); ?><button class="button"><?php esc_html_e( 'Restore', 'digiter-smart-cloud-lite' ); ?></button></form>
			<details><summary><?php esc_html_e( 'Delete permanently', 'digiter-smart-cloud-lite' ); ?></summary><form method="post" action="<?php echo esc_url( $post ); ?>"><?php self::fields( 'purge', $file ); ?>
				<label><input type="checkbox" name="dgcloud_confirm" value="yes" required> <?php esc_html_e( 'Permanently delete this file', 'digiter-smart-cloud-lite' ); ?></label>
				<button class="button"><?php esc_html_e( 'Confirm deletion', 'digiter-smart-cloud-lite' ); ?></button></form></details>
			<?php
			return;
		}
		$download = wp_nonce_url( add_query_arg( array( 'action' => 'dgcloud_lite_download', 'dgcloud_id' => $file->id ), $post ), 'dgcloud_lite_download_' . $file->id );
		?>
		<a class="button" href="<?php echo esc_url( $download ); ?>"><?php esc_html_e( 'Download', 'digiter-smart-cloud-lite' ); ?></a>
		<?php if ( 'txt' === strtolower( pathinfo( $file->filename, PATHINFO_EXTENSION ) ) ) : ?>
			<a class="button" href="<?php echo esc_url( self::url( array( 'dgcloud_edit' => $file->id ) ) ); ?>"><?php esc_html_e( 'Edit text', 'digiter-smart-cloud-lite' ); ?></a>
		<?php endif; ?>
		<details><summary><?php esc_html_e( 'Rename', 'digiter-smart-cloud-lite' ); ?></summary><form method="post" action="<?php echo esc_url( $post ); ?>"><?php self::fields( 'rename', $file ); ?>
			<label><?php esc_html_e( 'File name including extension', 'digiter-smart-cloud-lite' ); ?><input name="dgcloud_name" value="<?php echo esc_attr( $file->filename ); ?>" required maxlength="180"></label><button class="button"><?php esc_html_e( 'Save name', 'digiter-smart-cloud-lite' ); ?></button></form></details>
		<form method="post" action="<?php echo esc_url( $post ); ?>"><?php self::fields( 'trash', $file ); ?><button class="button-link"><?php esc_html_e( 'Move to Trash', 'digiter-smart-cloud-lite' ); ?></button></form>
		<?php
	}

	public static function render() {
		self::require_access();
		// Read-only view selection on an authenticated WP admin screen. Mutations are separate nonce-protected POST handlers.
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$trash = isset( $_GET['dgcloud_view'] ) && 'trash' === $_GET['dgcloud_view'];
		$page = isset( $_GET['dgcloud_pg'] ) && is_scalar( $_GET['dgcloud_pg'] ) ? max( 1, min( 100000000, absint( $_GET['dgcloud_pg'] ) ) ) : 1;
		$search = isset( $_GET['dgcloud_find'] ) && is_string( $_GET['dgcloud_find'] ) ? sanitize_text_field( wp_unslash( $_GET['dgcloud_find'] ) ) : '';
		$edit = isset( $_GET['dgcloud_edit'] ) && is_scalar( $_GET['dgcloud_edit'] ) ? absint( $_GET['dgcloud_edit'] ) : 0;
		$done = isset( $_GET['dgcloud_done'] ) && is_string( $_GET['dgcloud_done'] ) ? sanitize_key( wp_unslash( $_GET['dgcloud_done'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		$files = DGCloud_Lite_Store::listing( $trash, $page, $search );
		$post = admin_url( 'admin-post.php' );
		require __DIR__ . '/../views/workspace.php';
	}
}

