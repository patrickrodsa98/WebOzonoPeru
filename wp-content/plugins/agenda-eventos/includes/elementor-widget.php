<?php
/**
 * Widget de Elementor: "Agenda de eventos".
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGE_Elementor_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'age_eventos';
	}

	public function get_title() {
		return 'Agenda de eventos';
	}

	public function get_icon() {
		return 'eicon-calendar';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_style_depends() {
		return array( 'age-front' );
	}

	public function get_script_depends() {
		return array( 'age-front' );
	}

	protected function register_controls() {
		$cm = \Elementor\Controls_Manager::class;

		$this->start_controls_section( 'age_contenido', array( 'label' => 'Eventos' ) );

		$this->add_control( 'mostrar', array(
			'label'   => 'Qué eventos mostrar',
			'type'    => $cm::SELECT,
			'options' => array(
				'proximos' => 'Solo próximos (oculta los que ya pasaron)',
				'todos'    => 'Todos',
			),
			'default' => 'proximos',
		) );

		$this->add_control( 'por_vista', array(
			'label'       => 'Eventos por vista',
			'type'        => $cm::NUMBER,
			'min'         => 1,
			'max'         => 8,
			'default'     => 3,
			'description' => 'Si hay más eventos, aparecen los puntos (dots) para pasar al siguiente grupo.',
		) );

		$this->add_control( 'dots', array(
			'label'   => 'Posición de los puntos (dots)',
			'type'    => $cm::SELECT,
			'options' => array(
				'derecha' => 'Extremo derecho (en vertical)',
				'abajo'   => 'Debajo de la lista',
			),
			'default' => 'derecha',
		) );

		$this->add_control( 'cantidad', array(
			'label'   => 'Máximo de eventos',
			'type'    => $cm::NUMBER,
			'min'     => 1,
			'max'     => 60,
			'default' => 12,
		) );

		$this->add_control( 'mes', array(
			'label'        => 'Mostrar el mes («Junio»)',
			'type'         => $cm::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
		) );

		$this->add_control( 'autoplay', array(
			'label'       => 'Cambiar de grupo solo cada (segundos)',
			'type'        => $cm::NUMBER,
			'min'         => 0,
			'max'         => 30,
			'default'     => 0,
			'description' => '0 = no cambia solo.',
		) );

		$this->add_control( 'vacio', array(
			'label'   => 'Texto si no hay eventos',
			'type'    => $cm::TEXT,
			'default' => 'Próximamente publicaremos nuevos eventos.',
		) );

		$this->end_controls_section();

		$this->start_controls_section( 'age_estilo', array(
			'label' => 'Estilo',
			'tab'   => $cm::TAB_STYLE,
		) );

		$this->add_control( 'ancho', array(
			'label'       => 'Ancho máximo (px)',
			'type'        => $cm::NUMBER,
			'min'         => 0,
			'max'         => 2400,
			'default'     => 0,
			'description' => '0 = ocupa todo el ancho disponible.',
		) );

		$this->add_control( 'color_texto', array(
			'label'   => 'Color del texto',
			'type'    => $cm::COLOR,
			'default' => '#FFFFFF',
		) );

		$this->add_control( 'color_caja', array(
			'label'   => 'Color de la caja de la fecha',
			'type'    => $cm::COLOR,
			'default' => '#FFE97A',
		) );

		$this->add_control( 'color_dia', array(
			'label'   => 'Color del número del día',
			'type'    => $cm::COLOR,
			'default' => '#1F2E9A',
		) );

		$this->add_control( 'tam_mes', array(
			'label'   => 'Tamaño de letra del mes (px)',
			'type'    => $cm::NUMBER,
			'min'     => 12,
			'max'     => 50,
			'default' => 22,
		) );

		$this->add_control( 'tam_dia', array(
			'label'   => 'Tamaño de letra del día (px)',
			'type'    => $cm::NUMBER,
			'min'     => 12,
			'max'     => 60,
			'default' => 28,
		) );

		$this->add_control( 'tam_titulo', array(
			'label'   => 'Tamaño de letra del evento (px)',
			'type'    => $cm::NUMBER,
			'min'     => 11,
			'max'     => 40,
			'default' => 18,
		) );

		$this->add_control( 'tam_meta', array(
			'label'   => 'Tamaño de letra de hora y lugar (px)',
			'type'    => $cm::NUMBER,
			'min'     => 10,
			'max'     => 30,
			'default' => 15,
		) );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo age_html( array( // phpcs:ignore WordPress.Security.EscapeOutput
			'mostrar'     => ( isset( $s['mostrar'] ) && 'todos' === $s['mostrar'] ) ? 'todos' : 'proximos',
			'por_vista'   => ! empty( $s['por_vista'] ) ? (int) $s['por_vista'] : 3,
			'dots'        => ( isset( $s['dots'] ) && 'abajo' === $s['dots'] ) ? 'abajo' : 'derecha',
			'cantidad'    => ! empty( $s['cantidad'] ) ? (int) $s['cantidad'] : 12,
			'mes'         => ( isset( $s['mes'] ) && 'si' === $s['mes'] ) ? 'si' : 'no',
			'autoplay'    => isset( $s['autoplay'] ) ? (int) $s['autoplay'] : 0,
			'vacio'       => isset( $s['vacio'] ) ? $s['vacio'] : '',
			'ancho'       => ! empty( $s['ancho'] ) ? (int) $s['ancho'] : 0,
			'color_texto' => isset( $s['color_texto'] ) ? $s['color_texto'] : '',
			'color_caja'  => isset( $s['color_caja'] ) ? $s['color_caja'] : '',
			'color_dia'   => isset( $s['color_dia'] ) ? $s['color_dia'] : '',
			'tam_mes'     => ! empty( $s['tam_mes'] ) ? (float) $s['tam_mes'] : 22,
			'tam_dia'     => ! empty( $s['tam_dia'] ) ? (float) $s['tam_dia'] : 28,
			'tam_titulo'  => ! empty( $s['tam_titulo'] ) ? (float) $s['tam_titulo'] : 18,
			'tam_meta'    => ! empty( $s['tam_meta'] ) ? (float) $s['tam_meta'] : 15,
		) );
	}
}
