<?php
/**
 * Widget de Elementor: "Documentos descargables".
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DDC_Elementor_Widget extends \Elementor\Widget_Base {

	public function get_name() {
		return 'ddc_documentos';
	}

	public function get_title() {
		return 'Documentos descargables';
	}

	public function get_icon() {
		return 'eicon-document-file';
	}

	public function get_categories() {
		return array( 'general' );
	}

	public function get_style_depends() {
		return array( 'ddc-front' );
	}

	public function get_script_depends() {
		return array( 'ddc-front' );
	}

	private function opciones_categoria() {
		$op    = array( '' => 'Todas las categorías' );
		$terms = get_terms( array( 'taxonomy' => 'ddc_categoria', 'hide_empty' => false ) );
		if ( ! is_wp_error( $terms ) && $terms ) {
			foreach ( $terms as $t ) {
				$op[ $t->slug ] = $t->name;
			}
		} else {
			foreach ( ddc_categorias_base() as $slug => $nombre ) {
				$op[ $slug ] = $nombre;
			}
		}
		return $op;
	}

	protected function register_controls() {
		$cm = \Elementor\Controls_Manager::class;

		$this->start_controls_section( 'ddc_contenido', array( 'label' => 'Documentos' ) );

		$this->add_control( 'categoria', array(
			'label'   => 'Categoría a mostrar',
			'type'    => $cm::SELECT,
			'options' => $this->opciones_categoria(),
			'default' => '',
		) );

		$this->add_control( 'cantidad', array(
			'label'   => 'Cantidad de documentos',
			'type'    => $cm::NUMBER,
			'min'     => 1,
			'max'     => 100,
			'default' => 20,
		) );

		$this->add_control( 'orden', array(
			'label'   => 'Orden',
			'type'    => $cm::SELECT,
			'options' => array(
				'manual'     => 'Manual (campo Orden de cada documento)',
				'recientes'  => 'Más recientes primero',
				'antiguos'   => 'Más antiguos primero',
				'alfabetico' => 'Alfabético',
			),
			'default' => 'manual',
		) );

		$this->add_control( 'por_pagina', array(
			'label'       => 'Documentos por página',
			'type'        => $cm::NUMBER,
			'min'         => 0,
			'max'         => 100,
			'default'     => 10,
			'description' => '0 = sin paginación. Los números de página aparecen solos si hay más documentos.',
		) );

		$this->add_control( 'descripcion', array(
			'label'        => 'Mostrar descripción',
			'type'         => $cm::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
			'description'  => 'Texto debajo del título (campo «Descripción» de cada documento).',
		) );

		$this->add_control( 'tipo', array(
			'label'        => 'Mostrar tipo de archivo (PDF)',
			'type'         => $cm::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
		) );

		$this->add_control( 'peso', array(
			'label'        => 'Mostrar peso del archivo',
			'type'         => $cm::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
		) );

		$this->add_control( 'fecha', array(
			'label'        => 'Mostrar fecha de actualización',
			'type'         => $cm::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
		) );

		$this->add_control( 'boton', array(
			'label'   => 'Texto del botón',
			'type'    => $cm::TEXT,
			'default' => 'Descargar',
		) );

		$this->add_control( 'nueva', array(
			'label'        => 'Abrir en pestaña nueva',
			'type'         => $cm::SWITCHER,
			'label_on'     => 'Sí',
			'label_off'    => 'No',
			'return_value' => 'si',
			'default'      => 'si',
		) );

		$this->end_controls_section();

		$this->start_controls_section( 'ddc_estilo', array(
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

		$this->add_control( 'color_boton', array(
			'label'   => 'Color del botón',
			'type'    => $cm::COLOR,
			'default' => '#FFE97A',
		) );

		$this->add_control( 'color_texto', array(
			'label'   => 'Color del texto del botón',
			'type'    => $cm::COLOR,
			'default' => '#1F2E9A',
		) );

		$this->add_control( 'color_icono', array(
			'label'   => 'Color de fondo del icono',
			'type'    => $cm::COLOR,
			'default' => '#C9EBFF',
		) );

		$this->add_control( 'color_pag', array(
			'label'   => 'Color de la paginación',
			'type'    => $cm::COLOR,
			'default' => '#29B6FF',
		) );

		$this->add_control( 'tam_titulo', array(
			'label'   => 'Tamaño de letra del título (px)',
			'type'    => $cm::NUMBER,
			'min'     => 11,
			'max'     => 40,
			'default' => 18,
		) );

		$this->add_control( 'tam_desc', array(
			'label'   => 'Tamaño de letra de la descripción (px)',
			'type'    => $cm::NUMBER,
			'min'     => 9,
			'max'     => 30,
			'step'    => 0.5,
			'default' => 16,
		) );

		$this->add_control( 'tam_meta', array(
			'label'   => 'Tamaño de letra de tipo, peso y fecha (px)',
			'type'    => $cm::NUMBER,
			'min'     => 9,
			'max'     => 30,
			'step'    => 0.5,
			'default' => 16,
		) );

		$this->add_control( 'tam_boton', array(
			'label'   => 'Tamaño de letra del botón (px)',
			'type'    => $cm::NUMBER,
			'min'     => 9,
			'max'     => 30,
			'step'    => 0.5,
			'default' => 16,
		) );

		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		echo ddc_html( array( // phpcs:ignore WordPress.Security.EscapeOutput
			'categoria'   => isset( $s['categoria'] ) ? $s['categoria'] : '',
			'cantidad'    => ! empty( $s['cantidad'] ) ? (int) $s['cantidad'] : 20,
			'orden'       => isset( $s['orden'] ) ? $s['orden'] : 'manual',
			'por_pagina'  => isset( $s['por_pagina'] ) && '' !== $s['por_pagina'] ? (int) $s['por_pagina'] : 10,
			'descripcion' => ( isset( $s['descripcion'] ) && 'si' === $s['descripcion'] ) ? 'si' : 'no',
			'tipo'        => ( isset( $s['tipo'] ) && 'si' === $s['tipo'] ) ? 'si' : 'no',
			'peso'        => ( isset( $s['peso'] ) && 'si' === $s['peso'] ) ? 'si' : 'no',
			'fecha'       => ( isset( $s['fecha'] ) && 'si' === $s['fecha'] ) ? 'si' : 'no',
			'boton'       => isset( $s['boton'] ) ? $s['boton'] : 'Descargar',
			'nueva'       => ( isset( $s['nueva'] ) && 'si' === $s['nueva'] ) ? 'si' : 'no',
			'ancho'       => ! empty( $s['ancho'] ) ? (int) $s['ancho'] : 0,
			'color_boton' => isset( $s['color_boton'] ) ? $s['color_boton'] : '',
			'color_texto' => isset( $s['color_texto'] ) ? $s['color_texto'] : '',
			'color_icono' => isset( $s['color_icono'] ) ? $s['color_icono'] : '',
			'color_pag'   => isset( $s['color_pag'] ) ? $s['color_pag'] : '',
			'tam_titulo'  => ! empty( $s['tam_titulo'] ) ? (float) $s['tam_titulo'] : 18,
			'tam_desc'    => ! empty( $s['tam_desc'] ) ? (float) $s['tam_desc'] : 16,
			'tam_meta'    => ! empty( $s['tam_meta'] ) ? (float) $s['tam_meta'] : 16,
			'tam_boton'   => ! empty( $s['tam_boton'] ) ? (float) $s['tam_boton'] : 16,
		) );
	}
}
