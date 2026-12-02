<?php
/**
 * Widget de Elementor: "Listado de notas" (nota destacada + tarjetas + paginación).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NCE_Elementor_Listado extends \Elementor\Widget_Base {

	public function get_name() {
		return 'nce_listado';
	}

	public function get_title() {
		return 'Listado de notas';
	}

	public function get_icon() {
		return 'eicon-post-list';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_style_depends() {
		return array( 'nce-front' );
	}

	protected function register_controls() {
		$this->start_controls_section( 'nce_listado', array( 'label' => 'Listado de notas' ) );

		$this->add_control( 'destacada', array(
			'label'        => 'Nota destacada (la más reciente, en grande)',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
		) );

		$this->add_control( 'cantidad', array(
			'label'       => 'Tarjetas por página',
			'type'        => \Elementor\Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 48,
			'default'     => 9,
			'description' => 'No cuenta la nota destacada.',
		) );

		$this->add_control( 'columnas', array(
			'label'   => 'Columnas',
			'type'    => \Elementor\Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => 5,
			'default' => 3,
		) );

		$this->add_control( 'de', array(
			'label'   => 'Mostrar',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'options' => array(
				'notas'    => 'Notas',
				'entradas' => 'Entradas del sitio',
			),
			'default' => 'notas',
		) );

		$this->add_control( 'tipo', array(
			'label'       => 'Solo de este tipo (opcional)',
			'type'        => \Elementor\Controls_Manager::TEXT,
			'placeholder' => 'caso-de-exito',
			'description' => 'Enlace (slug) del tipo o categoría. Varios, separados por coma.',
		) );

		$this->add_control( 'orden', array(
			'label'   => 'Orden',
			'type'    => \Elementor\Controls_Manager::SELECT,
			'options' => array(
				'recientes' => 'Más recientes primero',
				'antiguas'  => 'Más antiguas primero',
				'titulo'    => 'Alfabético',
			),
			'default' => 'recientes',
		) );

		$this->add_control( 'paginacion', array(
			'label'        => 'Paginación',
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
		) );

		$this->add_control( 'ancho', array(
			'label'       => 'Ancho máximo de la caja (px)',
			'type'        => \Elementor\Controls_Manager::NUMBER,
			'min'         => 400,
			'max'         => 2400,
			'default'     => 1200,
			'description' => 'El listado queda centrado en una caja de este ancho.',
		) );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo nce_shortcode_notas( array( // phpcs:ignore WordPress.Security.EscapeOutput
			'destacada'  => ( isset( $s['destacada'] ) && 'si' === $s['destacada'] ) ? 'si' : 'no',
			'cantidad'   => isset( $s['cantidad'] ) ? (int) $s['cantidad'] : 9,
			'columnas'   => isset( $s['columnas'] ) ? (int) $s['columnas'] : 3,
			'de'         => isset( $s['de'] ) ? $s['de'] : 'notas',
			'tipo'       => isset( $s['tipo'] ) ? $s['tipo'] : '',
			'orden'      => isset( $s['orden'] ) ? $s['orden'] : 'recientes',
			'paginacion' => ( isset( $s['paginacion'] ) && 'si' === $s['paginacion'] ) ? 'si' : 'no',
			'ancho'      => ( isset( $s['ancho'] ) && $s['ancho'] ) ? (int) $s['ancho'] : 1200,
		) );
	}
}
