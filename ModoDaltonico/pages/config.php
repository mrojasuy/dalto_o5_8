<?php
/**
 * Página de configuración global del plugin Modo Daltónico.
 *
 * GET: muestra el formulario. POST: valida CSRF, guarda y redirige.
 *
 * @package ModoDaltonico
 */

require_api( 'access_api.php' );
require_api( 'authentication_api.php' );
require_api( 'config_api.php' );
require_api( 'form_api.php' );
require_api( 'gpc_api.php' );
require_api( 'print_api.php' );

auth_reauthenticate();
access_ensure_global_level( config_get( 'manage_plugin_threshold' ) );

$t_form_name = 'plugin_ModoDaltonico_config';
$t_types = ModoDaltonicoPlugin::$contrast_types;

if( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
	form_security_validate( $t_form_name );

	$t_enabled = gpc_get_int( 'plugin_enabled', ON );
	$t_default_active = gpc_get_int( 'default_active', OFF );
	$t_contrast = gpc_get_string( 'default_contrast', 'protanopia' );

	$t_enabled = ( ON == $t_enabled ) ? ON : OFF;
	$t_default_active = ( ON == $t_default_active ) ? ON : OFF;
	if( !in_array( $t_contrast, $t_types, true ) ) {
		trigger_error( ERROR_GENERIC, ERROR );
	}

	plugin_config_set( 'plugin_enabled', $t_enabled );
	plugin_config_set( 'default_active', $t_default_active );
	plugin_config_set( 'default_contrast', $t_contrast );

	form_security_purge( $t_form_name );
	print_header_redirect( plugin_page( 'config', true ) );
}

$t_enabled = (int)plugin_config_get( 'plugin_enabled' );
$t_default_active = (int)plugin_config_get( 'default_active' );
$t_contrast = plugin_config_get( 'default_contrast' );

layout_page_header( plugin_lang_get( 'configuracion' ) );
layout_page_begin( 'manage_overview_page.php' );
print_manage_menu( 'manage_plugin_page.php' );
?>

<div class="col-md-12 col-xs-12">
	<div class="space-10"></div>
	<div class="form-container">
		<form id="modo-daltonico-config-form" method="post" action="<?php echo plugin_page( 'config' ) ?>">
			<?php echo form_security_field( $t_form_name ) ?>
			<div class="widget-box widget-color-blue2">
				<div class="widget-header widget-header-small">
					<h4 class="widget-title lighter">
						<?php
						if( function_exists( 'print_icon' ) ) {
							print_icon( 'fa-eye', 'ace-icon' );
						} else {
							echo '<i class="fa fa-eye ace-icon"></i>';
						}
						?>
						<?php echo string_display_line( plugin_lang_get( 'nombre' ) . ': ' . plugin_lang_get( 'configuracion' ) ) ?>
					</h4>
				</div>
				<div class="widget-body">
					<div class="widget-main no-padding">
						<div class="table-responsive">
							<table class="table table-bordered table-condensed table-striped">
								<tr>
									<th class="category width-40">
										<?php echo string_display_line( plugin_lang_get( 'estado_plugin' ) ) ?>
										<br /><span class="small"><?php echo string_display_line( plugin_lang_get( 'estado_plugin_ayuda' ) ) ?></span>
									</th>
									<td>
										<label>
											<input type="radio" class="ace" name="plugin_enabled" value="<?php echo ON ?>" <?php check_checked( $t_enabled, ON ) ?> />
											<span class="lbl"> <?php echo string_display_line( plugin_lang_get( 'activar' ) ) ?></span>
										</label>
										&nbsp;&nbsp;
										<label>
											<input type="radio" class="ace" name="plugin_enabled" value="<?php echo OFF ?>" <?php check_checked( $t_enabled, OFF ) ?> />
											<span class="lbl"> <?php echo string_display_line( plugin_lang_get( 'desactivar' ) ) ?></span>
										</label>
									</td>
								</tr>
								<tr>
									<th class="category">
										<?php echo string_display_line( plugin_lang_get( 'activo_por_defecto' ) ) ?>
										<br /><span class="small"><?php echo string_display_line( plugin_lang_get( 'activo_por_defecto_ayuda' ) ) ?></span>
									</th>
									<td>
										<label>
											<input type="radio" class="ace" name="default_active" value="<?php echo ON ?>" <?php check_checked( $t_default_active, ON ) ?> />
											<span class="lbl"> <?php echo string_display_line( plugin_lang_get( 'activado' ) ) ?></span>
										</label>
										&nbsp;&nbsp;
										<label>
											<input type="radio" class="ace" name="default_active" value="<?php echo OFF ?>" <?php check_checked( $t_default_active, OFF ) ?> />
											<span class="lbl"> <?php echo string_display_line( plugin_lang_get( 'desactivado' ) ) ?></span>
										</label>
									</td>
								</tr>
								<tr>
									<th class="category">
										<label for="md-default-contrast"><?php echo string_display_line( plugin_lang_get( 'tipo_contraste' ) ) ?></label>
										<br /><span class="small"><?php echo string_display_line( plugin_lang_get( 'tipo_contraste_ayuda' ) ) ?></span>
									</th>
									<td>
										<select id="md-default-contrast" name="default_contrast" class="input-sm">
											<?php foreach( $t_types as $t_type ) { ?>
											<option value="<?php echo string_attribute( $t_type ) ?>" <?php check_selected( $t_contrast, $t_type ) ?>>
												<?php echo string_display_line( plugin_lang_get( $t_type ) ) ?>
											</option>
											<?php } ?>
										</select>
									</td>
								</tr>
							</table>
						</div>
					</div>
					<div class="widget-toolbox padding-8 clearfix">
						<input type="submit" class="btn btn-primary btn-white btn-round" value="<?php echo string_attribute( plugin_lang_get( 'guardar' ) ) ?>" />
						<a class="btn btn-white btn-round" href="<?php echo string_attribute( helper_mantis_url( 'manage_plugin_page.php' ) ) ?>">
							<?php echo string_display_line( plugin_lang_get( 'cancelar' ) ) ?>
						</a>
					</div>
				</div>
			</div>
		</form>
	</div>
</div>

<?php
layout_page_end();
