<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class Orexfi_DB {
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . 'orexfi_research';
	}

	public static function activate() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			research_type VARCHAR(40) NOT NULL DEFAULT 'market',
			query_text TEXT NOT NULL,
			result LONGTEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY user_id (user_id),
			KEY created_at (created_at)
		) {$charset_collate};";
		dbDelta( $sql );
	}
}
