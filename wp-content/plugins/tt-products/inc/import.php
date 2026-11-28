<?php
/**
 * CSV import tool: Products → Import.
 *
 * Columns: title, category_slug, stock_status, specs, image_filename,
 * description (optional — saved as the product's full description).
 * Pictures are matched by file name against images already in the Media
 * Library and set as the featured image. Rows whose title already exists
 * are skipped. Rows are processed 10 at a time, one admin-ajax request per
 * batch, so free hosts with short script time limits never time out: a
 * progress bar tracks the run and a final report lists what was created,
 * skipped and left without a picture.
 *
 * The screen is admin-only and every handler verifies a nonce. It also
 * ships a downloadable 5-row sample CSV, a plain-English help panel in
 * English and Urdu, and a "Delete all demo products" button that only
 * removes posts flagged _tt_demo.
 *
 * @package TT_Products
 */

/**
 * Rows processed per request (small on purpose: free hosting).
 */
define( 'TT_IMPORT_BATCH', 10 );

/**
 * Option holding the running import state.
 */
define( 'TT_IMPORT_STATE_OPTION', 'tt_import_state' );

/**
 * Option holding the last finished import summary.
 */
define( 'TT_IMPORT_SUMMARY_OPTION', 'tt_import_summary' );

/**
 * Keep at most this many problem rows in memory (a big file must not
 * grow the option forever).
 */
define( 'TT_IMPORT_MAX_ERRORS', 100 );

/* ---------------------------------------------------------------------------
 * Admin menu + screen
 * ------------------------------------------------------------------------ */

/**
 * Add the Import screen under Products.
 */
function tt_products_import_menu() {
	add_submenu_page(
		'edit.php?post_type=product',
		__( 'Import', 'tt-products' ),
		__( 'Import', 'tt-products' ),
		'manage_options',
		'tt-product-import',
		'tt_products_render_import_page'
	);
}
add_action( 'admin_menu', 'tt_products_import_menu' );

/**
 * Enqueue the batch script on the Import screen only.
 *
 * @param string $hook Current admin page hook.
 */
function tt_products_import_admin_assets( $hook ) {
	if ( false === strpos( (string) $hook, 'tt-product-import' ) ) {
		return;
	}

	wp_enqueue_script(
		'tt-product-import',
		TT_PRODUCTS_URL . 'assets/import.js',
		array(),
		TT_PRODUCTS_VERSION,
		true
	);

	wp_localize_script(
		'tt-product-import',
		'ttImport',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'tt_import_batch' ),
			'batch'   => TT_IMPORT_BATCH,
			'i18n'    => array(
				'counts'   => __( 'Processed {done} of {total} rows ({percent}%).', 'tt-products' ),
				'finished' => __( 'Import finished — opening the report…', 'tt-products' ),
				'failed'   => __( 'The import stopped. Reload the page and press “Continue manually” to keep going.', 'tt-products' ),
				'network'  => __( 'The connection was lost. Press “Continue manually” below to keep going.', 'tt-products' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'tt_products_import_admin_assets' );

/**
 * The Import screen: help, sample CSV, upload form, running progress,
 * final summary and the demo-product cleanup button.
 */
function tt_products_render_import_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$state   = get_option( TT_IMPORT_STATE_OPTION, null );
	$summary = get_option( TT_IMPORT_SUMMARY_OPTION, null );
	$status  = isset( $_GET['tt_status'] ) ? sanitize_key( wp_unslash( $_GET['tt_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$error   = isset( $_GET['tt_error'] ) ? sanitize_text_field( wp_unslash( $_GET['tt_error'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$message = isset( $_GET['tt_msg'] ) ? sanitize_text_field( wp_unslash( $_GET['tt_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.

	$running = is_array( $state ) && ! empty( $state['file'] );
	?>
	<style>
		.tt-import-help { display: grid; gap: 1rem; max-width: 980px; }
		@media (min-width: 960px) { .tt-import-help { grid-template-columns: 1fr 1fr; } }
		.tt-import-help section { background: #fff; border: 1px solid #dcdcde; border-radius: 6px; padding: 1rem 1.25rem; }
		.tt-import-help h3 { margin-top: 0; }
		.tt-import-help ul, .tt-import-help ol { list-style: disc; padding-inline-start: 1.25rem; }
		.tt-import-help li { margin-bottom: .35rem; }
		.tt-import-help__ur { font-family: "Noto Nastaliq Urdu", "Jameel Noori Nastaleeq", "Nastaleeq", serif; font-size: 1.05rem; line-height: 2.2; text-align: right; }
		.tt-import-bar { max-width: 560px; background: #eef1f6; border-radius: 999px; height: 18px; overflow: hidden; }
		.tt-import-bar__fill { height: 100%; width: 0; background: #1167d8; border-radius: 999px; transition: width .3s ease; }
		.tt-import-error { max-width: 560px; color: #b91c1c; font-weight: 600; }
		.tt-import-fallback { max-width: 560px; margin-top: 1rem; }
	</style>

	<div class="wrap">
		<h1><?php esc_html_e( 'Import products from a CSV file', 'tt-products' ); ?></h1>

		<?php if ( '' !== $error ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
		<?php endif; ?>

		<?php if ( '' !== $message ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $message ); ?></p></div>
		<?php endif; ?>

		<?php if ( ! $running && 'done' === $status && is_array( $summary ) ) : ?>
			<div class="notice notice-success"><p>
				<?php esc_html_e( 'Import finished.', 'tt-products' ); ?>
			</p></div>
			<?php tt_products_import_summary_html( $summary ); ?>
			<p>
				<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>">
					<?php esc_html_e( 'View products', 'tt-products' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tt_import_dismiss' ), 'tt_import_dismiss' ) ); ?>">
					<?php esc_html_e( 'Dismiss this summary', 'tt-products' ); ?>
				</a>
			</p>
		<?php endif; ?>

		<?php if ( 'cancelled' === $status ) : ?>
			<div class="notice notice-info"><p><?php esc_html_e( 'The import was cancelled. Nothing else will be added.', 'tt-products' ); ?></p></div>
		<?php endif; ?>

		<?php if ( $running ) : ?>
			<div class="notice notice-info"><p>
				<?php esc_html_e( 'The import is running — the next batch of 10 rows is sent automatically. Keep this page open.', 'tt-products' ); ?>
			</p></div>
			<?php tt_products_import_progress_html( $state ); ?>
		<?php endif; ?>

		<?php tt_products_import_help_html(); ?>

		<?php if ( ! $running ) : ?>
			<h2><?php esc_html_e( '1. Download the sample CSV', 'tt-products' ); ?></h2>
			<p>
				<?php esc_html_e( 'Save the sample file, replace the example rows with your own products, then upload it here. One row = one product.', 'tt-products' ); ?>
				<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tt_import_sample' ), 'tt_import_sample' ) ); ?>">
					<strong><?php esc_html_e( 'Download the sample CSV (5 example rows)', 'tt-products' ); ?></strong>
				</a>
			</p>

			<table class="widefat striped" style="max-width:820px">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Column', 'tt-products' ); ?></th>
						<th><?php esc_html_e( 'Required', 'tt-products' ); ?></th>
						<th><?php esc_html_e( 'What to put in it', 'tt-products' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr><td><code>title</code></td><td><?php esc_html_e( 'Yes', 'tt-products' ); ?></td><td><?php esc_html_e( 'Product name. Rows with a name that already exists are skipped.', 'tt-products' ); ?></td></tr>
					<tr><td><code>category_slug</code></td><td><?php esc_html_e( 'No', 'tt-products' ); ?></td><td><?php esc_html_e( 'Category slug, e.g. geyser-spare-parts. Created if it does not exist yet.', 'tt-products' ); ?></td></tr>
					<tr><td><code>stock_status</code></td><td><?php esc_html_e( 'No', 'tt-products' ); ?></td><td><?php esc_html_e( 'in stock / on order / backorder / out of stock.', 'tt-products' ); ?></td></tr>
					<tr><td><code>specs</code></td><td><?php esc_html_e( 'No', 'tt-products' ); ?></td><td><?php esc_html_e( 'One specification per line, separated with the | character (e.g. Voltage: 220V|Warranty: 3 months).', 'tt-products' ); ?></td></tr>
					<tr><td><code>image_filename</code></td><td><?php esc_html_e( 'No', 'tt-products' ); ?></td><td><?php esc_html_e( 'File name of a picture that is already in the Media Library (e.g. fan-motor.jpg).', 'tt-products' ); ?></td></tr>
					<tr><td><code>description</code></td><td><?php esc_html_e( 'No', 'tt-products' ); ?></td><td><?php esc_html_e( 'Full product description in plain English. Line breaks become paragraphs (e.g. Fits selected 1.5 ton split AC units. ...).', 'tt-products' ); ?></td></tr>
				</tbody>
			</table>

			<h2><?php esc_html_e( '2. Choose the file', 'tt-products' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="tt_import_upload">
				<?php wp_nonce_field( 'tt_import_upload' ); ?>
				<p>
					<input type="file" name="tt_csv" accept=".csv,text/csv" required>
				</p>
				<?php submit_button( __( 'Upload and start importing', 'tt-products' ), 'primary', 'submit', false ); ?>
			</form>

			<p class="description">
				<?php esc_html_e( 'The file is imported in batches of 10 rows, so the import survives short script time limits on free hosting.', 'tt-products' ); ?>
			</p>

			<h2><?php esc_html_e( '3. Delete demo products', 'tt-products' ); ?></h2>
			<p>
				<?php esc_html_e( 'Removes only the sample products that carry the demo flag (created by Setup → Add demo products). Products you added yourself are never touched.', 'tt-products' ); ?>
			</p>
			<p lang="ur" dir="rtl" style="font-family:'Noto Nastaliq Urdu','Jameel Noori Nastaleeq',serif;line-height:2.2">
				یہ صرف ڈیمو مصنوعات کو حذف کرتا ہے؛ آپ کے اپنے مصنوعات برقرار رہتے ہیں۔
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
				onsubmit="return confirm('<?php echo esc_js( __( 'Delete every demo product? Your own products will not be affected.', 'tt-products' ) ); ?>');">
				<input type="hidden" name="action" value="tt_import_demo_delete">
				<?php wp_nonce_field( 'tt_import_demo_delete' ); ?>
				<?php submit_button( __( 'Delete all demo products', 'tt-products' ), 'delete submit-button-destructive', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Bilingual help panel: plain English on the left, Urdu on the right.
 */
function tt_products_import_help_html() {
	?>
	<h2><?php esc_html_e( 'How this import works', 'tt-products' ); ?></h2>
	<div class="tt-import-help">

		<section lang="en">
			<h3><?php esc_html_e( 'English', 'tt-products' ); ?></h3>
			<ol>
				<li><?php esc_html_e( 'Download the sample CSV below and fill it in with your products. One row = one product.', 'tt-products' ); ?></li>
				<li><?php esc_html_e( 'The first row must stay as it is: title, category_slug, stock_status, specs, image_filename, description.', 'tt-products' ); ?></li>
				<li><?php esc_html_e( 'Upload the file. The import then processes 10 rows at a time and the progress bar shows how far along it is — keep this page open.', 'tt-products' ); ?></li>
				<li><?php esc_html_e( 'When it finishes you get a report: how many products were created, how many rows were skipped because the name already existed, and which pictures could not be found.', 'tt-products' ); ?></li>
			</ol>
			<h4><?php esc_html_e( 'Good to know', 'tt-products' ); ?></h4>
			<ul>
				<li><?php esc_html_e( 'A picture must already be in the Media Library — the import only matches file names, it never uploads files.', 'tt-products' ); ?></li>
				<li><?php esc_html_e( 'If a picture is not found the product is still added, just without a picture, and the row is listed in the report.', 'tt-products' ); ?></li>
				<li><?php esc_html_e( 'If the name already exists the row is skipped, so you can safely run the same file twice.', 'tt-products' ); ?></li>
				<li><?php esc_html_e( 'The category slug is looked up as it is written; a slug that does not exist yet is created (e.g. geyser-spare-parts becomes “Geyser Spare Parts”).', 'tt-products' ); ?></li>
				<li><?php esc_html_e( 'Everything on this page is admin-only and protected by a security nonce.', 'tt-products' ); ?></li>
			</ul>
		</section>

		<section class="tt-import-help__ur" lang="ur" dir="rtl">
			<h3>اردو</h3>
			<ol>
				<li>نیچے دی گئی نمونہ فائل ڈاؤن لوڈ کریں اور اس میں اپنے مصنوعات لکھیں۔ ہر سطر ایک مصنوع ہے۔</li>
				<li>فائل کی پہلی سطر ویسی ہی رہنے دیں: title، category_slug، stock_status، specs، image_filename، description۔</li>
				<li>فائل اپلوڈ کریں۔ ایک بار میں 10 سطریں پروسیس ہوتی ہیں اور پیش رفت کی پٹی ظاہر کرتی ہے — صفحہ کھولا رکھیں۔</li>
				<li>اختتام پر رپورٹ ملتی ہے: کتنے مصنوعات بنے، کتنے نام پہلے سے موجود ہونے کی وجہ سے چھوڑے گئے، اور کن کی تصاویر نہیں ملیں۔</li>
			</ol>
			<h4>ضروری باتیں</h4>
			<ul>
				<li>تصویر پہلے سے میڈیا لائبرری میں ہونی چاہئیے — یہ ٹول صرف فائل کے نام ملاتا ہے، فائلیں اپلوڈ نہیں کرتا۔</li>
				<li>تصویر نہ ملنے پر بھی مصنوع شامل ہو جاتا ہے، بس تصویر کے بغیر، اور وہ سطر رپورٹ میں لکھی جاتی ہے۔</li>
				<li>نام پہلے سے موجود ہو تو سطر چھوڑ دی جاتی ہے؛ اس لیے وہی فائل دوبارہ چلانا محفوظ ہے۔</li>
				<li>زمرے کی slug ویسی ہی لکھیں؛ نہ موجود ہو تو نیا زمرہ بن جاتا ہے (مثلاً geyser-spare-parts = Geyser Spare Parts)۔</li>
				<li>یہ صفحہ صرف ایڈمن کے لیے ہے اور ہر قدم محفوظیت (nonce) سے گزرتا ہے۔</li>
			</ul>
		</section>

	</div>
	<?php
}

/**
 * Progress panel shown while batches are running.
 *
 * @param array $state Import state.
 */
function tt_products_import_progress_html( $state ) {
	$total     = max( 1, (int) $state['total'] );
	$processed = (int) $state['processed'];
	$percent   = min( 100, (int) floor( ( $processed / $total ) * 100 ) );
	?>
	<div id="tt-import-progress">
		<h2><?php esc_html_e( 'Importing…', 'tt-products' ); ?></h2>

		<p id="tt-import-counts">
			<?php
			printf(
				/* translators: 1: rows processed, 2: total rows, 3: percent. */
				esc_html__( 'Processed %1$d of %2$d rows (%3$d%%).', 'tt-products' ),
				$processed,
				$total,
				$percent
			);
			?>
		</p>

		<div class="tt-import-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) $percent; ?>">
			<div class="tt-import-bar__fill" id="tt-import-bar-fill" style="width:<?php echo (int) $percent; ?>%"></div>
		</div>

		<table class="widefat striped" style="max-width:560px;margin-top:1rem">
			<tbody>
				<tr><td><?php esc_html_e( 'Products created', 'tt-products' ); ?></td><td><strong id="tt-import-created"><?php echo (int) $state['created']; ?></strong></td></tr>
				<tr><td><?php esc_html_e( 'Duplicates skipped', 'tt-products' ); ?></td><td><strong id="tt-import-skipped"><?php echo (int) $state['skipped']; ?></strong></td></tr>
				<tr><td><?php esc_html_e( 'Pictures matched', 'tt-products' ); ?></td><td><strong id="tt-import-img-ok"><?php echo (int) $state['img_ok']; ?></strong></td></tr>
				<tr><td><?php esc_html_e( 'Pictures not found', 'tt-products' ); ?></td><td><strong id="tt-import-img-missing"><?php echo (int) $state['img_missing']; ?></strong></td></tr>
			</tbody>
		</table>

		<p class="tt-import-error" id="tt-import-error" hidden></p>

		<?php if ( ! empty( $state['errors'] ) ) : ?>
			<details open style="max-width:760px;margin-top:1rem">
				<summary><?php esc_html_e( 'Problems so far', 'tt-products' ); ?></summary>
				<ul id="tt-import-problems" style="list-style:disc;padding-inline-start:1.25rem;color:#b91c1c">
					<?php foreach ( (array) $state['errors'] as $message ) : ?>
						<li><?php echo esc_html( $message ); ?></li>
					<?php endforeach; ?>
				</ul>
			</details>
		<?php else : ?>
			<ul id="tt-import-problems" style="list-style:disc;padding-inline-start:1.25rem;color:#b91c1c" hidden></ul>
		<?php endif; ?>
		<?php if ( ! empty( $state['errors_truncated'] ) ) : ?>
			<p class="description"><?php esc_html_e( 'Only the first 100 problems are listed.', 'tt-products' ); ?></p>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-top:1rem">
			<input type="hidden" name="action" value="tt_import_cancel">
			<?php wp_nonce_field( 'tt_import_cancel' ); ?>
			<?php submit_button( __( 'Cancel the import', 'tt-products' ), 'delete submit-button-destructive', 'submit', false ); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tt-import-fallback" id="tt-import-fallback" style="display:none">
			<input type="hidden" name="action" value="tt_import_batch">
			<?php wp_nonce_field( 'tt_import_batch' ); ?>
			<?php submit_button( __( 'Continue manually (next 10 rows)', 'tt-products' ), 'secondary', 'submit', false ); ?>
			<p class="description"><?php esc_html_e( 'Use this button if the progress bar stops moving.', 'tt-products' ); ?></p>
		</form>

		<noscript>
			<style>#tt-import-fallback { display: block !important; }</style>
		</noscript>
	</div>
	<?php
}

/**
 * Final summary table.
 *
 * @param array $summary Finished summary.
 */
function tt_products_import_summary_html( $summary ) {
	?>
	<table class="widefat striped" style="max-width:560px">
		<tbody>
			<tr><td><?php esc_html_e( 'Products created', 'tt-products' ); ?></td><td><strong><?php echo (int) $summary['created']; ?></strong></td></tr>
			<tr><td><?php esc_html_e( 'Rows skipped (name already exists)', 'tt-products' ); ?></td><td><strong><?php echo (int) $summary['skipped']; ?></strong></td></tr>
			<tr><td><?php esc_html_e( 'Pictures not found', 'tt-products' ); ?></td><td><strong><?php echo (int) $summary['img_missing']; ?></strong></td></tr>
			<tr><td><?php esc_html_e( 'Pictures matched', 'tt-products' ); ?></td><td><strong><?php echo (int) $summary['img_ok']; ?></strong></td></tr>
			<tr><td><?php esc_html_e( 'Rows processed', 'tt-products' ); ?></td><td><strong><?php echo (int) $summary['processed']; ?></strong></td></tr>
		</tbody>
	</table>

	<?php if ( ! empty( $summary['errors'] ) ) : ?>
		<details open style="max-width:760px;margin-top:1rem">
			<summary><?php esc_html_e( 'Rows that need attention', 'tt-products' ); ?></summary>
			<ul style="list-style:disc;padding-inline-start:1.25rem;color:#b91c1c">
				<?php foreach ( (array) $summary['errors'] as $message ) : ?>
					<li><?php echo esc_html( $message ); ?></li>
				<?php endforeach; ?>
			</ul>
			<?php if ( ! empty( $summary['errors_truncated'] ) ) : ?>
				<p class="description"><?php esc_html_e( 'Only the first 100 problems are listed.', 'tt-products' ); ?></p>
			<?php endif; ?>
		</details>
	<?php endif; ?>
	<?php
}

/* ---------------------------------------------------------------------------
 * Shared helpers
 * ------------------------------------------------------------------------ */

/**
 * Shared guard for every import handler.
 *
 * @param string $action Nonce action name.
 * @return void Dies when the request is not allowed.
 */
function tt_products_import_guard( $action ) {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tt-products' ) );
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_wpnonce'] ) ), $action ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tt-products' ) );
	}
}

/**
 * Redirect back to the Import screen with a status flag.
 *
 * @param string $status running|done|cancelled|idle.
 * @param string $error  Optional error message.
 */
function tt_products_import_redirect( $status, $error = '' ) {
	$args = array( 'page' => 'tt-product-import', 'tt_status' => $status );
	if ( '' !== $error ) {
		$args['tt_error'] = $error;
	}
	wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php?post_type=product' ) ) );
	exit;
}

/**
 * Is a CSV row completely empty?
 *
 * @param array|false $row Row from fgetcsv().
 * @return bool
 */
function tt_products_import_row_empty( $row ) {
	if ( ! is_array( $row ) || ! $row ) {
		return true;
	}
	foreach ( $row as $cell ) {
		if ( null !== $cell && '' !== trim( (string) $cell ) ) {
			return false;
		}
	}
	return true;
}

/* ---------------------------------------------------------------------------
 * Handlers (admin-post.php)
 * ------------------------------------------------------------------------ */

/**
 * Step 1: receive the CSV, validate it, count the rows, store the state.
 */
function tt_products_handle_upload() {
	tt_products_import_guard( 'tt_import_upload' );

	if ( empty( $_FILES['tt_csv'] ) || ! is_array( $_FILES['tt_csv'] ) ) {
		tt_products_import_redirect( 'idle', __( 'Please choose a CSV file first.', 'tt-products' ) );
	}

	$file = $_FILES['tt_csv']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- validated below.

	if ( UPLOAD_ERR_OK !== (int) $file['error'] ) {
		tt_products_import_redirect( 'idle', __( 'The file could not be uploaded. Check its size (under 2 MB) and try again.', 'tt-products' ) );
	}

	if ( ! empty( $file['size'] ) && (int) $file['size'] > 2 * MB_IN_BYTES ) {
		tt_products_import_redirect( 'idle', __( 'The file is larger than 2 MB. Split it into smaller files and import them one after another.', 'tt-products' ) );
	}

	$uploads = wp_upload_dir();
	$dir     = $uploads['basedir'] . '/tt-import';
	if ( ! wp_mkdir_p( $dir ) ) {
		tt_products_import_redirect( 'idle', __( 'Could not create the temporary import folder. Check the uploads folder permissions.', 'tt-products' ) );
	}

	$target = $dir . '/import-' . time() . '-' . wp_generate_password( 8, false ) . '.csv';
	if ( ! @move_uploaded_file( $file['tmp_name'], $target ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- move_uploaded_file is correct for uploads.
		tt_products_import_redirect( 'idle', __( 'The file could not be moved into the uploads folder.', 'tt-products' ) );
	}

	$read = tt_products_import_read_header( $target );
	if ( is_wp_error( $read ) ) {
		@unlink( $target ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- cleanup on failure.
		tt_products_import_redirect( 'idle', $read->get_error_message() );
	}

	update_option(
		TT_IMPORT_STATE_OPTION,
		array(
			'file'             => $target,
			'offset'           => (int) $read['offset'],
			'total'            => (int) $read['total'],
			'processed'        => 0,
			'created'          => 0,
			'skipped'          => 0,
			'img_ok'           => 0,
			'img_missing'      => 0,
			'errors'           => array(),
			'errors_truncated' => false,
			'columns'          => $read['columns'],
		)
	);

	delete_option( TT_IMPORT_SUMMARY_OPTION );

	tt_products_import_redirect( 'running' );
}
add_action( 'admin_post_tt_import_upload', 'tt_products_handle_upload' );

/**
 * Parse the header row and count data rows.
 *
 * @param string $path CSV file path.
 * @return array|WP_Error array{columns:array<string,int>, offset:int, total:int} or error.
 */
function tt_products_import_read_header( $path ) {
	$fh = @fopen( $path, 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- plain file read.
	if ( ! $fh ) {
		return new WP_Error( 'tt_import', __( 'The file could not be opened. Is it a real CSV file?', 'tt-products' ) );
	}

	$header = fgetcsv( $fh );
	if ( ! is_array( $header ) || ! $header ) {
		fclose( $fh );
		return new WP_Error( 'tt_import', __( 'The file is empty.', 'tt-products' ) );
	}

	// Strip a UTF-8 BOM (Excel adds one) from the first column name.
	$header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );

	$wanted = array( 'title', 'category_slug', 'stock_status', 'specs', 'image_filename', 'description' );

	// Older files used "category" and "stock" — accept them as aliases.
	$aliases = array(
		'category'      => 'category_slug',
		'category_name' => 'category_slug',
		'stock'         => 'stock_status',
	);

	$columns = array();
	foreach ( $header as $index => $label ) {
		$key = strtolower( trim( (string) $label ) );
		$key = preg_replace( '/[\s-]+/', '_', $key );
		if ( isset( $aliases[ $key ] ) ) {
			$key = $aliases[ $key ];
		}
		if ( in_array( $key, $wanted, true ) && ! isset( $columns[ $key ] ) ) {
			$columns[ $key ] = (int) $index;
		}
	}

	if ( ! isset( $columns['title'] ) ) {
		fclose( $fh );
		return new WP_Error(
			'tt_import',
			__( 'The first row must be the column names and it must contain "title". Download the sample CSV to see the format.', 'tt-products' )
		);
	}

	$offset = ftell( $fh );
	$total  = 0;
	while ( false !== ( $row = fgetcsv( $fh ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- plain file read.
		if ( tt_products_import_row_empty( $row ) ) {
			continue;
		}
		$total++;
	}
	fclose( $fh );

	if ( 0 === $total ) {
		return new WP_Error( 'tt_import', __( 'The file has a header but no product rows.', 'tt-products' ) );
	}

	return array(
		'columns' => $columns,
		'offset'  => (int) $offset,
		'total'   => (int) $total,
	);
}

/* ---------------------------------------------------------------------------
 * Batch processing (AJAX + no-JS fallback)
 * ------------------------------------------------------------------------ */

/**
 * Process one batch of rows (10 per call) and persist the state.
 *
 * Shared by the AJAX pump and the plain form fallback, so the import
 * behaves the same with or without JavaScript.
 *
 * @return array|WP_Error array{done:bool, processed:int, total:int, created:int,
 *                             skipped:int, img_ok:int, img_missing:int, errors:string[]}
 *                             or a WP_Error when the run cannot continue.
 */
function tt_products_import_run_batch() {
	@set_time_limit( 30 ); // phpcs:ignore PHPCompatibility.FunctionUse.RemovedFunctions.set_time_limitDeprecated -- best effort on free hosts.

	$state = get_option( TT_IMPORT_STATE_OPTION, null );
	if ( ! is_array( $state ) || empty( $state['file'] ) ) {
		return new WP_Error( 'tt_import', __( 'No import is running.', 'tt-products' ) );
	}

	// Fill in anything an older version of the state may be missing.
	$state += array(
		'processed'        => 0,
		'total'            => 1,
		'created'          => 0,
		'skipped'          => 0,
		'img_ok'           => 0,
		'img_missing'      => 0,
		'errors'           => array(),
		'errors_truncated' => false,
		'columns'          => array(),
	);
	$state['errors'] = (array) $state['errors'];

	// Without a usable header the rows could not be read at all.
	if ( empty( $state['columns'] ) || ! isset( $state['columns']['title'] ) ) {
		delete_option( TT_IMPORT_STATE_OPTION );
		return new WP_Error( 'tt_import', __( 'The import could not read the column names — please upload the CSV again.', 'tt-products' ) );
	}

	// The file must still live inside the uploads folder.
	$uploads = wp_upload_dir();
	if ( 0 !== strpos( (string) $state['file'], $uploads['basedir'] ) || ! file_exists( $state['file'] ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- path sanity check.
		delete_option( TT_IMPORT_STATE_OPTION );
		return new WP_Error( 'tt_import', __( 'The temporary import file is missing — please upload the CSV again.', 'tt-products' ) );
	}

	$fh = @fopen( $state['file'], 'r' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- plain file read.
	if ( ! $fh ) {
		return new WP_Error( 'tt_import', __( 'The import file could not be reopened.', 'tt-products' ) );
	}

	fseek( $fh, (int) $state['offset'] );

	$batch = 0;
	$row_n = (int) $state['processed'];
	while ( $batch < TT_IMPORT_BATCH && false !== ( $row = fgetcsv( $fh ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- plain file read.
		if ( tt_products_import_row_empty( $row ) ) {
			continue;
		}
		$row_n++;
		tt_products_import_process_row( $row, $state['columns'], $state, $row_n + 1 ); // +1 for the header row.
		$batch++;
	}

	$state['offset']    = (int) ftell( $fh );
	$state['processed'] = $row_n;
	fclose( $fh );

	// Never let the problem list grow without bound on a large file.
	if ( count( $state['errors'] ) > TT_IMPORT_MAX_ERRORS ) {
		$state['errors']           = array_slice( $state['errors'], 0, TT_IMPORT_MAX_ERRORS );
		$state['errors_truncated'] = true;
	}

	$payload = array(
		'processed'   => (int) $state['processed'],
		'total'       => (int) $state['total'],
		'created'     => (int) $state['created'],
		'skipped'     => (int) $state['skipped'],
		'img_ok'      => (int) $state['img_ok'],
		'img_missing' => (int) $state['img_missing'],
		'errors'      => array_values( (array) $state['errors'] ),
	);

	if ( 0 === $batch ) {
		// Nothing left: finish and summarise.
		update_option(
			TT_IMPORT_SUMMARY_OPTION,
			array_merge(
				$payload,
				array(
					'errors_truncated' => ! empty( $state['errors_truncated'] ),
					'finished'         => time(),
				)
			)
		);
		delete_option( TT_IMPORT_STATE_OPTION );
		@unlink( $state['file'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- cleanup.

		return array_merge( $payload, array( 'done' => true ) );
	}

	update_option( TT_IMPORT_STATE_OPTION, $state );

	return array_merge( $payload, array( 'done' => false ) );
}

/**
 * Step 2 (AJAX): process the next batch of 10 rows and answer with JSON.
 *
 * One small request per batch keeps every request well inside the script
 * time limits of free hosting; the browser pumps the batches itself.
 */
function tt_products_ajax_import_batch() {
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'tt_import_batch' ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Your security check failed — reload the page and try again.', 'tt-products' ) ),
			403
		);
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error(
			array( 'message' => __( 'Sorry, you are not allowed to do that.', 'tt-products' ) ),
			403
		);
	}

	$result = tt_products_import_run_batch();

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}

	if ( ! empty( $result['done'] ) ) {
		$result['redirect'] = add_query_arg(
			array(
				'page'      => 'tt-product-import',
				'tt_status' => 'done',
			),
			admin_url( 'edit.php?post_type=product' )
		);
	}

	wp_send_json_success( $result );
}
add_action( 'wp_ajax_tt_import_batch', 'tt_products_ajax_import_batch' );

/**
 * Step 2 fallback: the same batch through a normal form post, for
 * browsers without JavaScript.
 */
function tt_products_handle_batch() {
	tt_products_import_guard( 'tt_import_batch' );

	$result = tt_products_import_run_batch();

	if ( is_wp_error( $result ) ) {
		tt_products_import_redirect( 'idle', $result->get_error_message() );
	}

	if ( ! empty( $result['done'] ) ) {
		tt_products_import_redirect( 'done' );
	}

	tt_products_import_redirect( 'running' );
}
add_action( 'admin_post_tt_import_batch', 'tt_products_handle_batch' );

/**
 * Cancel a running import.
 */
function tt_products_handle_cancel() {
	tt_products_import_guard( 'tt_import_cancel' );

	$state = get_option( TT_IMPORT_STATE_OPTION, null );
	if ( is_array( $state ) && ! empty( $state['file'] ) && file_exists( $state['file'] ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- path sanity check.
		@unlink( $state['file'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- cleanup.
	}
	delete_option( TT_IMPORT_STATE_OPTION );

	tt_products_import_redirect( 'cancelled' );
}
add_action( 'admin_post_tt_import_cancel', 'tt_products_handle_cancel' );

/**
 * Dismiss the finished summary.
 */
function tt_products_handle_dismiss() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tt-products' ) );
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'tt_import_dismiss' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tt-products' ) );
	}
	delete_option( TT_IMPORT_SUMMARY_OPTION );
	tt_products_import_redirect( 'idle' );
}
add_action( 'admin_post_tt_import_dismiss', 'tt_products_handle_dismiss' );

/**
 * "Delete all demo products" on the Import screen: removes only the
 * posts flagged _tt_demo (and the legacy _tt_demo_item flag written by
 * older versions), never a product the owner added.
 */
function tt_products_import_handle_demo_delete() {
	tt_products_import_guard( 'tt_import_demo_delete' );

	$count = tt_products_delete_demo_products();

	$message = sprintf(
		/* translators: %d: number of products. */
		__( '%d demo products deleted.', 'tt-products' ),
		$count
	);

	wp_safe_redirect(
		add_query_arg(
			array(
				'page'   => 'tt-product-import',
				'tt_msg' => rawurlencode( $message ),
			),
			admin_url( 'edit.php?post_type=product' )
		)
	);
	exit;
}
add_action( 'admin_post_tt_import_demo_delete', 'tt_products_import_handle_demo_delete' );

/**
 * Downloadable sample CSV: the header plus 5 example rows.
 */
function tt_products_handle_sample_csv() {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_GET['_wpnonce'] ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tt-products' ) );
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'tt_import_sample' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'tt-products' ) );
	}

	$rows = array(
		array( 'title', 'category_slug', 'stock_status', 'specs', 'image_filename', 'description' ),
		array( '1.5 HP AC Outdoor Fan Motor', 'ac-hvac-spare-parts', 'in stock', 'Compatibility: 1.5 ton split AC|Warranty: 3 months', 'ac-fan-motor.jpg', 'Original-quality outdoor fan motor for 1.5 ton split air conditioners. Runs on 220V, balanced for quiet operation and quick heat dissipation. Direct fit on most Pakistani brands; fits 1.5 ton outdoor units.' ),
		array( 'Refrigerator Thermostat (Universal)', 'refrigerator-refrigeration-parts', 'in stock', 'Range: -30 to +30 C|Fits: single and double door', 'fridge-thermostat.jpg', 'Universal refrigerator thermostat covering -30 to +30 C. Suitable for single door and double door fridges as a replacement for most original units. Easy two-wire fit and stable temperature control.' ),
		array( '16A Heavy Duty Power Socket', 'electrical-accessories', 'on order', 'Rating: 16A / 250V|Colour: white', '', 'Heavy duty 16A / 250V power socket with shutters, built for air conditioners, geysers and washing machines. Heat-resistant body and solid brass contacts for safe everyday use.' ),
		array( 'Geyser Heating Element 2000W', 'geyser-spare-parts', 'out of stock', 'Power: 2000W|Fits: 10-15 L geysers', '', '2000W copper heating element for 10 to 15 litre geysers. Fast heating, corrosion resistant and built to handle local water conditions. Replaces most standard geyser elements.' ),
		array( 'Microwave Door Switch Set (3 pcs)', 'microwave-oven-spare-parts', 'in stock', 'Quantity: 3 switches|Type: micro switch|Condition: brand new', '', 'Set of three brand new micro door switches for microwave ovens. Restores the safety interlock when the door switch fails. Compatible with most 20 to 30 litre microwave models.' ),
	);

	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="tanveer-traders-products-sample.csv"' );
	header( 'Pragma: no-cache' );
	header( 'Expires: 0' );

	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM so Excel shows Urdu/accents correctly.
	foreach ( $rows as $row ) {
		fputcsv( $out, $row, ',', '"' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- writing to php://output.
	}
	fclose( $out );
	exit;
}
add_action( 'admin_post_tt_import_sample', 'tt_products_handle_sample_csv' );

/* ---------------------------------------------------------------------------
 * Row processing
 * ------------------------------------------------------------------------ */

/**
 * Import one CSV row into a product.
 *
 * @param array $row     CSV cells.
 * @param array $columns column name => cell index.
 * @param array $state   Running state (counters updated in place).
 * @param int   $row_n   Display row number (header counted).
 */
function tt_products_import_process_row( $row, $columns, &$state, $row_n ) {
	$cell = function ( $name ) use ( $columns, $row ) {
		if ( ! isset( $columns[ $name ] ) ) {
			return '';
		}
		$index = (int) $columns[ $name ];
		return isset( $row[ $index ] ) ? trim( (string) $row[ $index ] ) : '';
	};

	$title = $cell( 'title' );
	if ( '' === $title ) {
		$state['errors'][] = sprintf(
			/* translators: %d: CSV row number. */
			__( 'Row %d has no product name — skipped.', 'tt-products' ),
			$row_n
		);
		return;
	}

	// Skip duplicates: a product with exactly this title already exists.
	$existing = get_posts(
		array(
			'post_type'           => 'product',
			'title'               => $title,
			'post_status'         => 'any',
			'posts_per_page'      => 1,
			'fields'              => 'ids',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( $existing ) {
		$state['skipped']++;
		return;
	}

	// Description (optional column): plain text from the CSV, HTML-escaped,
	// newlines turned into real paragraphs. Empty stays empty.
	$description = $cell( 'description' );
	if ( '' !== $description ) {
		$description = str_replace( array( "\r\n", "\r" ), "\n", $description );
		$description = wp_kses_post( wpautop( esc_html( $description ) ) );
	}

	$post_id = wp_insert_post(
		array(
			'post_type'    => 'product',
			'post_title'   => $title,
			'post_status'  => 'publish',
			'post_content' => $description,
		)
	);

	if ( ! $post_id || is_wp_error( $post_id ) ) {
		$state['errors'][] = sprintf(
			/* translators: 1: CSV row number, 2: product name. */
			__( 'Row %1$d (%2$s) could not be created — skipped.', 'tt-products' ),
			$row_n,
			$title
		);
		return;
	}

	// Category: matched by slug, created with a readable name when new.
	$cat_slug = $cell( 'category_slug' );
	if ( '' !== $cat_slug ) {
		$cat_slug = sanitize_title( $cat_slug );
		$term     = '' !== $cat_slug ? get_term_by( 'slug', $cat_slug, 'product_cat' ) : false;

		if ( ! $term && '' !== $cat_slug ) {
			$result = wp_insert_term(
				ucwords( str_replace( '-', ' ', $cat_slug ) ),
				'product_cat',
				array( 'slug' => $cat_slug )
			);
			if ( ! is_wp_error( $result ) && ! empty( $result['term_id'] ) ) {
				if ( function_exists( 'tt_products_assign_term_language' ) ) {
					tt_products_assign_term_language( (int) $result['term_id'] );
				}
				$term = get_term( (int) $result['term_id'], 'product_cat' );
			}
		}

		if ( $term && ! is_wp_error( $term ) ) {
			wp_set_object_terms( (int) $post_id, (int) $term->term_id, 'product_cat' );
		} else {
			$state['errors'][] = sprintf(
				/* translators: 1: category slug, 2: product name. */
				__( 'Category "%1$s" could not be used for "%2$s".', 'tt-products' ),
				$cell( 'category_slug' ),
				$title
			);
		}
	}

	// Stock status (normalised to the four dropdown values).
	update_post_meta( (int) $post_id, '_tt_product_stock', tt_products_import_stock( $cell( 'stock_status' ) ) );

	// Specs: "|"-separated in the CSV -> one per line in the meta box.
	$specs = $cell( 'specs' );
	if ( '' !== $specs ) {
		$specs = str_replace( array( '|', "\r\n", "\r" ), array( "\n", "\n", "\n" ), $specs );
		$specs = sanitize_textarea_field( $specs );
		if ( '' !== $specs ) {
			update_post_meta( (int) $post_id, '_tt_product_specs', $specs );
		}
	}

	// Picture: match the file name against the Media Library.
	$filename = $cell( 'image_filename' );
	if ( '' !== $filename ) {
		$attachment_id = tt_products_import_find_image( $filename );
		if ( $attachment_id ) {
			set_post_thumbnail( (int) $post_id, $attachment_id );
			$state['img_ok']++;
		} else {
			$state['img_missing']++;
			$state['errors'][] = sprintf(
				/* translators: 1: file name, 2: product name. */
				__( 'Picture "%1$s" was not found in the Media Library for "%2$s" (added without a picture).', 'tt-products' ),
				$filename,
				$title
			);
		}
	}

	$state['created']++;
}

/**
 * Normalise a stock cell to one of the four stock values.
 *
 * @param string $value Raw cell.
 * @return string
 */
function tt_products_import_stock( $value ) {
	$value = strtolower( trim( (string) $value ) );
	if ( '' === $value ) {
		return 'in_stock';
	}

	$map = array(
		'in stock'               => 'in_stock',
		'in_stock'               => 'in_stock',
		'instock'                => 'in_stock',
		'available'              => 'in_stock',
		'yes'                    => 'in_stock',
		'on order'               => 'on_order',
		'on_order'               => 'on_order',
		'order'                  => 'on_order',
		'backorder'              => 'backorder',
		'available on backorder' => 'backorder',
		'out of stock'           => 'out_of_stock',
		'out_of_stock'           => 'out_of_stock',
		'sold out'               => 'out_of_stock',
		'unavailable'            => 'out_of_stock',
		'no'                     => 'out_of_stock',
	);

	return isset( $map[ $value ] ) ? $map[ $value ] : 'in_stock';
}

/**
 * Find an image in the Media Library by its file name.
 *
 * Matches "_wp_attached_file" exactly or as a path suffix
 * ("2024/05/fan-motor.jpg"), and accepts names without an extension.
 *
 * @param string $filename File name from the CSV.
 * @return int Attachment ID (0 when not found).
 */
function tt_products_import_find_image( $filename ) {
	global $wpdb;

	$filename = trim( (string) $filename );
	if ( '' === $filename ) {
		return 0;
	}

	// The CSV may contain a path; only the base name matters.
	$filename = basename( str_replace( '\\', '/', $filename ) );

	$like_suffix = '%' . $wpdb->esc_like( '/' . $filename );
	$sql         = "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND (meta_value = %s OR meta_value LIKE %s)";

	$params = array( $filename, $like_suffix );

	// No extension given ("fan-motor"): also try "fan-motor.<anything>".
	if ( false === strpos( $filename, '.' ) ) {
		$sql     .= ' OR meta_value LIKE %s';
		$params[] = '%' . $wpdb->esc_like( $filename ) . '.%';
	}

	$sql .= ' ORDER BY post_id DESC LIMIT 5';

	$ids = $wpdb->get_col( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepare() is applied above.

	foreach ( (array) $ids as $id ) {
		$id            = (int) $id;
		$mime         = (string) get_post_mime_type( $id );
		$attached_file = get_attached_file( $id );
		if ( $id && 0 === strpos( $mime, 'image/' ) && $attached_file && file_exists( $attached_file ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- existence check only.
			return $id;
		}
	}

	return 0;
}
