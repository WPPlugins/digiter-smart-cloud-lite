<?php
/**
 * Smart Cloud workspace. Included by DGCloud_Lite_Desk after its access check.
 *
 * @package DigiterSmartCloudLite
 */
defined( 'ABSPATH' ) || exit;
?>
<div class="wrap dgcloud-desk">
	<header class="dgcloud-hero">
		<div><span class="dgcloud-brand">DIGITER.ORG</span><h1><?php esc_html_e( 'Smart Cloud Lite', 'digiter-smart-cloud-lite' ); ?></h1>
		<p><?php esc_html_e( 'Your personal document workspace', 'digiter-smart-cloud-lite' ); ?></p></div>
		<img src="<?php echo esc_url( plugins_url( 'assets/cloud-icon.webp', DGCLOUD_LITE_FILE ) ); ?>" width="68" height="68" alt="">
	</header>
	<?php if ( in_array( $done, array( 'note', 'upload', 'edit', 'rename', 'trash', 'purge', 'restore' ), true ) ) : ?>
		<div class="notice notice-success inline"><p><?php esc_html_e( 'Workspace updated.', 'digiter-smart-cloud-lite' ); ?></p></div>
	<?php endif; ?>
	<?php if ( $edit ) : ?>
		<?php $dgcloud_lite_document = DGCloud_Lite_Store::document( $edit ); ?>
		<section class="dgcloud-card dgcloud-editor">
		<?php if ( $dgcloud_lite_document && 'txt' === strtolower( pathinfo( $dgcloud_lite_document->filename, PATHINFO_EXTENSION ) ) ) : ?>
			<h2><?php esc_html_e( 'Edit text document', 'digiter-smart-cloud-lite' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $post ); ?>">
				<?php $dgcloud_lite_document->id = $edit; self::fields( 'edit', $dgcloud_lite_document ); ?>
				<label><?php esc_html_e( 'File name', 'digiter-smart-cloud-lite' ); ?><input type="text" name="dgcloud_name" value="<?php echo esc_attr( $dgcloud_lite_document->filename ); ?>" maxlength="180" required></label>
				<label><?php esc_html_e( 'Document text', 'digiter-smart-cloud-lite' ); ?><textarea name="dgcloud_body" rows="12"><?php echo esc_textarea( $dgcloud_lite_document->file_body ); ?></textarea></label>
				<button class="button button-primary"><?php esc_html_e( 'Save document', 'digiter-smart-cloud-lite' ); ?></button>
				<a class="button" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Cancel', 'digiter-smart-cloud-lite' ); ?></a>
			</form>
		<?php else : ?>
			<p><?php esc_html_e( 'This text document is unavailable.', 'digiter-smart-cloud-lite' ); ?></p>
		<?php endif; ?>
		</section>
	<?php endif; ?>
	<div class="dgcloud-layout">
		<main class="dgcloud-card">
			<nav class="dgcloud-tabs" aria-label="<?php esc_attr_e( 'Document folders', 'digiter-smart-cloud-lite' ); ?>">
			<a <?php if ( ! $trash ) { echo 'aria-current="page"'; } ?> href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'My files', 'digiter-smart-cloud-lite' ); ?></a>
			<a <?php if ( $trash ) { echo 'aria-current="page"'; } ?> href="<?php echo esc_url( self::url( array( 'dgcloud_view' => 'trash' ) ) ); ?>"><?php esc_html_e( 'Trash', 'digiter-smart-cloud-lite' ); ?></a>
			</nav>
			<form class="dgcloud-search" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="digiter-smart-cloud-lite">
				<input type="hidden" name="dgcloud_view" value="<?php echo $trash ? 'trash' : 'files'; ?>">
				<input aria-label="<?php esc_attr_e( 'Search file names', 'digiter-smart-cloud-lite' ); ?>" placeholder="<?php esc_attr_e( 'Search file names', 'digiter-smart-cloud-lite' ); ?>" type="search" name="dgcloud_find" value="<?php echo esc_attr( $search ); ?>">
				<button class="button"><?php esc_html_e( 'Search', 'digiter-smart-cloud-lite' ); ?></button>
			</form>
			<?php if ( is_wp_error( $files ) ) : ?>
				<p role="alert"><?php echo esc_html( $files->get_error_message() ); ?></p>
			<?php elseif ( ! $files ) : ?>
				<p class="dgcloud-empty"><?php echo $trash ? esc_html__( 'Trash is empty for this view.', 'digiter-smart-cloud-lite' ) : esc_html__( 'No files in this view. Upload a document, create a note or adjust your search.', 'digiter-smart-cloud-lite' ); ?></p>
			<?php else : ?>
				<ul class="dgcloud-files">
				<?php foreach ( array_slice( $files, 0, 20 ) as $dgcloud_lite_file ) : ?>
					<li><div class="dgcloud-file-heading"><span class="dgcloud-type"><?php echo esc_html( strtoupper( pathinfo( $dgcloud_lite_file->filename, PATHINFO_EXTENSION ) ) ); ?></span>
					<div><strong><?php echo esc_html( $dgcloud_lite_file->filename ); ?></strong>
					<small><?php echo esc_html( size_format( (int) $dgcloud_lite_file->file_size ) . ' · ' . get_date_from_gmt( $dgcloud_lite_file->modified, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></small></div></div>
					<div class="dgcloud-actions"><?php self::actions( $dgcloud_lite_file, $trash ); ?></div></li>
				<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php $dgcloud_lite_paging = array( 'dgcloud_view' => $trash ? 'trash' : 'files', 'dgcloud_find' => $search ); ?>
			<?php if ( $page > 1 ) : ?>
				<a class="button" href="<?php echo esc_url( self::url( array_merge( $dgcloud_lite_paging, array( 'dgcloud_pg' => $page - 1 ) ) ) ); ?>"><?php esc_html_e( 'Previous page', 'digiter-smart-cloud-lite' ); ?></a>
			<?php endif; ?>
			<?php if ( is_array( $files ) && count( $files ) > 20 ) : ?>
				<a class="button" href="<?php echo esc_url( self::url( array_merge( $dgcloud_lite_paging, array( 'dgcloud_pg' => $page + 1 ) ) ) ); ?>"><?php esc_html_e( 'Next page', 'digiter-smart-cloud-lite' ); ?></a>
			<?php endif; ?>
		</main>
		<aside>
			<section class="dgcloud-card"><h2><?php esc_html_e( 'Upload a document', 'digiter-smart-cloud-lite' ); ?></h2>
			<p><?php printf( /* translators: %s: effective per-file limit. */ esc_html__( 'TXT, PDF, PNG or JPEG. Up to %s per file.', 'digiter-smart-cloud-lite' ), esc_html( size_format( DGCloud_Lite_Store::limit() ) ) ); ?></p>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( $post ); ?>"><?php self::fields( 'upload' ); ?>
			<label><?php esc_html_e( 'Choose a file', 'digiter-smart-cloud-lite' ); ?><input type="file" name="dgcloud_file" accept=".txt,.pdf,.png,.jpg,.jpeg" required></label>
			<button class="button button-primary"><?php esc_html_e( 'Upload file', 'digiter-smart-cloud-lite' ); ?></button></form></section>
			<section class="dgcloud-card"><h2><?php esc_html_e( 'New text note', 'digiter-smart-cloud-lite' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $post ); ?>"><?php self::fields( 'note' ); ?>
			<label><?php esc_html_e( 'File name', 'digiter-smart-cloud-lite' ); ?><input name="dgcloud_name" placeholder="notes.txt" maxlength="176" required></label>
			<label><?php esc_html_e( 'Note text', 'digiter-smart-cloud-lite' ); ?><textarea name="dgcloud_body" rows="3"></textarea></label>
			<button class="button"><?php esc_html_e( 'Create note', 'digiter-smart-cloud-lite' ); ?></button></form></section>
		</aside>
	</div>
	<footer class="dgcloud-card dgcloud-help">
		<h2><?php esc_html_e( 'Your workspace', 'digiter-smart-cloud-lite' ); ?></h2>
		<p><?php esc_html_e( 'Your documents are stored in this site’s database. Trash keeps a file until you restore or permanently delete it. Download important documents before uninstalling.', 'digiter-smart-cloud-lite' ); ?></p>
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<details id="dgcloud-versions">
				<summary><?php esc_html_e( 'Compare Lite and Full', 'digiter-smart-cloud-lite' ); ?></summary>
				<p><strong><?php esc_html_e( 'Lite (free)', 'digiter-smart-cloud-lite' ); ?></strong><br>
					<?php esc_html_e( 'Each user with upload permission gets a document workspace for TXT, PDF, PNG and JPEG files. The default limit is 1 MiB per file, subject to site limits. Lite has no customer billing.', 'digiter-smart-cloud-lite' ); ?></p>
				<p><strong><?php esc_html_e( 'Full desktop', 'digiter-smart-cloud-lite' ); ?></strong><br>
					<?php esc_html_e( 'Authorized users get private desktops with folders, previews, Writer, Calendar and Mail for existing email accounts.', 'digiter-smart-cloud-lite' ); ?></p>
				<p><strong><?php esc_html_e( 'Lifetime — self-hosted plugin', 'digiter-smart-cloud-lite' ); ?></strong><br>
					<?php esc_html_e( 'Run Full on one licensed WordPress domain using your own storage. Set user quotas and grant free access. This license does not include the hosted desktop on digiter.org.', 'digiter-smart-cloud-lite' ); ?></p>
				<p><strong><?php esc_html_e( 'Monthly — hosted desktop', 'digiter-smart-cloud-lite' ); ?></strong><br>
					<?php esc_html_e( 'Sign in on digiter.org while your subscription is active. Monthly includes no plugin ZIP or license key.', 'digiter-smart-cloud-lite' ); ?></p>
				<h3><?php esc_html_e( 'Selling subscriptions to your own cloud service', 'digiter-smart-cloud-lite' ); ?></h3>
				<p><?php esc_html_e( 'This requires self-hosted Full 2.10.0 or later. Confirm the available version before buying. On your licensed domain, connect your own PayPal Business account, choose monthly or annual billing, set a price and define the storage allowance. You receive customer payments directly.', 'digiter-smart-cloud-lite' ); ?></p>
				<p><?php esc_html_e( 'The site owner can offer free and paid accounts on the same self-hosted installation. Grant free access and set individual quotas for some users while others pay for a subscription.', 'digiter-smart-cloud-lite' ); ?></p>
				<p><?php esc_html_e( 'Your customers pay for access to your service. You may not resell the plugin or license key. Operator billing is disabled on digiter.org, which uses Digiter Shop.', 'digiter-smart-cloud-lite' ); ?></p>
				<h3><?php esc_html_e( 'Moving your documents', 'digiter-smart-cloud-lite' ); ?></h3>
				<p><?php esc_html_e( 'Back up the site. Each user should restore any documents needed from Trash and download the files they want to keep. Uninstalling Lite deletes every user’s Lite files.', 'digiter-smart-cloud-lite' ); ?></p>
				<p><?php esc_html_e( 'Review plan terms in Digiter Shop. For Lifetime, install the Full ZIP from your order through Plugins > Add New > Upload Plugin and activate the license. For Monthly, open your hosted desktop. The editions use separate storage, so upload your copies manually.', 'digiter-smart-cloud-lite' ); ?></p>
				<p>
					<a class="button" href="<?php echo esc_url( 'https://digiter.org/demo/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Full demo simulation', 'digiter-smart-cloud-lite' ); ?></a>
					<a class="button" href="<?php echo esc_url( 'https://digiter.org/digiter-shop-documentation/digiter-smart-cloud/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Full documentation', 'digiter-smart-cloud-lite' ); ?></a>
					<a class="button" href="<?php echo esc_url( self::SHOP ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Digiter Shop', 'digiter-smart-cloud-lite' ); ?></a>
				</p>
			</details>
		<?php endif; ?>
	</footer>
</div>

