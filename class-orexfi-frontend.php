<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Orexfi_Frontend {
	public static function init() {
		add_shortcode( 'orexfi_research', array( __CLASS__, 'render_research_shortcode' ) );
		add_shortcode( 'orexfi_dashboard', array( __CLASS__, 'render_dashboard_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	public static function register_assets() {
		wp_register_style( 'orexfi-research', OREXFI_URL . 'assets/css/orexfi.css', array(), OREXFI_VERSION );
		wp_register_script( 'orexfi-research', OREXFI_URL . 'assets/js/orexfi.js', array(), OREXFI_VERSION, true );
	}

	private static function enqueue_assets() {
		wp_enqueue_style( 'orexfi-research' );
		wp_enqueue_script( 'orexfi-research' );
		wp_localize_script( 'orexfi-research', 'orexfiResearch', array(
			'endpoint' => esc_url_raw( rest_url( 'orexfi/v1/research' ) ),
			'historyEndpoint' => esc_url_raw( rest_url( 'orexfi/v1/history' ) ),
			'nonce' => wp_create_nonce( 'wp_rest' ),
			'loggedIn' => is_user_logged_in(),
		) );
	}

	public static function render_research_shortcode() {
		self::enqueue_assets();
		ob_start();
		?>
		<div class="orexfi-app">
			<div class="orexfi-heading">
				<span class="orexfi-eyebrow">OREXFI INTELLIGENCE</span>
				<h2>Research smarter. Discover opportunities.</h2>
				<p>Explore markets, understand competitors and evaluate business opportunities with AI-assisted research.</p>
			</div>
			<?php if ( ! is_user_logged_in() ) : ?>
				<div class="orexfi-login-notice"><strong>Sign in to start researching.</strong><p>Research tools are available to registered users.</p><a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>">Log in to continue</a></div>
			<?php else : ?>
				<?php echo self::research_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo self::history_panel(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	public static function render_dashboard_shortcode() {
		self::enqueue_assets();
		ob_start();
		?>
		<div class="orexfi-shell">
			<aside class="orexfi-sidebar">
				<a class="orexfi-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><span class="orexfi-brand-mark">O</span><span>orexfi</span></a>
				<div class="orexfi-side-label">WORKSPACE</div>
				<a class="orexfi-nav-link is-active" href="#orexfi-overview">▦ <span>Overview</span></a>
				<a class="orexfi-nav-link" href="#orexfi-workspace">⌕ <span>New research</span></a>
				<a class="orexfi-nav-link" href="#orexfi-history">◷ <span>Research history</span></a>
				<div class="orexfi-sidebar-bottom">
					<div class="orexfi-side-label">ACCOUNT</div>
					<a class="orexfi-nav-link" href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>">⚙ <span>Account profile</span></a>
					<a class="orexfi-nav-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">↪ <span>Log out</span></a>
				</div>
			</aside>
			<main class="orexfi-main">
				<?php if ( ! is_user_logged_in() ) : ?>
					<div class="orexfi-login-notice"><strong>Welcome to Orexfi.</strong><p>Please log in to access your research dashboard.</p><a href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>">Log in</a></div>
				<?php else : $user = wp_get_current_user(); ?>
					<header class="orexfi-topbar"><span>AI MARKET INTELLIGENCE</span><span class="orexfi-user-chip"><?php echo esc_html( $user->display_name ); ?></span></header>
					<section class="orexfi-welcome" id="orexfi-overview">
						<div><span class="orexfi-eyebrow">YOUR WORKSPACE</span><h1>Good to see you, <?php echo esc_html( $user->display_name ); ?>.</h1><p>What would you like to discover today?</p></div>
						<a class="orexfi-primary-link" href="#orexfi-workspace">Start researching <span>→</span></a>
					</section>
					<div class="orexfi-stat-grid">
						<div class="orexfi-stat-card"><span>PLATFORM ACCESS</span><strong>Free</strong><small>Orexfi research workspace</small></div>
						<div class="orexfi-stat-card"><span>RESEARCH TOOLS</span><strong>04</strong><small>Available research categories</small></div>
						<div class="orexfi-stat-card"><span>REPORT STORAGE</span><strong>Private</strong><small>Your reports belong to your account</small></div>
					</div>
					<section class="orexfi-dashboard-section" id="orexfi-workspace">
						<div class="orexfi-section-heading"><div><span class="orexfi-eyebrow">OREXFI AI TOOLS</span><h2>Start new research</h2></div></div>
						<?php echo self::research_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</section>
					<section class="orexfi-dashboard-section" id="orexfi-history">
						<div class="orexfi-section-heading"><div><span class="orexfi-eyebrow">YOUR LIBRARY</span><h2>Recent research</h2></div><button type="button" class="orexfi-quiet-button" id="orexfi-refresh-history">Refresh history</button></div>
						<?php echo self::history_panel(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</section>
					<footer class="orexfi-footer">Orexfi · Research smarter. Discover opportunities.</footer>
				<?php endif; ?>
			</main>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function research_form() {
		ob_start();
		?>
		<form class="orexfi-form" id="orexfi-form">
			<label for="orexfi-type">Choose a research tool</label>
			<select id="orexfi-type" name="type">
				<option value="market">Market research</option>
				<option value="competitor">Competitor research</option>
				<option value="industry">Industry trends</option>
				<option value="business_idea">Business idea validation</option>
			</select>
			<label for="orexfi-query">Describe what you want to research</label>
			<textarea id="orexfi-query" name="query" rows="5" maxlength="1500" placeholder="Example: Research the electric bicycle market in the United States. Identify target customers, major competitors, trends, opportunities and risks." required></textarea>
			<div class="orexfi-form-footer"><span>Be specific for more useful results. Maximum 1,500 characters.</span><button type="submit" id="orexfi-submit">Generate research <span aria-hidden="true">→</span></button></div>
		</form>
		<div class="orexfi-status" id="orexfi-status" aria-live="polite"></div>
		<section class="orexfi-result-wrap" id="orexfi-result-wrap" hidden><div class="orexfi-result-title"><h3>Your research report</h3><button type="button" id="orexfi-copy">Copy report</button></div><div class="orexfi-result" id="orexfi-result"></div><p class="orexfi-disclaimer">AI-generated research may contain errors. Verify important facts, figures and business decisions independently.</p></section>
		<?php
		return ob_get_clean();
	}

	private static function history_panel() {
		ob_start();
		?>
		<div class="orexfi-history-box">
			<div class="orexfi-history-loading" id="orexfi-history-loading">Loading your research history…</div>
			<div class="orexfi-history-list" id="orexfi-history-list"></div>
			<div class="orexfi-history-empty" id="orexfi-history-empty" hidden>No saved research yet. Your completed reports will appear here.</div>
			<div class="orexfi-history-view" id="orexfi-history-view" hidden><div class="orexfi-result-title"><h3 id="orexfi-history-report-title">Research report</h3><button type="button" id="orexfi-close-history">Close report</button></div><div class="orexfi-result" id="orexfi-history-report"></div></div>
		</div>
		<?php
		return ob_get_clean();
	}
}
