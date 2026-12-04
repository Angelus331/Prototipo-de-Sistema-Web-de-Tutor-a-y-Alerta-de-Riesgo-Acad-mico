// Gráficos de riesgo. Chart.js se descarga solo cuando una pantalla dibuja.
const SERIES = [
    { clave: 'bajo', texto: 'Riesgo bajo', color: '#059669' },
    { clave: 'medio', texto: 'Riesgo medio', color: '#f59e0b' },
    { clave: 'alto', texto: 'Riesgo alto', color: '#be123c' },
];

// Parte los nombres largos en varias líneas.
function enLineas(texto, ancho = 18) {
    return texto.split(' ').reduce((lineas, palabra) => {
        const ultima = lineas[lineas.length - 1];

        if (ultima && `${ultima} ${palabra}`.length <= ancho) lineas[lineas.length - 1] = `${ultima} ${palabra}`;
        else lineas.push(palabra);

        return lineas;
    }, []);
}

/**
 * Barras apiladas por nivel de riesgo. `vigente` evita dibujar datos que
 * quedaron atrasados mientras se descargaba la librería.
 */
export async function barrasRiesgo(canvas, filas, campoNombre, { horizontal = false, vigente = () => true } = {}) {
    const { default: Chart } = await import('chart.js/auto');

    if (!canvas?.isConnected || !vigente()) return;

    Chart.getChart(canvas)?.destroy();

    const ejeValor = { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#e2e8f0' } };
    const ejeNombre = { stacked: true, grid: { display: false } };

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: filas.map((fila) => enLineas(fila[campoNombre])),
            datasets: SERIES.map((serie) => ({
                label: serie.texto,
                data: filas.map((fila) => fila[serie.clave]),
                backgroundColor: serie.color,
                // El borde blanco separa los segmentos apilados.
                borderColor: '#ffffff',
                borderWidth: horizontal ? { right: 2 } : { top: 2 },
                maxBarThickness: horizontal ? 24 : 56,
            })),
        },
        options: {
            indexAxis: horizontal ? 'y' : 'x',
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false, axis: horizontal ? 'y' : 'x' },
            plugins: { legend: { position: 'top', align: 'start' } },
            scales: horizontal ? { x: ejeValor, y: ejeNombre } : { x: ejeNombre, y: ejeValor },
        },
    });
}

export async function destruirGraficos(...lienzos) {
    const { default: Chart } = await import('chart.js/auto');

    lienzos.forEach((lienzo) => lienzo && Chart.getChart(lienzo)?.destroy());
}
