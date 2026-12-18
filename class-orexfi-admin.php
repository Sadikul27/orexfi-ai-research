<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Orexfi_Admin {
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
	}

	public static function menu() {
		add_options_page( 'Orexfi AI Research', 'Orexfi Research', 'manage_options', 'orexfi-research', array( __CLASS__, 'settings_page' ) );
	}

	public static function register_settings() {
		register_setting( 'orexfi_settings_group', 'orexfi_api_key', array(
			'type' => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default' => '',
		) );
		register_setting( 'orexfi_settings_group', 'orexfi_model', array(
			'type' => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default' => 'gpt-4.1-mini',
		) );
	}

	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		?>
		<div class="wrap">
			<h1>Orexfi AI Research</h1>
			<p>Configure the AI connection. Your API key is stored on the server and is not sent to the browser.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'orexfi_settings_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="orexfi_api_key">OpenAI API key</label></th>
						<td>
							<input type="password" id="orexfi_api_key" name="orexfi_api_key" value="<?php echo esc_attr( get_option( 'orexfi_api_key', '' ) ); ?>" class="regular-text" autocomplete="new-password">
							<p class="description">Optional during development. Live AI requests require an API key and separately billed API credits.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="orexfi_model">AI model</label></th>
						<td>
							<input type="text" id="orexfi_model" name="orexfi_model" value="<?php echo esc_attr( get_option( 'orexfi_model', 'gpt-4.1-mini' ) ); ?>" class="regular-text">
						</td>
					</tr>
				</table>
				<?php submit_button( 'Save settings' ); ?>
			</form>
		</div>
		<?php
	}
}
