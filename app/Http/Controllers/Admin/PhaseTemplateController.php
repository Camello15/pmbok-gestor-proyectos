<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PerformanceDomain;
use App\Enums\Phase;
use App\Http\Controllers\Controller;
use App\Http\Requests\PhaseTemplateRequest;
use App\Models\PhaseTemplate;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Configuración de entregables por fase (spec 003). Los cambios afectan a los
 * proyectos que se creen a partir de ese momento (los existentes conservan su copia).
 */
class PhaseTemplateController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(): View
    {
        return view('admin.phase-templates.index', [
            'templates' => PhaseTemplate::orderBy('order')->get()->groupBy(fn (PhaseTemplate $t) => $t->phase->value),
            'phases' => Phase::cases(),
            'domains' => PerformanceDomain::cases(),
        ]);
    }

    public function store(PhaseTemplateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $phase = Phase::from($data['phase']);

        $template = PhaseTemplate::create([
            ...$data,
            'required' => $request->boolean('required'),
            'auto' => false,
            'order' => $phase->order() * 100 + PhaseTemplate::where('phase', $phase->value)->count() + 1,
        ]);

        $this->audit->record('plantilla.creada', $template, [], $data);

        return back()->with('status', "Entregable «{$template->name}» añadido a la fase {$phase->label()}.");
    }

    public function update(Request $request, PhaseTemplate $phaseTemplate): RedirectResponse
    {
        abort_unless($request->user()?->isSuperadmin(), 403);

        $required = $request->boolean('required');
        $old = $phaseTemplate->required;
        $phaseTemplate->update(['required' => $required]);
        $this->audit->record('plantilla.actualizada', $phaseTemplate, ['required' => $old], ['required' => $required]);

        return back()->with('status', 'Plantilla actualizada.');
    }

    public function destroy(Request $request, PhaseTemplate $phaseTemplate): RedirectResponse
    {
        abort_unless($request->user()?->isSuperadmin(), 403);

        if ($phaseTemplate->auto) {
            return back()->withErrors(['template' => 'Este entregable lo gestiona una fase del sistema y no se puede eliminar.']);
        }

        $this->audit->record('plantilla.eliminada', $phaseTemplate, $phaseTemplate->only(['key', 'name', 'phase']), []);
        $phaseTemplate->delete();

        return back()->with('status', 'Entregable eliminado de la plantilla.');
    }
}
