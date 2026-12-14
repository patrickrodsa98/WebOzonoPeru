<?php
/**
 * Widget de Elementor: "Infografías descargables".
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class RCS_Elementor_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'rcs_recursos';
	}

	public function get_title() {
		return 'Infografías descargables';
	}

	public function get_icon() {
		return 'eicon-media-carousel';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_style_depends() {
		return array( 'rcs-front' );
	}

	public function get_script_depends() {
		return array( 'rcs-front' );
	}

	protected function register_controls() {
		$cm = \Elementor\Controls_Manager::class;

		$this->start_controls_section( 'rcs_contenido', array( 'label' => 'Infografías descargables' ) );

		$this->add_control( 'cantidad', array(
			'label'   => 'Cantidad de infografías',
			'type'    => $cm::NUMBER,
			'min'     => 1,
			'max'     => 50,
			'default' => 12,
		) );

		$this->add_control( 'orden', array(
			'label'   => 'Orden',
			'type'    => $cm::SELECT,
			'options' => array(
				'manual'     => 'Manual (campo Orden de cada infografía)',
				'recientes'  => 'Más recientes primero',
				'antiguos'   => 'Más antiguos primero',
				'alfabetico' => 'Alfabético',
			),
			'default' => 'manual',
		) );

		$this->add_control( 'columnas', array(
			'label'   => 'Tarjetas visibles en computadora',
			'type'    => $cm::NUMBER,
			'min'     => 1,
			'max'     => 6,
			'default' => 3,
		) );

		$this->add_control( 'columnas_tablet', array(
			'label'   => 'Tarjetas visibles en tablet',
			'type'    => $cm::NUMBER,
			'min'     => 1,
			'max'     => 4,
			'default' => 2,
		) );

		$this->add_control( 'columnas_movil', array(
			'label'   => 'Tarjetas visibles en celular',
			'type'    => $cm::NUMBER,
			'min'     => 1,
			'max'     => 2,
			'default' => 1,
		) );

		$this->add_control( 'ver_popup', array(
			'label'        => 'El botón «Ver» abre la imagen en una ventana',
			'type'         => $cm::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
		) );

		$this->end_controls_section();

		$this->start_controls_section( 'rcs_estilo', array(
			'label' => 'Estilo',
			'tab'   => $cm::TAB_STYLE,
		) );

		$this->add_control( 'ancho', array(
			'label'   => 'Ancho máximo de la caja (px)',
			'type'    => $cm::NUMBER,
			'min'     => 400,
			'max'     => 2400,
			'default' => 1200,
		) );

		$this->add_control( 'ancho_tarjeta', array(
			'label'       => 'Ancho de cada tarjeta en computadora (px)',
			'type'        => $cm::NUMBER,
			'min'         => 160,
			'max'         => 600,
			'default'     => 235,
			'description' => 'Más bajo = tarjetas más delgadas.',
		) );

		$this->add_control( 'espacio', array(
			'label'   => 'Espacio entre tarjetas (px)',
			'type'    => $cm::NUMBER,
			'min'     => 0,
			'max'     => 120,
			'default' => 18,
		) );

		$this->add_control( 'color_ver', array(
			'label'   => 'Color del botón «Ver»',
			'type'    => $cm::COLOR,
			'default' => '#FFEB7F',
		) );

		$this->add_control( 'color_ver_texto', array(
			'label'   => 'Color del texto de «Ver»',
			'type'    => $cm::COLOR,
			'default' => '#1F2E9A',
		) );

		$this->add_control( 'color_desc', array(
			'label'   => 'Color del botón «Descargar»',
			'type'    => $cm::COLOR,
			'default' => '#D9D9D9',
		) );

		$this->add_control( 'color_desc_texto', array(
			'label'   => 'Color del texto de «Descargar»',
			'type'    => $cm::COLOR,
			'default' => '#1F2E9A',
		) );

		$this->add_control( 'tam_titulo', array(
			'label'   => 'Tamaño de letra del título (px)',
			'type'    => $cm::NUMBER,
			'min'     => 12,
			'max'     => 40,
			'default' => 15,
		) );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo rcs_html( array( // phpcs:ignore WordPress.Security.EscapeOutput
			'cantidad'         => isset( $s['cantidad'] ) ? (int) $s['cantidad'] : 12,
			'orden'            => isset( $s['orden'] ) ? $s['orden'] : 'manual',
			'columnas'         => isset( $s['columnas'] ) ? (int) $s['columnas'] : 3,
			'columnas_tablet'  => isset( $s['columnas_tablet'] ) ? (int) $s['columnas_tablet'] : 2,
			'columnas_movil'   => isset( $s['columnas_movil'] ) ? (int) $s['columnas_movil'] : 1,
			'ancho'            => ! empty( $s['ancho'] ) ? (int) $s['ancho'] : 1200,
			'ancho_tarjeta'    => ! empty( $s['ancho_tarjeta'] ) ? (int) $s['ancho_tarjeta'] : 235,
			'espacio'          => ( isset( $s['espacio'] ) && '' !== $s['espacio'] ) ? (int) $s['espacio'] : 18,
			'color_ver'        => isset( $s['color_ver'] ) ? $s['color_ver'] : '',
			'color_ver_texto'  => isset( $s['color_ver_texto'] ) ? $s['color_ver_texto'] : '',
			'color_desc'       => isset( $s['color_desc'] ) ? $s['color_desc'] : '',
			'color_desc_texto' => isset( $s['color_desc_texto'] ) ? $s['color_desc_texto'] : '',
			'tam_titulo'       => ! empty( $s['tam_titulo'] ) ? (int) $s['tam_titulo'] : 15,
			'ver_popup'        => ( isset( $s['ver_popup'] ) && 'si' === $s['ver_popup'] ) ? 'si' : 'no',
		) );
	}
}
