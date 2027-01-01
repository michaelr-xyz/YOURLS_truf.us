<?php include 'frontend/header.php'; ?>

<body>

<?php
	// Start YOURLS engine
	require_once( dirname(__FILE__).'/includes/load-yourls.php' );

	// URL of the public interface
	$page = YOURLS_SITE . '/index.php' ;

	// Make variables visible to function & UI
	$shorturl = $message = $title = $status = '';
	$isExisting = false;

	// Part to be executed if FORM has been submitted
	if ( isset( $_REQUEST['url'] ) && $_REQUEST['url'] != 'http://' ) {
		if (enableTurnstile) {
			// Cloudflare Turnstile verification. It returns a different payload than reCAPTCHA v3.
			$token = $_POST['cf-turnstile-response'] ?? '';
			$ch = curl_init();
			curl_setopt_array($ch, array(
			    CURLOPT_URL => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			    CURLOPT_POST => true,
			    CURLOPT_POSTFIELDS => http_build_query(array(
			        'secret' => turnstileSecretKey,
			        'response' => $token,
			        'remoteip' => $_SERVER['REMOTE_ADDR'] ?? '',
			    )),
			    CURLOPT_RETURNTRANSFER => true,
			));
			$response = curl_exec($ch);
			curl_close($ch);
			$arrResponse = json_decode($response, true);
			
			if (!empty($arrResponse['success'])) {
				shorten();
			} else {
				$message = 'Turnstile verification failed';
			}
		} else {
			// Don't use reCAPTCHA
			shorten();
		}
	}

	function shorten() {
		global $shorturl, $message, $status, $title, $isExisting;

		// Get parameters -- they will all be sanitized in yourls_add_new_link()
		$url     = $_REQUEST['url'];
		$keyword = isset( $_REQUEST['keyword'] ) ? $_REQUEST['keyword'] : '' ;
		$title   = isset( $_REQUEST['title'] ) ? trim( $_REQUEST['title'] ) : '' ;
		$title   = $title !== '' ? $title : $url;
		$text    = isset( $_REQUEST['text'] ) ?  $_REQUEST['text'] : '' ;

		try {
			// Use the submitted URL as the default title instead of fetching the remote page.
			$return = yourls_add_new_link( $url, $keyword, $title );
		} catch ( Throwable $exception ) {
			error_log( 'Public short URL creation failed: '.$exception->getMessage() );
			$shorturl = '';
			$message = 'We could not create your short link right now. Please try again.';
			$status = 'fail';
			$isExisting = false;
			return;
		}

		$shorturl = isset( $return['shorturl'] ) ? $return['shorturl'] : '';
		$message  = isset( $return['message'] ) ? $return['message'] : '';
		$title    = isset( $return['title'] ) ? $return['title'] : '';
		$status   = isset( $return['status'] ) ? $return['status'] : '';
		$isExisting = isset( $return['code'] ) && $return['code'] === 'error:url';
		
		// Stop here if bookmarklet with a JSON callback function ("instant" bookmarklets)
		if( isset( $_GET['jsonp'] ) && $_GET['jsonp'] == 'yourls' ) {
			$short = $return['shorturl'] ? $return['shorturl'] : '';
			$message = "Short URL (Ctrl+C to copy)";
			header('Content-type: application/json');
			echo yourls_apply_filter( 'bookmarklet_jsonp', "yourls_callback({'short_url':'$short','message':'$message'});" );
			die();
		}
	}
?>

	<div class="container-fluid h-100">
		<div class="row justify-content-center align-items-center h-100">
			<div class="col-12 col-lg-10 col-xl-8 col-xxl-5 mt-5">
				<div class="card border-0 mt-5">
					<?php if( $status === 'success' || $isExisting ):  ?>
						<?php $url = preg_replace("(^https?://)", "", $shorturl );  ?>
						<?php $safeShorturl = htmlspecialchars($shorturl, ENT_QUOTES, 'UTF-8'); ?>
						<?php $safeQrImageUrl = htmlspecialchars($shorturl.'.qr?format=svg', ENT_QUOTES, 'UTF-8'); ?>
						<?php $safeQrDownloadUrl = htmlspecialchars($shorturl.'.qr?download=1&format=svg', ENT_QUOTES, 'UTF-8'); ?>

						<div class="close-container text-end mt-3 me-3">
							<button type="button" class="btn-close" id="close-shortened-screen" aria-label="Close"></button>
						</div>

						<div class="card-body px-5 pb-5">
							<h2 class="text-uppercase text-center"><?php echo $isExisting ? 'Your existing short link' : 'Your shortened link'; ?></h2>
							
							<div class="row justify-content-center">
								<div class="col-10">
									<?php if ($isExisting): ?>
										<div class="alert alert-info text-center mt-3 mb-0" role="status">
											This URL already exists, so you can use its existing short link below.
										</div>
									<?php endif; ?>
									<div class="input-group input-group-block mt-4 mb-3">
										<input type="text" class="form-control text-uppercase" value="<?php echo $safeShorturl; ?>" required>
										<button class="btn btn-primary text-uppercase py-2 px-5 mt-2 mt-md-0" type="submit" id="copy-button" data-shorturl="<?php echo $safeShorturl; ?>">Copy</button>
									</div>
									<!-- Michael <span class="info">View info &amp; stats at <a href="<?php echo $shorturl; ?>+"><?php echo $url; ?>+</a></span> -->
									<h3 class="h5 text-center mt-4">Here's your QR code</h3>
									<div class="qr-screen-preview text-center">
										<div class="qr-image-frame">
											<img src="<?php echo $safeQrImageUrl; ?>" alt="QR code for <?php echo $safeShorturl; ?>" width="200" height="200" class="qr-code img-fluid border rounded p-2 bg-white" loading="lazy">
											<img src="<?php echo YOURLS_SITE . logo; ?>" alt="" class="qr-logo" aria-hidden="true">
										</div>
									</div>
									<div class="qr-download text-center mt-3">
										<a class="btn btn-primary" href="<?php echo $safeQrDownloadUrl; ?>">Download SVG</a>
									</div>
									<div class="qr-controls mt-3">
										<div class="qr-print-controls mx-auto">
											<label class="form-label mb-1" for="qr-paper-size">Print Configuration</label>
											<select class="form-select" id="qr-paper-size">
													<option value="auto">Use printer settings</option>
													<optgroup label="United States">
														<option value="letter">8.5 x 11 in - Letter</option>
														<option value="legal">8.5 x 14 in - Legal</option>
														<option value="tabloid">11 x 17 in - Tabloid / Ledger</option>
													</optgroup>
													<optgroup label="Photo prints">
														<option value="wallet">2 x 3 in - Wallet</option>
														<option value="4x4">4 x 4 in - Square photo</option>
														<option value="4x6">4 x 6 in - Photo</option>
														<option value="5x5">5 x 5 in - Square photo</option>
														<option value="5x7">5 x 7 in - Photo</option>
														<option value="8x8">8 x 8 in - Square photo</option>
														<option value="8x10">8 x 10 in - Photo</option>
													</optgroup>
													<optgroup label="ISO A series">
														<option value="a3">297 x 420 mm - A3</option>
														<option value="a4">210 x 297 mm - A4</option>
														<option value="a5">148 x 210 mm - A5</option>
													</optgroup>
											</select>
											<button class="btn btn-primary" type="button" id="print-qr-button">Print QR code</button>
										</div>
									</div>
									</div>
								</div>
							</div>
						</div>
					<?php else: ?>
						<div class="text-center">
						<img src="<?php echo YOURLS_SITE ?><?php echo logo ?>" alt="Logo" width="95px" class="mt-n5">
						</div>
						<div class="card-body px-md-5">
							<p><?php echo description ?></p>
							<p class="small text-muted mb-0">Paste a link to create a shareable truf.us URL.</p>

							<?php if ( isset( $_REQUEST['url'] ) && $_REQUEST['url'] != 'http://' ): ?>
								<?php if (strpos($message,'added') === false): ?>
									<div class="alert alert-danger alert-dismissible fade show text-start" role="alert">
										<span><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></span>
										<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
									</div>	    
								<?php endif; ?>
							<?php endif; ?>

							<form id="shortenlink" method="post" action="" novalidate>
								<div class="input-group input-group-block mt-4 mb-3">
									<input type="url" name="url" id="url" class="form-control text-uppercase text-start" placeholder="https://truf.us" aria-label="URL to shorten" aria-describedby="url-validation-error" required>
									<input class="btn btn-primary text-uppercase py-2 px-4 mt-2 mt-md-0" type="submit" id="shorten-button" value="Shorten" />
								</div>
								<div id="url-validation-error" class="alert alert-danger text-start py-2 px-3 mt-2 mb-2 d-none" role="alert">
									Please enter a URL. Example: <code class="url-validation-example">https://truf.us</code>
								</div>
								<div class="mb-3">
									<label class="form-label small mb-1" for="title">Title (optional)</label>
									<input type="text" name="title" id="title" class="form-control" placeholder="Defaults to the URL">
								</div>
								<?php if (enableCustomURL): ?>
									<a class="btn btn-sm btn-white text-black-50 text-uppercase" data-bs-toggle="collapse" href="#customise-link" role="button" aria-expanded="false" aria-controls="customise-link">
										<img src="<?php echo YOURLS_SITE ?>/frontend/assets/svg/custom-url.svg" alt="Options"> Customise Link
									</a>
									<div class="collapse" id="customise-link">
										<div class="mt-2 card card-body">
											<div class="d-flex  align-items-center">
												<span class="me-2"><?php echo preg_replace("(^https?://)", "", YOURLS_SITE ); ?>/</span>
												<input type="text" name="keyword" class="form-control form-control-sm text-uppercase" placeholder="CUSTOM URL" aria-label="CUSTOM URL">
											</div>
										</div>
									</div>
								<?php endif; ?>
								<?php if (enableTurnstile): ?>
									<div class="cf-turnstile mt-3" data-sitekey="<?php echo htmlspecialchars(turnstileSiteKey, ENT_QUOTES, 'UTF-8'); ?>" data-action="shorten_link"></div>
								<?php endif; ?>
							</form>
							<p class="small text-muted text-center mt-3 mb-0">Free to use. No account required.</p>
						</div>
					<?php endif; ?>
				</div>
				<div class="d-flex flex-column align-items-center my-3 small">
					<div class="footer-sponsor-line d-flex flex-column align-items-center justify-content-center gap-2 text-center text-white fs-6 mb-1">
						<a class="text-white text-decoration-none" href="mailto:marketing@truf.us">
							<span class="d-block">Would you like to sponsor?</span>
							<strong class="footer-highlight d-block">Get in touch!</strong>
						</a>
						<span class="d-flex flex-column align-items-center">
							<span>Sponsors</span>
							<a class="text-white text-decoration-none footer-highlight" href="https://zirytech.com?utm_source=truf&utm_medium=website&utm_id=link" target="_blank">ZiryTech</a>
						</span>
					</div>
					<div class="d-flex flex-wrap align-items-center justify-content-center gap-2 mt-2">
						<?php foreach ($footerLinks as $index => $footerLink): ?>
							<span class="<?php echo $index === 0 ? 'w-100 text-center' : 'text-nowrap'; ?>">
								<?php if ($index > 1): ?>
									<span class="mx-1 text-white" aria-hidden="true">|</span>
								<?php endif; ?>
								<a class="text-white text-decoration-none<?php echo !empty($footerLink['emphasize']) ? ' footer-highlight' : ''; ?>" href="<?php echo htmlspecialchars($footerLink['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank">
									<?php echo htmlspecialchars($footerLink['label'], ENT_QUOTES, 'UTF-8') ?>
									<?php if (isset($footerLink['highlight'])): ?>
										<strong class="footer-highlight d-block"><?php echo htmlspecialchars($footerLink['highlight'], ENT_QUOTES, 'UTF-8') ?></strong>
									<?php endif; ?>
								</a>
							</span>
						<?php endforeach ?>
					</div>
					<span class="text-white fw-light text-nowrap mt-2">&copy; 2011 - <?php echo date("Y"); ?> <?php echo shortTitle ?></span>
				</div>
			</div>
		</div>
	</div>

	<?php if( $status === 'success' || $isExisting ): ?>
		<div class="qr-print-sheet" aria-hidden="true">
			<div class="qr-image-frame">
				<img src="<?php echo $safeQrImageUrl; ?>" alt="" class="qr-code">
				<span class="qr-print-logo-background"></span>
				<img src="<?php echo YOURLS_SITE . logo; ?>" alt="" class="qr-logo">
			</div>
		</div>
	<?php endif; ?>

	<?php include 'frontend/footer.php'; ?>

</body>
</html>
