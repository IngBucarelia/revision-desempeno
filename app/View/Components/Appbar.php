<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Appbar extends Component
{
    public string $resolvedSection;
    public string $resolvedTitle;

    /**
     * Create a new component instance.
     */
    public function __construct(
        public ?string $title = null,
        public ?string $section = null,
    ) {
        $routeName = request()->route()?->getName() ?? '';

        $this->resolvedSection = $section ?? $this->inferSection($routeName);
        $this->resolvedTitle = $title ?? $this->inferTitle($routeName);
    }

    private function inferSection(string $routeName): string
    {
        return match (true) {
            str_starts_with($routeName, 'revision') => 'Desempeño',
            str_starts_with($routeName, 'faltas'), str_starts_with($routeName, 'procesos'), str_starts_with($routeName, 'cuestionarios'), str_starts_with($routeName, 'preguntas') => 'Disciplinario',
            str_starts_with($routeName, 'llamado'), str_starts_with($routeName, 'recordatorios') => 'Seguimiento',
            str_starts_with($routeName, 'gestacion') => 'Bienestar',
            str_starts_with($routeName, 'otrosi'), str_starts_with($routeName, 'novedades'), str_starts_with($routeName, 'prorrogas') => 'Contratación',
            str_starts_with($routeName, 'empleado'), str_starts_with($routeName, 'usuarios') => 'Personal',
            default => 'Talento Humano',
        };
    }

    private function inferTitle(string $routeName): string
    {
        return match (true) {
            $routeName === 'dashboard' => 'Panel General | Revisión de Desempeño',
            $routeName === 'RevisionDesempeno' => 'Centro de Revisión de Desempeño',
            $routeName === 'FaltasDisciplinarias' => 'Zona de Faltas Disciplinarias',
            $routeName === 'EmpleadosColaboradores' => 'Colaboradores y Empleados',
            str_starts_with($routeName, 'revision_desempeno.lista.gh') => 'Revisiones Pendientes — Gestión Humana',
            str_starts_with($routeName, 'revision_desempeno.lista.sst') => 'Revisiones Pendientes — SST',
            str_starts_with($routeName, 'revision_desempeno.lista.jefe') => 'Revisiones Pendientes — Jefatura',
            str_starts_with($routeName, 'revision_desempeno.lista.gerencia') => 'Revisiones Pendientes — Gerencia',
            str_starts_with($routeName, 'revision_desempeno.reporte') => 'Reporte de Revisiones de Desempeño',
            str_starts_with($routeName, 'revision') => 'Revisión de Desempeño',
            str_starts_with($routeName, 'faltas'), str_starts_with($routeName, 'procesos') => 'Faltas Disciplinarias',
            str_starts_with($routeName, 'llamado') => 'Llamados de Atención y Recordatorios',
            str_starts_with($routeName, 'gestacion') => 'Zona de Gestación',
            str_starts_with($routeName, 'novedades') => 'Novedades de Contrato',
            str_starts_with($routeName, 'otrosi') => 'Gestión de Otrosí',
            str_starts_with($routeName, 'prorrogas') => 'Prórrogas Contractuales',
            str_starts_with($routeName, 'inasistencias') => 'Control de Inasistencias',
            str_starts_with($routeName, 'suspensiones') => 'Control de Suspensiones',
            $routeName === 'empleado.perfil' => 'Mi Perfil Laboral',
            str_starts_with($routeName, 'empleado') => 'Gestión de Empleados',
            $routeName === 'usuarios.index' => 'Gestión de Colaboradores',
            str_starts_with($routeName, 'usuarios') => 'Gestión de Colaboradores',
            default => 'Sistema de Revisión de Desempeño',
        };
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.appbar');
    }
}
