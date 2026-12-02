<?php
/**
 * Widget de Elementor: "Carrusel de notas".
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCE_Elementor_Carrusel extends \Elementor\Widget_Base {

	public function get_name() {
		return 'nce_carrusel';
	}

	public function get_title() {
		return 'Carrusel de notas';
	}

	public function get_icon() {
		return 'eicon-media-carousel';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_style_depends() {
		return array( 'nce-front' );
	}

	public function get_script_depends() {
		return array( 'nce-carrusel' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'nce_contenido', array( 'label' => 'Carrusel de notas' ) );

		$this->add_control( 'de', array(
			'label'   => 'Mostrar',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'options' => array(
				'notas'    => 'Notas',
				'entradas' => 'Entradas del sitio',
			),
			'default' => 'notas',
		) );

		$this->add_control( 'cantidad', array(
			'label'   => 'Cantidad de notas',
			'type'    => \Elementor\Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => 24,
			'default' => 8,
		) );

		$this->add_control( 'tipo', array(
			'label'       => 'Solo de este tipo (opcional)',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'placeholder' => 'caso-de-exito',
			'description' => 'Enlace (slug) del tipo o categoría. Varios, separados por coma.',
		) );

		$this->add_control( 'ancho', array(
			'label'       => 'Ancho máximo de la caja (px)',
			'type'        => \Elementor\Controls_Manager::NUMBER,
			'min'         => 400,
			'max'         => 2400,
			'default'     => 1200,
			'description' => 'El carrusel queda centrado en una caja de este ancho.',
		) );

		$this->add_control( 'fecha', array(
			'label'        => 'Mostrar fecha',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
		) );

		$this->add_control( 'mostrar_titulo', array(
			'label'        => 'Mostrar título de la sección',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => '',
		) );

		$this->add_control( 'titulo', array(
			'label'       => 'Título',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => 'Últimas noticias',
			'description' => 'La última palabra sale en azul oscuro y las demás en celeste.',
			'condition'   => array( 'mostrar_titulo' => 'si' ),
		) );

		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$titulo = ( isset( $s['mostrar_titulo'] ) && 'si' === $s['mostrar_titulo'] && isset( $s['titulo'] ) ) ? $s['titulo'] : '';
		echo nce_html_carrusel( array( // phpcs:ignore WordPress.Security.EscapeOutput
			'titulo'   => $titulo,
			'ancho'    => isset( $s['ancho'] ) && $s['ancho'] ? (int) $s['ancho'] : 1200,
			'de'       => isset( $s['de'] ) ? $s['de'] : 'notas',
			'cantidad' => isset( $s['cantidad'] ) ? (int) $s['cantidad'] : 8,
			'tipo'     => isset( $s['tipo'] ) ? $s['tipo'] : '',
			'fecha'    => ( isset( $s['fecha'] ) && 'si' === $s['fecha'] ) ? 'si' : 'no',
			'extracto' => 'no', // El carrusel muestra solo el título de la nota.
		) );
	}
}
