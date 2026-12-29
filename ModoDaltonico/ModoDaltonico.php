<?php
/**
 * Plugin "Modo Daltónico" para MantisBT.
 *
 * Aplica filtros de corrección de color (daltonización) sobre la página
 * para usuarios con protanopia, deuteranopia o tritanopia, sin modificar
 * los colores definidos por el tema ni por otros plugins.
 *
 * @package ModoDaltonico
 */

/**
 * Clase principal del plugin.
 */
class ModoDaltonicoPlugin extends MantisPlugin
{
	/**
	 * Tipos de contraste admitidos.
	 *
	 * @var array
	 */
	public static $contrast_types = array( 'protanopia', 'deuteranopia', 'tritanopia' );

	/**
	 * Metadatos del plugin.
	 *
	 * @return void
	 */
	public function register() {
		$this->name = plugin_lang_get( 'nombre' );
		$this->description = plugin_lang_get( 'descripcion' );
		$this->page = 'config';

		$this->version = '1.0.0';
		$this->requires = array(
			'MantisCore' => '2.0.0',
		);

		$this->author = 'Equipo Modo Daltónico';
		$this->contact = '';
		$this->url = '';
	}

	/**
	 * Valores de configuración por defecto.
	 *
	 * - plugin_enabled: ON = Activar (por defecto) / OFF = Desactivar (RF6).
	 * - default_active: estado inicial del modo cuando el navegador aún no
	 *   tiene nada guardado en localStorage.
	 * - default_contrast: tipo de contraste inicial.
	 *
	 * @return array
	 */
	public function config() {
		return array(
			'plugin_enabled'   => ON,
			'default_active'   => OFF,
			'default_contrast' => 'protanopia',
		);
	}

	/**
	 * El plugin no declara eventos propios.
	 *
	 * @return array
	 */
	public function events() {
		return array();
	}

	/**
	 * Enganches a eventos del núcleo.
	 *
	 * @return array
	 */
	public function hooks() {
		return array(
			'EVENT_MENU_MAIN'        => 'menu_main',
			'EVENT_LAYOUT_RESOURCES' => 'layout_resources',
		);
	}

	/**
	 * Instalación: no requiere esquema de base de datos.
	 *
	 * @return boolean
	 */
	public function install() {
		return true;
	}

	/**
	 * Desinstalación: elimina la configuración guardada.
	 *
	 * @return void
	 */
	public function uninstall() {
		foreach( array_keys( $this->config() ) as $t_key ) {
			plugin_config_delete( $t_key );
		}
	}

	/**
	 * Enlace a la configuración en el menú principal (solo administradores
	 * de plugins).
	 *
	 * @return array
	 */
	public function menu_main() {
		return array(
			array(
				'title'        => plugin_lang_get( 'configuracion' ),
				'access_level' => config_get( 'manage_plugin_threshold' ),
				'url'          => plugin_page( 'config' ),
				'icon'         => 'fa-eye',
			),
		);
	}

	/**
	 * Inserta CSS, JS y la configuración (vía atributo de datos, sin
	 * JavaScript en línea para cumplir CSP).
	 *
	 * @return void
	 */
	public function layout_resources() {
		if( ON != plugin_config_get( 'plugin_enabled' ) ) {
			return;
		}

		$t_contrast = plugin_config_get( 'default_contrast' );
		if( !in_array( $t_contrast, self::$contrast_types, true ) ) {
			$t_contrast = 'protanopia';
		}

		$t_strings = array();
		$t_keys = array(
			'nombre', 'activar', 'desactivar', 'protanopia', 'deuteranopia',
			'tritanopia', 'modo_activo', 'modo_inactivo', 'indicador_activo',
			'boton_ayuda', 'selector_etiqueta', 'selector_ayuda',
		);
		foreach( $t_keys as $t_key ) {
			$t_strings[$t_key] = plugin_lang_get( $t_key );
		}

		$t_config = array(
			'initialActive' => ON == plugin_config_get( 'default_active' ),
			'contrastType'  => $t_contrast,
			'toggleUrl'     => plugin_page( 'toggle' ),
			'toggleToken'   => form_security_token( 'plugin_ModoDaltonico_toggle' ),
			'activeLabel'   => plugin_lang_get( 'modo_activo' ),
			'inactiveLabel' => plugin_lang_get( 'modo_inactivo' ),
			'strings'       => $t_strings,
		);

		echo '<meta name="modo-daltonico-config" content="'
			. string_attribute( json_encode( $t_config ) ) . '" />', "\n";
		echo '<link rel="stylesheet" type="text/css" href="'
			. string_attribute( plugin_file( 'modoDaltonico.css' ) ) . '" />', "\n";
		echo '<script type="text/javascript" defer="defer" src="'
			. string_attribute( plugin_file( 'modoDaltonico.js' ) ) . '"></script>', "\n";
	}
}
