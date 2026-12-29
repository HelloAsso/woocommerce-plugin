<?php
namespace Helloasso\HelloassoPaymentsForWoocommerce\Gateway;

class WC_HelloAsso_Gateway extends \WC_Payment_Gateway
{
	/**
	 * Indicates if the gateway is connected to HelloAsso.
	 *
	 * @var bool
	 */
	public $isConnected;


	public function __construct()
	{		

		helloasso_log_info('Initialisation du gateway HelloAsso', array(
			'plugin_version' => '1.1.6',
			'wc_version' => defined('WC_VERSION') ? WC_VERSION : 'unknown'
		));

		$this->id = 'helloasso';
		$this->icon = null;
		$this->has_fields = true;
		$this->method_title = 'Payer par carte bancaire avec HelloAsso';
		$this->method_description = 'Acceptez des paiements gratuitement avec HelloAsso (0 frais, 0 commission pour votre association).';
		$this->isConnected = false;
		$this->supports = array(
			'products'
		);

		$this->init_form_fields();
		$this->init_settings();

		$this->title = $this->get_option('title');
		$this->description = 'Le modèle solidaire de HelloAsso garantit que 100% de votre paiement sera versé à l’association choisie. Vous pouvez soutenir l’aide qu’ils apportent aux associations en laissant une contribution volontaire à HelloAsso au moment de votre paiement.';
		$this->enabled = $this->get_option('enabled');
		add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
	}

	public function payment_fields()
	{
		if ($this->description) {
			echo '<div style="display: flex; align-items: center;">';
			echo '<img style="max-width: 50px; height:auto; margin-right: 16px;" src="' . esc_url(HELLOASSO_PLUGIN_URL . 'assets/logo-ha.png') . '" alt="HelloAsso Logo" />';
			echo '<p>' . wp_kses_post($this->description) . '</p>';
			echo '</div>';
		}

		$multi_3_enabled = $this->get_option('multi_3_enabled') === 'yes';
		$multi_12_enabled = $this->get_option('multi_12_enabled') === 'yes';

		if ($multi_3_enabled || $multi_12_enabled) {
			echo '<div id="helloasso-payment-options">';
			echo '<p><strong>Choisissez votre mode de paiement:</strong></p>';

			echo '<label style="display: block; margin-bottom: 8px;">';
			echo '<input type="radio" name="helloasso_payment_type" value="one_time" checked="checked" style="margin-right: 5px;" />';
			echo 'Paiement comptant';
			echo '</label>';

			if ($multi_3_enabled) {
				echo '<label style="display: block; margin-bottom: 8px;">';
				echo '<input type="radio" name="helloasso_payment_type" value="three_times" style="margin-right: 5px;" />';
				echo 'Paiement en 3 fois sans frais';
				echo '</label>';
			}

			if ($multi_12_enabled) {
				echo '<label style="display: block; margin-bottom: 8px;">';
				echo '<input type="radio" name="helloasso_payment_type" value="twelve_times" style="margin-right: 5px;" />';
				echo 'Paiement en 12 fois sans frais';
				echo '</label>';
			}

			echo '</div>';
		}
	}

	public function admin_options()
	{
		// Check if we have helloasso_access_token_asso in the options
		if (get_option('helloasso_access_token_asso')) {
			$this->isConnected = true;
		}

		// Après une déconnexion volontaire, on la confirme au lieu d'afficher les messages de connexion restés dans l'URL
		if (!$this->isConnected && isset($_GET['deconnect']) && 'success' === $_GET['deconnect']) {
			echo '<div class="notice notice-success is-dismissible">
				<p>Déconnexion de HelloAsso réussie.</p>
				</div>';
		} elseif (isset($_GET['nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['nonce'])), 'helloasso_connect')) {

			if (isset($_GET['msg'])) {
				$msg = sanitize_text_field($_GET['msg']);

				if (isset($msg) && 'error_connect' === $msg) {
					if (isset($_GET['status_code']) && '403' === $_GET['status_code']) {
						echo '<div class="notice notice-error is-dismissible">
							<p>Erreur lors de la connexion à HelloAsso. Veuillez <a href="https://www.helloasso.com/contactez-nous" target="_blank">nous contacter</a>. (Erreur 403)</p>
							</div>';
					} else {
						echo '<div class="notice notice-error is-dismissible">
							<p>Erreur lors de la connexion à HelloAsso. Veuillez réessayer.</p>
							</div>';
					}
				}

				if (isset($msg) && 'success_connect' === $msg && $this->isConnected) {
					
					echo '<div class="notice notice-success is-dismissible">
					<p>Connexion à HelloAsso réussie.</p>
					</div>';
				}
				if(!$this->isConnected) {
					echo '<div class="notice notice-error is-dismissible">
					<p>La connexion à HelloAsso est incomplète. Veuillez réessayer.</p>
					</div>';

				}
		
			}
		}

		echo '<h3>' . esc_html($this->method_title) . '</h3>';

		echo '
		<p>
		Intégrer HelloAsso, c’est rejoindre un système solidaire, <b>financé par les contributions volontaires des utilisateurs</b>, afin d’offrir des services en ligne, de qualité et gratuits à toutes les associations de France.<br/>
		Ainsi, en le rejoignant, vous bénéficiez de ce modèle solidaire, vous permettant de collecter sans frais des paiements en ligne.<br.>
		Il est donc important de communiquer sur ce modèle, pour informer vos utilisateurs de la portée de leurs paiements.
		<p>
		<p>
			<strong>Pour accepter les paiements avec HelloAsso, vous devrez vous connecter à votre compte HelloAsso.</strong>
			<strong>Vous n\'avez pas de compte sur HelloAsso, <a href="https://auth.helloasso.com/inscription?from=woocommerce" target="_blank">créer votre compte en quelques minutes ici.</a></strong>
		</p>
		<p>
		<i>Si vous rencontrez des problèmes, n’hésitez pas à aller faire un tour sur <a href="https://centredaide.helloasso.com/s/" target="_blank">
		notre centre d’aide</a> ou à <a href="https://www.helloasso.com/contactez-nous" target="_blank">nous contacter</a> directement.</i>
		<p>
		<style>
		.HaAuthorizeButton {
		align-items: center;
		-webkit-box-pack: center;
		cursor: pointer;
		-ms-flex-pack: center;
		background-color: #FFFFFF !important;
		border: 0.0625rem solid #49D38A !important;
		border-radius: 0.125rem;
		display: -webkit-box;
		display: -ms-flexbox;
		display: flex !important;
		padding: 0 !important;
		line-height: initial !important;
		}
		.HaAuthorizeButton:disabled {
		background-color: #E9E9F0;
		border-color: transparent;
		cursor: not-allowed;
		}
		.HaAuthorizeButton:not(:disabled):focus {
		box-shadow: 0 0 0 0.25rem rgba(73, 211, 138, 0.25);
		-webkit-box-shadow: 0 0 0 0.25rem rgba(73, 211, 138, 0.25);
		}
		.HaAuthorizeButtonLogo {
		padding: 0 0.8rem;
		width: 2.25rem;
		}
		.HaAuthorizeButtonTitle {
		background-color: #49D38A;
		color: #FFFFFF;
		font-size: 1rem;
		font-weight: 700;
		padding: 0.78125rem 1.5rem;
		}
		.HaAuthorizeButton:disabled .HaAuthorizeButtonTitle {
		background-color: #E9E9F0;
		color: #9A9DA8;
		}
		.HaAuthorizeButton:not(:disabled):hover .HaAuthorizeButtonTitle,
		.HaAuthorizeButton:not(:disabled):focus .HaAuthorizeButtonTitle {
		background-color: #30c677;
		}
		</style>
		';

		echo '<table class="form-table helloasso">';
		$this->generate_settings_html();
		// change submit button text

		echo '</table>';

		if ($this->isConnected) {
			$btnText = 'Enregistrer les modifications';
		} else {
			$btnText = 'Enregistrer et se connecter à HelloAsso';
		}

		if ($this->get_option('testmode') === 'yes') {
			echo '<div id="testMode"><p>
		Le mode test vous connectera avec l’environnement de test de HelloAsso (https://www.helloasso-sandbox.com).<br/> Vous pouvez y créer un compte pour tester la connexion.
		
		</p>
		<p><i>
		Pour réaliser des paiements, vous pouvez utiliser les cartes de test suivantes : 4242 4242 4242 4242 ou 5017 6791 1038 0400, puis utiliser un CCV aléatoire et une date d’expiration ultérieure à la date actuelle.
		</i></p>

		<p><i>Vous devrez vous reconnecter si vous changez de mode.</i></p>
			
		</div>';
		}

		if ($this->get_option('multi_3_enabled') === 'yes' || $this->get_option('multi_12_enabled') === 'yes') {
			$multiMode = '';
			if ($this->get_option('multi_3_enabled') === 'yes' && $this->get_option('multi_12_enabled') === 'yes') {
				$multiMode = '3x ou 12x';
			} else if ($this->get_option('multi_3_enabled') === 'yes') {
				$multiMode = '3x';
			} else if ($this->get_option('multi_12_enabled') === 'yes') {
				$multiMode = '12x';
			}

			echo '<div id="multiMode"><p>
			Le paiement en ' . $multiMode . ' s\'appliquera sur tous les paniers<br/>
			Seul le premier paiement sera réalisé lors de la commande
			</p>
			</div>';
		}

		if ($this->isConnected) {
			$organizationName = get_option('helloasso_organization_slug');
			$environment = ($this->get_option('testmode') === 'yes' ? '-sandbox' : '');
			$mode = $this->get_option('testmode') === 'yes' ? 'test' : 'production';
			$url = "https://admin.helloasso{$environment}.com/" . esc_html($organizationName) . "/accueil";

			echo "<p><strong>Connecté avec <a href='" . esc_html($url) . "' target='_blank'>" . esc_html($organizationName) . "</a> en mode " . esc_html($mode) . "</strong></p>";

			echo '<a href="javascript:void(0)" id="decoHelloAsso">Se déconnecter de mon asso</a>';
		}

		$enabled = 	$this->isConnected ? 1 : 0;
		$testmode = get_option('helloasso_testmode') === 'yes' ? 1 : 0;
		echo '<script defer>
			jQuery(document).ready(function($) {
				if (!' .  ($this->isConnected ? 'true' : 'false') . ') {
					$("#woocommerce_helloasso_enabled").prop("checked", false);
				}
			});
		</script>';
		echo '<script defer>
			jQuery(document).ready(function($) {
			
				$("#woocommerce_helloasso_enabled, #woocommerce_helloasso_testmode").change(function() {
					var enabled = $("#woocommerce_helloasso_enabled").is(":checked") ? 1 : 0;
					var testmode = $("#woocommerce_helloasso_testmode").is(":checked") ? 1 : 0;
					var wasEnabled = ' . esc_js($enabled) . ';
					var wasTestMode = ' . esc_js($testmode) . ';
					var buttonText = "Enregistrer les modifications";

					if (enabled == 1 && wasEnabled == 0) {
						if (testmode == 1) {
							buttonText = "Enregistrer et se connecter à HelloAsso en mode test";
						} else {
							buttonText = "Enregistrer et se connecter à HelloAsso";
						}
					} else if (enabled == 0 && wasEnabled == 1) {
						buttonText = "Enregistrer les modifications et se déconnecter";
					} else if (enabled == 1 && wasEnabled == 1) {
						if (testmode == 1 && wasTestMode == 0) {
							buttonText = "Enregistrer et activer le mode test";
						} else if (testmode == 0 && wasTestMode == 1) {
							buttonText = "Enregistrer et désactiver le mode test";
						}
					}

					$(".HaAuthorizeButtonTitle").html(buttonText);
				});
			});
			</script>';

		echo '<script defer>
		jQuery(document).ready(function($) {

			$(".woocommerce-save-button").html(`   <img src="' . esc_html(plugins_url('../assets/logo-ha.svg', __DIR__)) . '" alt=""
			class="HaAuthorizeButtonLogo">
			<span class="HaAuthorizeButtonTitle">' . esc_html($btnText) . '</span>`);
			$(".woocommerce-save-button").addClass("HaAuthorizeButton");
				
			$("#decoHelloAsso").click(function() {
				$.ajax({
					url: "' . esc_js(get_site_url()) . '/wc-api/helloasso_deco",
					type: "POST",
					data: {
						action: "helloasso_deco",
						nonce: "' . esc_js(wp_create_nonce('helloasso_deco')) . '"
					},
					success: function(data) {
						console.log(data);
						var data = JSON.parse(data);
						if (data.success) {
							var url = new URL(window.location.href);
							url.searchParams.set("deconnect", "success");
							window.location.replace(url.toString());
						} else {
							alert(data.message);
						}
					}
				});
			});
		});
		</script>';
	}


	public function init_form_fields()
	{
		$this->form_fields = array(
			'enabled' => array(
				'title' => 'Activer/Désactiver',
				'label' => 'Activer HelloAsso',
				'type' => 'checkbox',
				'description' => '',
				'default' => 'no'
			),
			'multi_3_enabled' => array(
				'title' => 'Paiement en 3 fois',
				'label' => 'Activer le paiement en 3 fois',
				'type' => 'checkbox',
				'description' => 'Cette option laissera le choix au payeur de réaliser son paiement en une ou trois fois.',
				'default' => 'no',
				'desc_tip' => true,
			),
			'multi_12_enabled' => array(
				'title' => 'Paiement en 12 fois',
				'label' => 'Activer le paiement en 12 fois',
				'type' => 'checkbox',
				'description' => 'Cette option laissera le choix au payeur de réaliser son paiement en une ou douze fois.',
				'default' => 'no',
				'desc_tip' => true,
			),
			'title' => array(
				'title' => 'Titre',
				'type' => 'text',
				'description' => 'Le titre du moyen de paiement qui s\'affichera pendant le checkout.',
				'default' => 'Payer par carte bancaire avec HelloAsso',
				'custom_attributes' => array(
					'readonly' => 'readonly'
				),
				'desc_tip' => true,
			),
			'testmode' => array(
				'title' => 'Test mode',
				'label' => 'Activer le mode test',
				'type' => 'checkbox',
				'description' => 'Activer le mode test pour le paiement HelloAsso.',
				'default' => 'false',
				'desc_tip' => true,
			),
		);
	}

	public function process_admin_options()
	{
		parent::process_admin_options();

		if ($this->get_option('testmode') === 'yes') {
			$client_id = HELLOASSO_WOOCOMMERCE_CLIENT_ID_TEST;
			$client_secret = HELLOASSO_WOOCOMMERCE_CLIENT_SECRET_TEST;
			$api_url = HELLOASSO_WOOCOMMERCE_API_URL_TEST;
			$api_url_auth = HELLOASSO_WOOCOMMERCE_AUTH_URL_TEST;
		} else {
			$client_id = HELLOASSO_WOOCOMMERCE_CLIENT_ID_PROD;
			$client_secret = HELLOASSO_WOOCOMMERCE_CLIENT_SECRET_PROD;
			$api_url = HELLOASSO_WOOCOMMERCE_API_URL_PROD;
			$api_url_auth = HELLOASSO_WOOCOMMERCE_AUTH_URL_PROD;
		}

		// $isConnected = false;
		// if (get_option('helloasso_access_token_asso')) {
		// 	$isConnected = true;
		// }

		if (	$this->isConnected && get_option('helloasso_testmode') == $this->get_option('testmode')) {
			return;
		}

		delete_option('helloasso_access_token');
		delete_option('helloasso_refresh_token');
		delete_option('helloasso_token_expires_in');
		delete_option('helloasso_refresh_token_expires_in');
		delete_option('helloasso_code_verifier');
		delete_option('helloasso_state');
		delete_option('helloasso_authorization_url');
		delete_option('helloasso_organization_slug');
		delete_option('helloasso_pending_organization_slug');
		delete_option('helloasso_access_token_asso');
		delete_option('helloasso_refresh_token_asso');
		delete_option('helloasso_token_expires_in_asso');
		delete_option('helloasso_refresh_token_expires_in_asso');
		delete_option('helloasso_webhook_url');

		if (get_option('helloasso_testmode')) {
			update_option('helloasso_testmode', $this->get_option('testmode'));
		} else {
			add_option('helloasso_testmode', $this->get_option('testmode'));
		}

		if ($this->get_option('enabled') !== 'yes') {
			return;
		}

		helloasso_get_oauth_token($client_id, $client_secret, $api_url);

		$nonce = wp_create_nonce('helloasso_connect_return');
		$return_url = get_site_url() . '/wc-api/helloasso?nonce=' . $nonce;
		$redirect_uri_encode = urlencode($return_url);

		$code_challenge = helloasso_generate_pkce();
		$state = bin2hex(random_bytes(32));

		if (get_option('helloasso_state')) {
			update_option('helloasso_state', $state);
		} else {
			add_option('helloasso_state', $state);
		}

		$authorization_url = $api_url_auth . "authorize?client_id=$client_id&redirect_uri=$redirect_uri_encode&code_challenge=$code_challenge&code_challenge_method=S256&state=$state";

		add_option('helloasso_authorization_url', $authorization_url);

		wp_redirect($authorization_url);
		exit;
	}

	public function validate_fields()
	{
		if (isset($_GET['pay_for_order'])) {
			return true;
		}

		if (isset($_POST['billing_first_name']) && isset($_POST['billing_last_name']) && isset($_POST['billing_email'])) {
			if (!isset($_POST['woocommerce-process-checkout-nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woocommerce-process-checkout-nonce'])), 'woocommerce-process_checkout')) {
				wc_add_notice('La commande ne peut être finalisé', 'error');
			}

			$firstName = sanitize_text_field(wp_unslash($_POST['billing_first_name']));
			$lastName = sanitize_text_field(wp_unslash($_POST['billing_last_name']));
			$email = sanitize_text_field(wp_unslash($_POST['billing_email']));
		} else {
			// GET request payload json
			$json = file_get_contents('php://input');
			$data = json_decode($json, true);


			$firstName = $data['billing_address']['first_name'];
			$lastName = $data['billing_address']['last_name'];
			$email = $data['billing_address']['email'];
		}

		$firstName = $this->normalize_payer_name($firstName);
		$lastName = $this->normalize_payer_name($lastName);

		if (preg_match('/(.)\1{2,}/', $firstName)) {
			wc_add_notice('Le prénom ne doit pas contenir 3 caractères répétitifs', 'error');
			return false;
		}

		if (preg_match('/(.)\1{2,}/', $lastName)) {
			wc_add_notice('Le nom ne doit pas contenir 3 caractères répétitifs', 'error');
			return false;
		}

		if (preg_match('/[0-9]/', $firstName)) {
			wc_add_notice('Le prénom ne doit pas contenir de chiffre', 'error');
			return false;
		}

		if (preg_match('/[0-9]/', $lastName)) {
			wc_add_notice('Le nom ne doit pas contenir de chiffre', 'error');
			return false;
		}

		// remove_accents() pour que les voyelles accentuées (é, ô, ý...) comptent comme des voyelles
		if (preg_match('/[aeiouy]/i', remove_accents($firstName)) === 0) {
			wc_add_notice('Le prénom doit contenir au moins une voyelle', 'error');
			return false;
		}

		if (preg_match('/[aeiouy]/i', remove_accents($lastName)) === 0) {
			wc_add_notice('Le nom doit contenir au moins une voyelle', 'error');
			return false;
		}

		$forbiddenNames = array('firstname', 'lastname', 'unknown', 'first_name', 'last_name', 'anonyme', 'user', 'admin', 'name', 'nom', 'prénom', 'test');
		$lowerFirstName = wc_strtolower($firstName);
		$lowerLastName = wc_strtolower($lastName);

		if (in_array($lowerFirstName, $forbiddenNames, true)) {
			wc_add_notice('Le prénom ne peut pas être ' . $firstName, 'error');
			return false;
		}

		if (in_array($lowerLastName, $forbiddenNames, true)) {
			wc_add_notice('Le nom ne peut pas être ' . $lastName, 'error');
			return false;
		}

		// Toutes les lettres de l'alphabet latin (é, œ, Ł, Ş, Đ, ễ…) et les accents combinants, apostrophe, espace et tiret
		$forbiddenCharacters = '/[^\p{Latin}\p{M}\' -]/u';

		if (preg_match($forbiddenCharacters, $firstName)) {
			wc_add_notice('Le prénom ne doit pas contenir de caractères spéciaux ni de caractères n\'appartenant pas à l\'alphabet latin', 'error');
			return false;
		}

		if (preg_match($forbiddenCharacters, $lastName)) {
			wc_add_notice('Le nom ne doit pas contenir de caractères spéciaux ni de caractères n\'appartenant pas à l\'alphabet latin', 'error');
			return false;
		}

		if ($lowerFirstName === $lowerLastName) {
			wc_add_notice('Le prénom et le nom ne peuvent pas être identiques', 'error');
			return false;
		}

		if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
			wc_add_notice('L\'email n\'est pas valide', 'error');
			return false;
		}

		return true;
	}

	private function normalize_payer_name($name)
	{
		$name = trim((string) $name);

		// Accents décomposés (é = e + accent, fréquent en copier-coller depuis macOS) recomposés si l'extension intl est là
		if (class_exists('Normalizer')) {
			$normalized = \Normalizer::normalize($name, \Normalizer::FORM_C);
			if (is_string($normalized)) {
				$name = $normalized;
			}
		}

		// Variantes d'apostrophe (’ inséré par iOS/macOS, ‘, ʼ, ´, `) ramenées à l'apostrophe droite
		return str_replace(array('’', '‘', 'ʼ', '´', '`'), '\'', $name);
	}

	private function get_api_error_message($response_data)
	{
		if (!is_object($response_data) || empty($response_data->errors)) {
			return '';
		}

		// errors peut être une liste d'objets {code, message} ou un objet {champ: [messages]}
		foreach ((array) $response_data->errors as $error) {
			if (is_object($error)) {
				$message = isset($error->message) ? $error->message : '';
			} elseif (is_array($error)) {
				$message = reset($error);
			} else {
				$message = $error;
			}

			if (is_string($message) && trim($message) !== '') {
				return sanitize_text_field($message);
			}
		}

		return '';
	}

	// Date de l'échéance prélevée dans $months mois : même jour qu'aujourd'hui, ramené au 27 car l'API refuse les échéances après le 27.
	// À l'heure de Paris, celle de l'API, pour viser le même « mois suivant » qu'elle.
	private function get_installment_date($months)
	{
		$date = new \DateTime('now', new \DateTimeZone('Europe/Paris'));
		$day = min((int) $date->format('j'), 27);

		// Partir du 1er du mois évite que « 31 janvier + 1 mois » tombe en mars
		$date->modify('first day of this month')->modify('+' . $months . ' month');

		return $date->format('Y-m-') . sprintf('%02d', $day);
	}

	public function process_payment($order_id)
	{
		helloasso_log_info('Début du traitement de paiement', array(
			'order_id' => $order_id,
			'user_id' => get_current_user_id(),
			'payment_method' => 'helloasso'
		));

		$order = wc_get_order($order_id);

		if (!$order) {
			helloasso_log_error('Commande introuvable', array('order_id' => $order_id));
			return array('result' => 'failure', 'messages' => 'Commande introuvable');
		}

		$bearerToken = helloasso_refresh_token_asso();
		if (!$bearerToken) {
			helloasso_log_error('Impossible d\'obtenir un token association valide', array('order_id' => $order_id));
			$order->add_order_note('Échec HelloAsso : token invalide ou expiré. Reconnectez le plugin dans WooCommerce → Réglages → Paiements → HelloAsso.');
			$order->save();
			wc_add_notice('Le paiement HelloAsso n\'est pas disponible pour le moment. Veuillez réessayer ou choisir un autre moyen de paiement.', 'error');
			return array('result' => 'failure');
		}

		helloasso_log_info('Récupération des données client', array(
			'order_id' => $order_id,
			'order_status' => $order->get_status(),
			'order_total' => $order->get_total()
		));

		if (isset($_GET['pay_for_order'])) {
			$firstName = $order->get_billing_first_name();
			$lastName = $order->get_billing_last_name();
			$email = $order->get_billing_email();
			$adress = $order->get_billing_address_1();
			$city = $order->get_billing_city();
			$zipCode = $order->get_billing_postcode();
			$countryIso = helloasso_convert_country_code($order->get_billing_country());
			$company = $order->get_billing_company();

			helloasso_log_debug('Données client récupérées depuis la commande existante', array(
				'first_name' => $firstName,
				'last_name' => $lastName,
				'email' => $email,
				'country' => $countryIso
			));
		} else {
			if (isset($_POST['billing_first_name'])) {
				if (!isset($_POST['woocommerce-process-checkout-nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['woocommerce-process-checkout-nonce'])), 'woocommerce-process_checkout')) {
					helloasso_log_error('Nonce invalide lors du checkout', array('order_id' => $order_id));
					wc_add_notice('La commande ne peut être finalisé', 'error');
				}

				if (isset($_POST['billing_first_name'])) {
					$firstName = sanitize_text_field(wp_unslash($_POST['billing_first_name']));
				} else {
					$firstName = '';
				}

				if (isset($_POST['billing_last_name'])) {
					$lastName = sanitize_text_field(wp_unslash($_POST['billing_last_name']));
				} else {
					$lastName = '';
				}

				if (isset($_POST['billing_email'])) {
					$email = sanitize_text_field(wp_unslash($_POST['billing_email']));
				} else {
					$email = '';
				}

				if (isset($_POST['billing_address_1'])) {
					$adress = sanitize_text_field(wp_unslash($_POST['billing_address_1']));
				} else {
					$adress = '';
				}

				if (isset($_POST['billing_city'])) {
					$city = sanitize_text_field(wp_unslash($_POST['billing_city']));
				} else {
					$city = '';
				}

				if (isset($_POST['billing_postcode'])) {
					$zipCode = sanitize_text_field(wp_unslash($_POST['billing_postcode']));
				} else {
					$zipCode = '';
				}

				if (isset($_POST['billing_country'])) {
					$countryIso = helloasso_convert_country_code(sanitize_text_field(wp_unslash($_POST['billing_country'])));
				} else {
					$countryIso = '';
				}

				if (isset($_POST['billing_company'])) {
					$company = sanitize_text_field(wp_unslash($_POST['billing_company']));
				} else {
					$company = '';
				}

				helloasso_log_debug('Données client récupérées depuis POST', array(
					'first_name' => $firstName,
					'last_name' => $lastName,
					'email' => $email,
					'country' => $countryIso
				));
			} else {
				$json = file_get_contents('php://input');
				$data = json_decode($json, true);

				$firstName = $data['billing_address']['first_name'];
				$lastName = $data['billing_address']['last_name'];
				$email = $data['billing_address']['email'];
				$adress = $data['billing_address']['address_1'];
				$city = $data['billing_address']['city'];
				$zipCode = $data['billing_address']['postcode'];
				$countryIso = helloasso_convert_country_code($data['billing_address']['country']);
				$company = $data['billing_address']['company'];

				helloasso_log_debug('Données client récupérées depuis JSON', array(
					'first_name' => $firstName,
					'last_name' => $lastName,
					'email' => $email,
					'country' => $countryIso
				));
			}
		}

		$firstName = $this->normalize_payer_name($firstName);
		$lastName = $this->normalize_payer_name($lastName);

		$items = $order->get_items();
		$total = $order->get_total();

		helloasso_log_info('Préparation des données de paiement', array(
			'order_id' => $order_id,
			'total' => $total,
			'items_count' => count($items)
		));

		$woocommerceOrderId = $order_id;
		$userId = $order->get_user_id();
		$nonce = wp_create_nonce('helloasso_order');
		$backUrlOrder = wc_get_checkout_url();
		$errorUrlOrder = get_site_url() . '/wc-api/helloasso_order?type=error&order_id=' . $woocommerceOrderId . '&nonce=' . $nonce;
		$returnUrlOrder = get_site_url() . '/wc-api/helloasso_order?type=return&order_id=' . $woocommerceOrderId . '&nonce=' . $nonce;

		$cartBeautifulFormat = array();

		foreach ($items as $item) {
			$product = $item->get_product();
			$cartBeautifulFormat[] = array(
				'name' => $product->get_name(),
				'quantity' => $item->get_quantity(),
				'price' => $item->get_total()
			);
		}

		$totalCents = (int) round($total * 100);

		$data = array(
			'totalAmount' => $totalCents,
			'initialAmount' => $totalCents,
			'itemName' => 'Commande Woocommerce ' . $woocommerceOrderId,
			'backUrl' => $backUrlOrder,
			'errorUrl' => $errorUrlOrder,
			'returnUrl' => $returnUrlOrder,
			'containsDonation' => false,
			'payer' => array(
				'firstName' => $firstName,
				'lastName' => $lastName,
				'email' => $email,
				'address' => $adress,
				'city' => $city,
				'zipCode' => $zipCode,
				'country' => $countryIso,
				'companyName' => $company,
			),
			'metadata' => array(
				'reference' => $woocommerceOrderId,
				'libelle' => 'Commande Woocommerce ' . $woocommerceOrderId,
				'userId' => $userId,
				'cart' => $cartBeautifulFormat
			)
		);

		$payment_type = 'one_time';
		if ($this->get_option('multi_3_enabled') === 'yes' || $this->get_option('multi_12_enabled') === 'yes') {

			if (isset($_POST['payment_data']) && isset($_POST['payment_data']['payment_type'])) {
				$payment_type = sanitize_text_field($_POST['payment_data']['payment_type']);
			} elseif (isset($_POST['payment_type'])) {
				$payment_type = sanitize_text_field($_POST['payment_type']);
			} elseif (isset($_POST['helloasso_payment_type'])) {
				$payment_type = sanitize_text_field($_POST['helloasso_payment_type']);
			} elseif (isset($_POST['paymentMethodData']) && isset($_POST['paymentMethodData']['payment_type'])) {
				$payment_type = sanitize_text_field($_POST['paymentMethodData']['payment_type']);
			}

			if (empty($payment_type) || $payment_type === 'one_time') {
				$input = file_get_contents('php://input');
				$request = json_decode($input, true);

				if ($request) {
					if (isset($request['payment_data']) && isset($request['payment_data']['payment_type'])) {
						$payment_type = sanitize_text_field($request['payment_data']['payment_type']);
					} elseif (isset($request['paymentMethodData']) && isset($request['paymentMethodData']['payment_type'])) {
						$payment_type = sanitize_text_field($request['paymentMethodData']['payment_type']);
					} elseif (isset($request['meta']) && isset($request['meta']['paymentMethodData']) && isset($request['meta']['paymentMethodData']['payment_type'])) {
						$payment_type = sanitize_text_field($request['meta']['paymentMethodData']['payment_type']);
					} else {
						$payment_type = helloasso_find_payment_type_recursive($request);
					}
				}
			}

			helloasso_log_info('Type de paiement détecté', array(
				'order_id' => $order_id,
				'payment_type' => $payment_type,
				'multi_3_enabled' => $this->get_option('multi_3_enabled'),
				'multi_12_enabled' => $this->get_option('multi_12_enabled')
			));

			// Le type de paiement vient du navigateur : le 3 fois et le 12 fois ne sont acceptés que si l'association a activé cette option précise
			$multi_3_refused = $payment_type === 'three_times' && $this->get_option('multi_3_enabled') !== 'yes';
			$multi_12_refused = $payment_type === 'twelve_times' && $this->get_option('multi_12_enabled') !== 'yes';

			if ($multi_3_refused || $multi_12_refused) {
				$refused_label = $multi_3_refused ? '3 fois' : '12 fois';

				helloasso_log_error('Paiement en plusieurs fois refusé : option non activée', array(
					'order_id' => $order_id,
					'payment_type' => $payment_type
				));
				$order->add_order_note(sprintf('Échec HelloAsso : paiement en %s demandé alors que cette option n\'est pas activée.', $refused_label));
				$order->save();
				wc_add_notice(sprintf('Le paiement en %s n\'est pas disponible sur cette boutique. Veuillez choisir un autre mode de paiement.', $refused_label), 'error');
				return array('result' => 'failure');
			}

			$order->update_meta_data('helloasso_payment_type', $payment_type === 'three_times' ? '3 fois (prochaine écheance à suivre sur HelloAsso)' : ($payment_type === 'twelve_times' ? '12 fois (prochaine écheance à suivre sur HelloAsso)' : 'une fois'));

		
			$order->save();

			if ($payment_type === 'three_times') {
				$secondAmount = (int) floor($totalCents / 3);
				$thirdAmount = (int) floor($totalCents / 3);
				$firstAmount = $totalCents - $secondAmount - $thirdAmount;

				$secondDate = $this->get_installment_date(1);
				$thirdDate = $this->get_installment_date(2);

				$data['initialAmount'] = $firstAmount;

				$data['terms'] = [
					[
						'date' => $secondDate,
						'amount' => $secondAmount,
					],
					[
						'date' => $thirdDate,
						'amount' => $thirdAmount,
					],
				];

				helloasso_log_info('Paiement en 3 fois configuré', array(
					'order_id' => $order_id,
					'first_amount' => $firstAmount,
					'second_amount' => $secondAmount,
					'third_amount' => $thirdAmount
				));
			} elseif ($payment_type === 'twelve_times') {
				$monthlyAmount = (int) floor($totalCents / 12);
				$firstAmount = $totalCents - ($monthlyAmount * 11);

				$data['initialAmount'] = $firstAmount;

				$data['terms'] = [];

				for ($i = 1; $i <= 11; $i++) {
					$paymentDate = $this->get_installment_date($i);
					$data['terms'][] = [
						'date' => $paymentDate,
						'amount' => $monthlyAmount,
					];
				}

				helloasso_log_info('Paiement en 12 fois configuré', array(
					'order_id' => $order_id,
					'first_amount' => $firstAmount,
					'monthly_amount' => $monthlyAmount
				));
			}
		}
		$payment_type_translated = $payment_type === 'three_times' ? '3 fois' : ($payment_type === 'twelve_times' ? '12 fois' : 'une fois');
		$order->add_order_note(
			sprintf(
				'Paiement HelloAsso initié.<br> Type: %s',
				$payment_type_translated
			)
		);
		$isInTestMode = get_option('helloasso_testmode');

		helloasso_log_info('Configuration API HelloAsso', array(
			'order_id' => $order_id,
			'test_mode' => $isInTestMode,
			'has_token' => !empty($bearerToken),
			'organization_slug' => get_option('helloasso_organization_slug')
		));

		if ('yes' === $isInTestMode) {
			$api_url = HELLOASSO_WOOCOMMERCE_API_URL_TEST;
		} else {
			$api_url = HELLOASSO_WOOCOMMERCE_API_URL_PROD;
		}

		$url = $api_url . 'v5/organizations/' . get_option('helloasso_organization_slug') . '/checkout-intents';

		helloasso_log_info('Appel API HelloAsso', array(
			'order_id' => $order_id,
			'url' => $url,
			'api_url' => $api_url
		));

		$response = wp_remote_post($url, helloasso_get_args_post_token($data, $bearerToken));

		if (is_wp_error($response)) {
			helloasso_log_error('Erreur lors de l\'appel API HelloAsso', array(
				'order_id' => $order_id,
				'error' => $response->get_error_message(),
				'error_code' => $response->get_error_code()
			));
			$order->add_order_note('Échec HelloAsso : erreur réseau lors de la création du paiement.');
			$order->save();
			wc_add_notice('Le paiement n\'a pas pu être initié. Veuillez réessayer.', 'error');
			return array('result' => 'failure');
		}

		$response_body = wp_remote_retrieve_body($response);
		$response_code = wp_remote_retrieve_response_code($response);
		$response_data = json_decode($response_body);

		helloasso_log_info('Réponse API HelloAsso reçue', array(
			'order_id' => $order_id,
			'response_code' => $response_code,
			'response_body_length' => strlen($response_body),
		));

		if ($response_code !== 200 || !$response_data || empty($response_data->redirectUrl)) {
			helloasso_log_error('Erreur API HelloAsso', array(
				'order_id' => $order_id,
				'response_code' => $response_code,
				'response_body' => $response_body
			));
			$order->add_order_note(sprintf('Échec HelloAsso : impossible de créer le paiement (HTTP %s).', $response_code));
			$order->save();

			// Une erreur de validation (ex : nom du payeur refusé) est exploitable par le donateur, on la lui remonte
			$api_error_message = in_array($response_code, array(400, 422), true) ? $this->get_api_error_message($response_data) : '';
			wc_add_notice($api_error_message ?: 'Le paiement n\'a pas pu être initié. Veuillez réessayer.', 'error');
			return array('result' => 'failure');
		}

		helloasso_log_info('Paiement traité avec succès', array(
			'order_id' => $order_id,
			'redirect_url' => $response_data->redirectUrl
		));

		$order->save();

		return array(
			'result' => 'success',
			'redirect' => $response_data->redirectUrl
		);
	}
}
