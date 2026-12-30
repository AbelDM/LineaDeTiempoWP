/**
 * LineaDeTiempoWP — Bloque nativo de Gutenberg (linea-de-tiempo-wp/timeline)
 * Sin necesidad de compilación externa; usa las librerías nativas de WordPress.
 */
(() => {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, RangeControl, ToggleControl } = wp.components;
	const ServerSideRender = wp.serverSideRender;

	const data = window.ldtwpBlockData || {
		timelines: [{ label: 'Todas', value: '' }],
		layouts: [{ label: 'Vertical a dos lados', value: 'vertical-both' }],
		skins: [{ label: 'Moderno', value: 'modern' }],
		animations: [{ label: 'Desvanecer hacia arriba', value: 'fade-up' }],
	};

	const timelineIcon = el(
		'svg',
		{ viewBox: '0 0 24 24', width: 24, height: 24 },
		el('line', { x1: 12, y1: 3, x2: 12, y2: 21, stroke: 'currentColor', strokeWidth: 2 }),
		el('circle', { cx: 12, cy: 6, r: 2.2, fill: 'currentColor' }),
		el('circle', { cx: 12, cy: 12, r: 2.2, fill: 'currentColor' }),
		el('circle', { cx: 12, cy: 18, r: 2.2, fill: 'currentColor' }),
		el('rect', { x: 15.5, y: 4.5, width: 5.5, height: 3, rx: 1, fill: 'currentColor' }),
		el('rect', { x: 3, y: 10.5, width: 5.5, height: 3, rx: 1, fill: 'currentColor' }),
		el('rect', { x: 15.5, y: 16.5, width: 5.5, height: 3, rx: 1, fill: 'currentColor' })
	);

	registerBlockType('linea-de-tiempo-wp/timeline', {
		title: 'LineaDeTiempoWP',
		description: 'Inserta una línea de tiempo interactiva y responsiva con 6 layouts, modo oscuro y filtros en vivo.',
		category: 'widgets',
		icon: timelineIcon,
		keywords: ['timeline', 'linea de tiempo', 'cronologia', 'roadmap', 'historia'],
		edit(props) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps();

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: 'Fuente y Diseño', initialOpen: true },
						el(SelectControl, {
							label: 'Línea de tiempo / Categoría',
							value: attributes.timeline,
							options: data.timelines,
							onChange: (val) => setAttributes({ timeline: val }),
						}),
						el(SelectControl, {
							label: 'Layout',
							value: attributes.layout,
							options: data.layouts,
							onChange: (val) => setAttributes({ layout: val }),
						}),
						el(SelectControl, {
							label: 'Skin visual',
							value: attributes.skin,
							options: data.skins,
							onChange: (val) => setAttributes({ skin: val }),
						}),
						el(SelectControl, {
							label: 'Ordenar por',
							value: attributes.orderby,
							options: [
								{ label: 'Fecha histórica', value: 'date_meta' },
								{ label: 'Orden manual', value: 'manual' },
								{ label: 'Fecha WP', value: 'post_date' },
								{ label: 'Título', value: 'title' },
							],
							onChange: (val) => setAttributes({ orderby: val }),
						}),
						el(SelectControl, {
							label: 'Orden',
							value: attributes.order,
							options: [
								{ label: 'Descendente (Reciente primero)', value: 'DESC' },
								{ label: 'Ascendente (Antiguo primero)', value: 'ASC' },
							],
							onChange: (val) => setAttributes({ order: val }),
						}),
						el(RangeControl, {
							label: 'Historias por página',
							value: attributes.per_page,
							min: 1,
							max: 50,
							onChange: (val) => setAttributes({ per_page: val }),
						}),
						el(RangeControl, {
							label: 'Tarjetas visibles en Horizontal',
							value: attributes.horizontal_visible || 3,
							min: 1,
							max: 6,
							onChange: (val) => setAttributes({ horizontal_visible: val }),
						})
					),
					el(
						PanelBody,
						{ title: 'Interactividad y Modo Oscuro', initialOpen: false },
						el(SelectControl, {
							label: 'Modo Oscuro',
							value: attributes.dark_mode,
							options: [
								{ label: 'Automático', value: 'auto' },
								{ label: 'Claro', value: 'light' },
								{ label: 'Oscuro', value: 'dark' },
							],
							onChange: (val) => setAttributes({ dark_mode: val }),
						}),
						el(SelectControl, {
							label: 'Animación',
							value: attributes.animation,
							options: data.animations,
							onChange: (val) => setAttributes({ animation: val }),
						}),
						el(ToggleControl, {
							label: 'Barra de progreso en scroll',
							checked: attributes.scroll_progress,
							onChange: (val) => setAttributes({ scroll_progress: val }),
						}),
						el(ToggleControl, {
							label: 'Navegador rápido por años',
							checked: attributes.year_navigator,
							onChange: (val) => setAttributes({ year_navigator: val }),
						}),
						el(ToggleControl, {
							label: 'Buscador en vivo',
							checked: attributes.live_search,
							onChange: (val) => setAttributes({ live_search: val }),
						}),
						el(ToggleControl, {
							label: 'Filtros de categoría',
							checked: attributes.category_filters,
							onChange: (val) => setAttributes({ category_filters: val }),
						}),
						el(ToggleControl, {
							label: 'Abrir historias en modal',
							checked: attributes.modal,
							onChange: (val) => setAttributes({ modal: val }),
						})
					)
				),
				el(
					'div',
					blockProps,
					el(ServerSideRender, {
						block: 'linea-de-tiempo-wp/timeline',
						attributes,
					})
				)
			);
		},
		save() {
			return null;
		},
	});
})();
