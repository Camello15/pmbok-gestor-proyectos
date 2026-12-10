import Chart from 'chart.js/auto';

// Confirmación antes de acciones destructivas o irreversibles (heurística de Nielsen n.º 5).
// El botón que envía el formulario puede llevar su propio data-confirm (p. ej., aprobar o rechazar).
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }
    const message = event.submitter?.dataset.confirm || form.dataset.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

document.querySelectorAll('[data-phase-distribution]').forEach((container) => {
    const canvas = container.querySelector('[data-phase-chart]');
    if (!(canvas instanceof HTMLCanvasElement)) {
        return;
    }

    let distribution;
    try {
        distribution = JSON.parse(container.dataset.phaseDistribution ?? '[]');
    } catch {
        return;
    }

    if (!Array.isArray(distribution)) {
        return;
    }

    const labels = distribution.map((phase) => phase.label);
    const values = distribution.map((phase) => Number(phase.count));
    if (labels.some((label) => typeof label !== 'string') || values.some((value) => !Number.isFinite(value))) {
        return;
    }

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Proyectos',
                data: values,
                backgroundColor: '#2563eb',
                borderColor: '#1d4ed8',
                borderWidth: 1,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 },
                },
            },
        },
    });

    canvas.hidden = false;
});
