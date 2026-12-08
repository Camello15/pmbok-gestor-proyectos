<section class="card mb-6" aria-labelledby="evm-phase-heading">
    <h2 id="evm-phase-heading" class="text-lg font-semibold">Seguimiento y control</h2>
    <p class="mt-2 text-slate-700">Consulta los informes de valor ganado que ya se hayan guardado.</p>
    <p class="mt-3"><a class="btn-secondary" href="{{ route('projects.evm.history', $project) }}">Ver historial EVM</a></p>
    <p class="mt-3 text-sm text-slate-600">La generación de nuevos informes requiere los datos de ejecución de la Spec 007 y la regla acordada para calcular el valor planificado a la fecha de corte.</p>
</section>

<section class="card mb-6" aria-labelledby="change-requests-phase-heading">
    <h2 id="change-requests-phase-heading" class="text-lg font-semibold">Control de cambios</h2>
    <p class="mt-2 text-slate-700">Registra y consulta solicitudes de cambio del proyecto.</p>
    <p class="mt-3"><a class="btn-secondary" href="{{ route('projects.changes.index', $project) }}">Ver solicitudes de cambio</a></p>
</section>

<section class="card mb-6" aria-labelledby="risk-phase-heading">
    <h2 id="risk-phase-heading" class="text-lg font-semibold">Seguimiento de riesgos</h2>
    <p class="mt-2 text-slate-700">Consulta los riesgos del proyecto y actualiza su estado.</p>
    <p class="mt-3"><a class="btn-secondary" href="{{ route('projects.risks.index', $project) }}">Ver riesgos</a></p>
</section>

<section class="card mb-6" aria-labelledby="lessons-phase-heading">
    <h2 id="lessons-phase-heading" class="text-lg font-semibold">Lecciones aprendidas en curso</h2>
    <p class="mt-2 text-slate-700">Registra situaciones, resultados y recomendaciones del proyecto.</p>
    <p class="mt-3"><a class="btn-secondary" href="{{ route('projects.lessons.index', $project) }}">Ver lecciones aprendidas</a></p>
</section>
