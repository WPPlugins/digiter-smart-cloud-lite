<?php
/**
 * Private document storage for the current WordPress account.
 *
 * @package DigiterSmartCloudLite
 */
defined( 'ABSPATH' ) || exit;

final class DGCloud_Lite_Store {
	const TYPES = array(
		'txt' => 'text/plain',
		'pdf' => 'application/pdf',
		'png' => 'image/png',
		'jpg' => 'image/jpeg',
		'jpeg' => 'image/jpeg',
	);

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'dgcloud_lite_files';
	}

	public static function install() {
		global $wpdb;
		if ( is_multisite() ) {
			wp_die( esc_html__( 'Smart Cloud Lite requires a single-site WordPress installation.', 'digiter-smart-cloud-lite' ) );
		}
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = self::table();
		$collation = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE $table (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			owner_id bigint(20) unsigned NOT NULL,
			filename varchar(180) NOT NULL,
			file_size int unsigned NOT NULL,
			file_body mediumblob NOT NULL,
			trashed tinyint unsigned NOT NULL DEFAULT 0,
			revision bigint(20) unsigned NOT NULL DEFAULT 1,
			modified datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY owner_listing (owner_id,trashed,id)
		) $collation;" );
		// Verify the private table before reporting successful activation.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );
		if ( $found !== $table ) {
			wp_die( esc_html__( 'WordPress could not create the document table. Check database permissions and activate the plugin again.', 'digiter-smart-cloud-lite' ) );
		}
	}

	/** Fresh per-request limits protect PHP and MySQL while allowing hosts to tune the desk. */
	public static function limit() {
		global $wpdb;
		static $packet_limit = null;
		if ( null === $packet_limit ) {
			// Document writes use hexadecimal SQL parameters. Reserve room for the statement.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$packet = (int) $wpdb->get_var( 'SELECT @@max_allowed_packet' );
			$packet_limit = max( 0, intdiv( $packet - 65536, 2 ) );
		}
		$requested = (int) apply_filters( 'dgcloud_lite_max_file_bytes', MB_IN_BYTES );
		return max( 0, min( $requested, wp_max_upload_size(), $packet_limit, 16777215 ) );
	}

	public static function valid_name( $name ) {
		if ( ! is_string( $name ) || ! preg_match( '//u', $name ) || preg_match( '~[/\\\\\x00-\x1f\x7f]~', $name ) || str_starts_with( trim( $name ), '.' ) ) {
			return '';
		}
		$name = sanitize_file_name( $name );
		$extension = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( empty( self::TYPES[ $extension ] ) || preg_match_all( '/./us', $name ) > 180 || '' === pathinfo( $name, PATHINFO_FILENAME ) ) {
			return '';
		}
		return $name;
	}

	private static function invalid() {
		return new WP_Error( 'invalid', __( 'Choose a supported file with a valid name and content.', 'digiter-smart-cloud-lite' ) );
	}

	public static function allowed() {
		return is_user_logged_in() && current_user_can( 'upload_files' );
	}

	public static function create( $name, $bytes ) {
		global $wpdb;
		$name = self::valid_name( $name );
		if ( ! self::allowed() || '' === $name || ! is_string( $bytes ) ) {
			return self::invalid();
		}
		if ( strlen( $bytes ) > self::limit() ) {
			return new WP_Error( 'size', __( 'The file exceeds the workspace upload limit.', 'digiter-smart-cloud-lite' ) );
		}
		$extension = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$type = wp_check_filetype( $name, get_allowed_mime_types() );
		if ( self::TYPES[ $extension ] !== $type['type'] ) {
			return self::invalid();
		}
		if ( 'txt' === $extension && ( ! preg_match( '//u', $bytes ) || preg_match( '/[\x00-\x08\x0b\x0c\x0e-\x1f]/', $bytes ) ) ) {
			return self::invalid();
		}
		if ( 'pdf' === $extension && ( ! str_starts_with( $bytes, '%PDF-' ) || ! str_contains( substr( $bytes, -1024 ), '%%EOF' ) ) ) {
			return self::invalid();
		}
		if ( in_array( $extension, array( 'png', 'jpg', 'jpeg' ), true ) ) {
			// Malformed input is an expected validation failure, not a user-visible warning.
			$image = @getimagesizefromstring( $bytes ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( ! $image || self::TYPES[ $extension ] !== $image['mime'] ) {
				return self::invalid();
			}
		}
		// Bound hex data preserves exact bytes independently of the connection character set.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->query( $wpdb->prepare( 'INSERT INTO %i (owner_id,filename,file_size,file_body,modified) VALUES (%d,%s,%d,UNHEX(%s),%s)', self::table(), get_current_user_id(), $name, strlen( $bytes ), bin2hex( $bytes ), current_time( 'mysql', true ) ) );
		if ( 1 !== $inserted ) {
			return new WP_Error( 'storage', __( 'The document could not be saved. Check the database and retry.', 'digiter-smart-cloud-lite' ) );
		}
		return (int) $wpdb->insert_id;
	}

	public static function listing( $trash, $page, $search ) {
		global $wpdb;
		$owner = get_current_user_id();
		$like  = '%' . $wpdb->esc_like( $search ) . '%';
		// Isolated custom table, owner-scoped reads must reflect concurrent uploads and trash changes.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id,filename,file_size,modified,revision FROM %i WHERE owner_id=%d AND trashed=%d AND filename LIKE %s ORDER BY id DESC LIMIT 21 OFFSET %d', self::table(), $owner, (int) $trash, $like, ( $page - 1 ) * 20 ) );
		if ( $wpdb->last_error ) {
			return new WP_Error( 'storage', __( 'The workspace could not be read.', 'digiter-smart-cloud-lite' ) );
		}
		return $rows;
	}

	/** Payloads are never selected for the listing or from another account or Trash. */
	public static function document( $id ) {
		global $wpdb;
		if ( ! self::allowed() ) {
			return null;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( 'SELECT filename,file_body,file_size,revision FROM %i WHERE id=%d AND owner_id=%d AND trashed=0', self::table(), $id, get_current_user_id() ) );
	}

	public static function change( $action, $id, $revision, $name = '', $body = '' ) {
		global $wpdb;
		if ( ! self::allowed() || $id < 1 || $revision < 1 ) {
			return self::invalid();
		}
		$owner = get_current_user_id();
		$now   = current_time( 'mysql', true );
		// Every write includes ownership, state and revision in the same atomic statement.
		switch ( $action ) {
			case 'rename':
			case 'edit':
				$old = self::document( $id );
				$name = self::valid_name( $name );
				if ( ! $old || ! $name || strtolower( pathinfo( $old->filename, PATHINFO_EXTENSION ) ) !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
					return self::invalid();
				}
				if ( 'edit' === $action ) {
					if ( 'txt' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) || strlen( $body ) > self::limit() || ! preg_match( '//u', $body ) || preg_match( '/[\x00-\x08\x0b\x0c\x0e-\x1f]/', $body ) ) {
						return self::invalid();
					}
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET filename=%s,file_size=%d,file_body=UNHEX(%s),modified=%s,revision=revision+1 WHERE id=%d AND owner_id=%d AND trashed=0 AND revision=%d', self::table(), $name, strlen( $body ), bin2hex( $body ), $now, $id, $owner, $revision ) );
				} else {
					// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$result = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET filename=%s,modified=%s,revision=revision+1 WHERE id=%d AND owner_id=%d AND trashed=0 AND revision=%d', self::table(), $name, $now, $id, $owner, $revision ) );
				}
				break;
			case 'trash':
			case 'restore':
				$from = (int) ( 'restore' === $action );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$result = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET trashed=%d,modified=%s,revision=revision+1 WHERE id=%d AND owner_id=%d AND trashed=%d AND revision=%d', self::table(), 1 - $from, $now, $id, $owner, $from, $revision ) );
				break;
			case 'purge':
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$result = $wpdb->delete( self::table(), array( 'id' => $id, 'owner_id' => $owner, 'revision' => $revision, 'trashed' => 1 ), array( '%d', '%d', '%d', '%d' ) );
				break;
			default:
				return self::invalid();
		}
		if ( 1 !== $result ) {
			return new WP_Error( 'conflict', __( 'The file changed or is unavailable. Reopen the workspace and try again.', 'digiter-smart-cloud-lite' ) );
		}
		return true;
	}

	public static function erase_user( $user_id ) {
		global $wpdb;
		// Personal files belong to the deleted account, independently of post reassignment.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( self::table(), array( 'owner_id' => $user_id ), array( '%d' ) );
	}
}

