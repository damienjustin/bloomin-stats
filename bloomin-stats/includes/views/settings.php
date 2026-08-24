<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$settings   = BS_Helpers::get_settings();
$all_roles  = wp_roles()->roles;
?>
<div class="wrap bloomin-stats-wrap">
	<h1><?php esc_html_e( 'Réglages — Bloomin Stats', 'bloomin-stats' ); ?></h1>

	<?php settings_errors( 'bloomin_stats_settings' ); ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'bloomin_stats_settings_group' ); ?>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Exclure du suivi', 'bloomin-stats' ); ?></th>
				<td>
					<fieldset>
						<legend class="screen-reader-text"><?php esc_html_e( 'Rôles exclus du suivi', 'bloomin-stats' ); ?></legend>
						<?php foreach ( $all_roles as $role_key => $role ) : ?>
							<label style="display:block;margin-bottom:4px;">
								<input
									type="checkbox"
									name="bloomin_stats_settings[excluded_roles][]"
									value="<?php echo esc_attr( $role_key ); ?>"
									<?php checked( in_array( $role_key, (array) $settings['excluded_roles'], true ) ); ?>
								/>
								<?php echo esc_html( translate_user_role( $role['name'] ) ); ?>
							</label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Les utilisateurs connectés avec l’un de ces rôles ne seront jamais comptabilisés (recommandé : Administrateur).', 'bloomin-stats' ); ?></p>
					</fieldset>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Respecter « Ne pas me suivre »', 'bloomin-stats' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="bloomin_stats_settings[respect_dnt]" value="1" <?php checked( ! empty( $settings['respect_dnt'] ) ); ?> />
						<?php esc_html_e( 'Ignorer les visiteurs ayant activé l’en-tête navigateur « Do Not Track ».', 'bloomin-stats' ); ?>
					</label>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Paramètres d’URL', 'bloomin-stats' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="bloomin_stats_settings[track_query_strings]" value="1" <?php checked( ! empty( $settings['track_query_strings'] ) ); ?> />
						<?php esc_html_e( 'Conserver les paramètres d’URL (?utm_source=...) dans les pages vues.', 'bloomin-stats' ); ?>
					</label>
				</td>
			</tr>

			<tr>
				<th scope="row">
					<label for="bs-retention-days"><?php esc_html_e( 'Durée de conservation', 'bloomin-stats' ); ?></label>
				</th>
				<td>
					<input
						type="number"
						id="bs-retention-days"
						name="bloomin_stats_settings[retention_days]"
						value="<?php echo esc_attr( $settings['retention_days'] ); ?>"
						min="7"
						max="1825"
						class="small-text"
					/>
					<?php esc_html_e( 'jours', 'bloomin-stats' ); ?>
					<p class="description"><?php esc_html_e( 'Les visites plus anciennes sont automatiquement supprimées chaque jour.', 'bloomin-stats' ); ?></p>
				</td>
			</tr>

			<tr>
				<th scope="row"><?php esc_html_e( 'Désinstallation', 'bloomin-stats' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="bloomin_stats_settings[delete_on_uninstall]" value="1" <?php checked( ! empty( $settings['delete_on_uninstall'] ) ); ?> />
						<?php esc_html_e( 'Supprimer définitivement toutes les statistiques et réglages lors de la suppression du plugin.', 'bloomin-stats' ); ?>
					</label>
				</td>
			</tr>
		</table>

		<?php submit_button( __( 'Enregistrer les réglages', 'bloomin-stats' ) ); ?>
	</form>

	<div class="bs-card" style="margin-top:24px;max-width:800px;">
		<h2><?php esc_html_e( 'À propos de la confidentialité', 'bloomin-stats' ); ?></h2>
		<p><?php esc_html_e( 'Bloomin Stats ne dépose aucun cookie et ne stocke jamais d’adresse IP. Chaque visite est identifiée par une empreinte anonyme, recalculée chaque jour à partir d’un secret propre à votre site, ce qui rend impossible le suivi d’un visiteur dans le temps ou son identification. Aucune bannière de consentement RGPD n’est donc nécessaire pour cette mesure d’audience.', 'bloomin-stats' ); ?></p>
	</div>
</div>
