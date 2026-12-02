<?php
/**
 * Widget de Elementor: "Migración de empresas".
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MGE_Elementor_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'mge_empresas';
	}

	public function get_title() {
		return 'Migración de empresas';
	}

	public function get_icon() {
		return 'eicon-slider-push';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_style_depends() {
		return array( 'mge-front' );
	}

	public function get_script_depends() {
		return array( 'mge-front' );
	}

	protected function register_controls() {
		$cm = \Elementor\Controls_Manager::class;

		$this->start_controls_section( 'mge_contenido', array( 'label' => 'Migración de empresas' ) );

		$this->add_control( 'cantidad', array(
			'label'   => 'Cantidad de empresas',
			'type'    => $cm::NUMBER,
			'min'     => 1,
			'max'     => 50,
			'default' => 8,
		) );

		$this->add_control( 'orden', array(
			'label'   => 'Orden',
			'type'    => $cm::SELECT,
			'options' => array(
				'manual'     => 'Manual (campo Orden de cada empresa)',
				'recientes'  => 'Más recientes primero',
				'antiguas'   => 'Más antiguas primero',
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

		$this->add_control( 'titulo_abierto', array(
			'label'        => 'Mantener el título al abrir la tarjeta',
			'type'         => $cm::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => '',
		) );

		$this->end_controls_section();

		$this->start_controls_section( 'mge_estilo', array(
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
			'default'     => 227,
			'description' => 'Más bajo = tarjetas más delgadas.',
		) );

		$this->add_control( 'espacio', array(
			'label'   => 'Espacio entre tarjetas (px)',
			'type'    => $cm::NUMBER,
			'min'     => 0,
			'max'     => 120,
			'default' => 46,
		) );

		$this->add_control( 'color_panel', array(
			'label'   => 'Color de la franja del título',
			'type'    => $cm::COLOR,
			'default' => '#29B6FF',
		) );

		$this->add_control( 'color_boton', array(
			'label'   => 'Color del botón',
			'type'    => $cm::COLOR,
			'default' => '#FFE45C',
		) );

		$this->add_control( 'color_boton_texto', array(
			'label'   => 'Color del texto del botón',
			'type'    => $cm::COLOR,
			'default' => '#1E2B9B',
		) );

		$this->add_control( 'tam_titulo', array(
			'label'   => 'Tamaño de letra del título (px)',
			'type'    => $cm::NUMBER,
			'min'     => 12,
			'max'     => 40,
			'default' => 15,
		) );

		$this->add_control( 'tam_desc', array(
			'label'   => 'Tamaño de letra del texto (px)',
			'type'    => $cm::NUMBER,
			'min'     => 10,
			'max'     => 28,
			'default' => 13,
		) );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo mge_html( array( // phpcs:ignore WordPress.Security.EscapeOutput
			'cantidad'          => isset( $s['cantidad'] ) ? (int) $s['cantidad'] : 8,
			'orden'             => isset( $s['orden'] ) ? $s['orden'] : 'manual',
			'columnas'          => isset( $s['columnas'] ) ? (int) $s['columnas'] : 3,
			'columnas_tablet'   => isset( $s['columnas_tablet'] ) ? (int) $s['columnas_tablet'] : 2,
			'columnas_movil'    => isset( $s['columnas_movil'] ) ? (int) $s['columnas_movil'] : 1,
			'asomar'            => 'si',
			'titulo_abierto'    => ( isset( $s['titulo_abierto'] ) && 'si' === $s['titulo_abierto'] ) ? 'si' : 'no',
			'ancho'             => ! empty( $s['ancho'] ) ? (int) $s['ancho'] : 1200,
			'espacio'           => ( isset( $s['espacio'] ) && '' !== $s['espacio'] ) ? (int) $s['espacio'] : 46,
			'ancho_tarjeta'     => ! empty( $s['ancho_tarjeta'] ) ? (int) $s['ancho_tarjeta'] : 227,
			'color_panel'       => isset( $s['color_panel'] ) ? $s['color_panel'] : '',
			'color_boton'       => isset( $s['color_boton'] ) ? $s['color_boton'] : '',
			'color_boton_texto' => isset( $s['color_boton_texto'] ) ? $s['color_boton_texto'] : '',
			'tam_titulo'        => ! empty( $s['tam_titulo'] ) ? (int) $s['tam_titulo'] : 15,
			'tam_desc'          => ! empty( $s['tam_desc'] ) ? (int) $s['tam_desc'] : 13,
		) );
	}
}
