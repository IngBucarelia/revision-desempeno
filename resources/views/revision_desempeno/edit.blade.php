<x-app-layout>
    <x-appbar />

    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

    <div class="contenedor-principal" >
        <x-sidebar />

        <div class="container mt-4 d-flex flex-column align-items-center" style="margin-bottom: 300px;width:80% !important; margin-left:30px !important">
            <div class="contenido">
                <h2>Editar Revisión de Desempeño</h2>

                <form method="POST" action="{{ route('revision_desempeno.update', $registro->id) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <table class="table table-hover table-striped text-center mx-auto" style="width:50% !important">

                        {{-- ================= CONTROL DEL PROCESO ================= --}}
                        <tr>
                            <td colspan="6" style="background:#343a40;color:white;text-align:center;">
                                Control del Proceso
                            </td>
                        </tr>
                        <tr>
                            <td><label>Asignado GH</label></td>
                            <td><select name="asignado_gh" class="form-control">
                                <option value="">Seleccione</option>
                                @foreach($empleadosGestionHumana as $empleadoGH)
                                    <option value="{{ $empleadoGH->id }}"
                                        {{ $registro->asignado_gh == $empleadoGH->id ? 'selected' : '' }}>
                                        {{ $empleadoGH->name }}
                                    </option>
                                @endforeach
                            </select>
                            </td>
                            <td>Asignado a Jefe Inmediato</td>
                            <td>
                                <select name="jefe" class="form-control">
                                    <option value="">Seleccione</option>
                                    @foreach($jefe as $jefes)
                                        <option value="{{ $jefes->id }}"
                                            {{ $registro->jefe == $jefes->id ? 'selected' : '' }}>
                                            {{ $jefes->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td><label>Asignado SST</label></td>
                            <td><select name="asignado_sst" class="form-control">
                                    <option value="">Seleccione</option>
                                    @foreach($sst as $usuarioSST)
                                        <option value="{{ $usuarioSST->id }}"
                                            {{ $registro->asignado_sst == $usuarioSST->id ? 'selected' : '' }}>
                                            {{ $usuarioSST->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>

                           
                        </tr>

                        {{-- ================= INFORMACIÓN GENERAL ================= --}}
                        <tr>
                            <td colspan="6" style="background:rgba(94,128,80,0.416);text-align:center;">
                                Información General del Empleado
                            </td>
                        </tr>
                        <tr>
                            <td>ID</td>
                            <td><input type="text" value="{{ $registro->id }}" readonly></td>
                            <td>Fecha Solicitud</td>
                            <td><input type="date" name="fecha_solicitud" value="{{ $registro->fecha_solicitud }}"></td>
                            <td>Cédula</td>
                            <td><input type="text" name="cedula" value="{{ $registro->cedula }}"></td>
                        </tr>
                        <tr>
                            <td>Nombre</td>
                            <td><input type="text" name="nombre_trabajador" value="{{ $registro->nombre_trabajador }}"></td>
                            <td>Cargo</td>
                            <td><input type="text" name="cargo" value="{{ $registro->cargo }}"></td>
                            <td>Fecha Ingreso</td>
                            <td><input type="date" name="fecha_ingreso" value="{{ $registro->fecha_ingreso }}"></td>
                        </tr>
                        <tr>
                            <td>Prórrogas</td>
                            <td><input type="text" name="prorrogas" value="{{ $registro->prorrogas }}"></td>
                            <td>Fecha Vencimiento</td>
                            <td><input type="date" name="fecha_vencimiento" value="{{ $registro->fecha_vencimiento }}"></td>
                           
                        </tr>
                        

                        {{-- ================= GESTIÓN HUMANA ================= --}}
                        <tr>
                            <td colspan="6" style="background:rgba(94,128,80,0.416);text-align:center;">
                                Gestión Humana
                            </td>
                        </tr>

                        <tr>
                            <td>Faltas Disciplinarias</td>
                            <td><input type="number" name="faltas_disciplinarias" value="{{ $registro->faltas_disciplinarias }}"></td>

                            <td>Llamados de Atención</td>
                            <td><input type="number" name="llamados_atencion" value="{{ $registro->llamados_atencion }}"></td>

                            <td>Sanciones</td>
                            <td><input type="number" name="sanciones" value="{{ $registro->sanciones }}"></td>
                        </tr>

                        <tr>
                            <td>Inasistencias</td>
                            <td><input type="number" name="inasistencias" value="{{ $registro->inasistencias }}"></td>

                            <td>Suspensiones</td>
                            <td><input type="number" name="suspenciones" value="{{ $registro->suspenciones }}"></td>

                            <td>GH Cumple</td>
                            <td>
                                <select name="gh_cumple" class="form-control">
                                    <option value="">Seleccione</option>
                                    <option value="1" {{ $registro->gh_cumple == 1 ? 'selected' : '' }}>Sí</option>
                                    <option value="0" {{ $registro->gh_cumple === 0 ? 'selected' : '' }}>No</option>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <td>Observaciones GH</td>
                            <td colspan="5">
                                <textarea name="observaciones_gh" class="form-control" rows="3">
                        {{ $registro->observaciones_gh }}
                                </textarea>
                            </td>
                        </tr>

                        <tr>
                            <td>GH Diligenciado Por</td>
                            <td>
                                <input type="text" name="gh_diligenciado_por" value="{{ $registro->gh_diligenciado_por }}">
                            </td>

                            <td>GH Fecha</td>
                            <td>
                                <input type="date" name="gh_fecha" value="{{ $registro->gh_fecha }}">
                            </td>

                            
                        </tr>

                        <tr>
                            <td>Firma GH</td>
                            <td colspan="2">
                                <input type="file" name="gh_firma" accept="image/*">
                            </td>

                            <td colspan="3">
                                @if ($registro->gh_firma)
                                    <img src="{{ asset($registro->gh_firma) }}" class="img-thumbnail" style="max-height:80px;">
                                    <input type="hidden" name="gh_firma_actual" value="{{ $registro->gh_firma }}">
                                @endif
                            </td>
                        </tr>

                       {{-- ================= SST ================= --}}
                        <tr>
                            <td colspan="6" style="background:rgba(94,128,80,0.416);text-align:center;">
                                SST
                            </td>
                        </tr>

                        <tr>
                            <td>Cumplimiento SGSST</td>
                            <td>
                                <input type="text" name="cumplimiento_sgsst"
                                    value="{{ $registro->cumplimiento_sgsst }}">
                            </td>

                            <td>Hábitos y Comportamientos</td>
                            <td>
                                <input type="text" name="habitos_comportamientos"
                                    value="{{ $registro->habitos_comportamientos }}">
                            </td>

                            <td>SST Diligenciado Por</td>
                            <td>
                                <input type="text" name="sst_diligenciado_por"
                                    value="{{ $registro->sst_diligenciado_por }}">
                            </td>
                        </tr>

                        <tr>
                            <td>SST Fecha</td>
                            <td>
                                <input type="date" name="sst_fecha"
                                    value="{{ $registro->sst_fecha }}">
                            </td>

                            <td>SST Cumple</td>
                            <td>
                                @php
                                    $sstCumple = strtoupper(trim($registro->sst_cumple ?? ''));
                                @endphp

                                <select name="sst_cumple" class="form-control">
                                    <option value="">Seleccione</option>
                                    <option value="SI" {{ $sstCumple === 'SI' ? 'selected' : '' }}>Sí</option>
                                    <option value="NO" {{ $sstCumple === 'NO' ? 'selected' : '' }}>No</option>
                                </select>

                            </td>

                            <td>Asignado a Gerencia</td>
                            <td>
                                <input type="text" name="asignado_gerencia"
                                    value="{{ $registro->asignado_gerencia }}">
                            </td>
                        </tr>

                        <tr>
                            <td>Mensaje para Gerencia</td>
                            <td colspan="5">
                                <textarea name="mensaje_gerencia" class="form-control" rows="3">
                        {{ $registro->mensaje_gerencia }}
                                </textarea>
                            </td>
                        </tr>

                        <tr>
                            

                            <td>Firma SST</td>
                            <td colspan="3">
                                <input type="file" name="sst_firma" accept="image/*">

                                @if ($registro->sst_firma)
                                    <br>
                                    <img src="{{ asset($registro->sst_firma) }}"
                                        class="img-thumbnail mt-2"
                                        style="max-height:80px;">
                                    <input type="hidden" name="sst_firma_actual"
                                        value="{{ $registro->sst_firma }}">
                                @endif
                            </td>
                        </tr>


                        {{-- ================= JEFATURA ================= --}}
                            <tr>
                                <td colspan="6" style="background:rgba(94,128,80,0.416);text-align:center;">
                                    Jefatura
                                </td>
                            </tr>

                            <tr>
                                <td>Jefe Inmediato</td>
                                <td><input type="text" name="jefe_inmediato" value="{{ $registro->jefe_inmediato }}"></td>

                                <td>Labor Actual</td>
                                <td><input type="text" name="labor_actual" value="{{ $registro->labor_actual }}"></td>

                                <td>Labores Desempeñadas</td>
                                <td><input type="text" name="labores_desempenadas" value="{{ $registro->labores_desempenadas }}"></td>
                            </tr>

                            <tr>
                                <td>Calidad de la Labor</td>
                                <td><input type="text" name="calidad_labor" value="{{ $registro->calidad_labor }}"></td>

                                <td>Cumplimiento</td>
                                <td><input type="text" name="cumplimiento" value="{{ $registro->cumplimiento }}"></td>

                                <td>Productividad</td>
                                <td><input type="text" name="productividad" value="{{ $registro->productividad }}"></td>
                            </tr>

                            <tr>
                                <td>Relaciones</td>
                                <td><input type="text" name="relaciones" value="{{ $registro->relaciones }}"></td>

                                <td>Otras</td>
                                <td><input type="text" name="otras" value="{{ $registro->otras }}"></td>

                                <td>Jefe Diligenciado Por</td>
                                <td><input type="text" name="jefe_diligenciado_por" value="{{ $registro->jefe_diligenciado_por }}"></td>
                            </tr>

                            @php
                                $jefeCumple = strtoupper(trim($registro->jefe_cumple ?? ''));
                            @endphp

                            <tr>
                                <td>Jefe Cumple</td>
                                <td>
                                    <select name="jefe_cumple" class="form-control">
                                        <option value="">Seleccione</option>
                                        <option value="SI" {{ $jefeCumple === 'SI' ? 'selected' : '' }}>Sí</option>
                                        <option value="NO" {{ $jefeCumple === 'NO' ? 'selected' : '' }}>No</option>
                                    </select>
                                </td>

                                <td>Fecha Jefatura</td>
                                <td><input type="date" name="jefe_fecha" value="{{ $registro->jefe_fecha }}"></td>

                                <td>Revisado Por</td>
                                <td><input type="text" name="revisado_por" value="{{ $registro->revisado_por }}"></td>
                            </tr>

                            <tr>
                                <td>Firma Jefe</td>
                                <td colspan="2">
                                    <input type="file" name="jefe_firma" class="form-control">
                                    <input type="hidden" name="jefe_firma_actual" value="{{ $registro->jefe_firma }}">
                                    @if($registro->jefe_firma)
                                        <img src="{{ asset($registro->jefe_firma) }}" class="img-thumbnail mt-1" style="max-width:120px;">
                                    @endif
                                </td>

                                <td>Asignado a SST</td>
                                <td colspan="2">
                                    <input type="text" name="asignado_sst" value="{{ $registro->asignado_sst }}">
                                </td>
                            </tr>

                            <tr>
                                

                                <td>Revisó Director Agronómico</td>
                                <td>
                                    <select name="reviso_director_agronomico" class="form-control">
                                        <option value="">Seleccione</option>
                                        <option value="1" {{ $registro->reviso_director_agronomico == 1 ? 'selected' : '' }}>Sí</option>
                                        <option value="0" {{ $registro->reviso_director_agronomico == 0 ? 'selected' : '' }}>No</option>
                                    </select>
                                </td>

                                <td></td><td></td>
                            </tr>


                        {{-- ================= GERENCIA ================= --}}
                        <tr>
                            <td colspan="6" style="background:rgba(94,128,80,0.416);text-align:center;">
                                Gerencia
                            </td>
                        </tr>
                        <tr>
                            <td>Asignado Gerencia</td>
                            <td><input type="text" name="asignado_gerencia" value="{{ $registro->asignado_gerencia }}"></td>
                            <td>Fecha Gerencia</td>
                            <td><input type="date" name="fecha_gerencia" value="{{ $registro->fecha_gerencia }}"></td>
                            <td>Gerencia Cumple</td>
                            <td><input type="text" name="gerencia_cumple" value="{{ $registro->gerencia_cumple }}"></td>
                        </tr>
                        <tr>
                            <td>Mensaje Gerencia</td>
                            <td colspan="5"><textarea name="mensaje_gerencia" class="form-control">{{ $registro->mensaje_gerencia }}</textarea></td>
                        </tr>

                       

                    </table>

                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-success">✅ Actualizar Registro</button>
                    </div>

                </form>
            </div>
        </div>
    </div>
    <style>
        html, body {
    max-width: 100%;
    overflow-x: hidden;
}

.contenedor-principal {
        display: flex;
        width: 100%;
        min-height: 100vh;
    }

    /* Evita que los inputs se desborden de las celdas */
    .table input[type="text"],
    .table input[type="date"],
    .table input[type="number"],
    .table select,
    .table textarea {
        width: 60%;
        box-sizing: border-box;
        border: 1px solid #ced4da;
        border-radius: 4px;
        padding: 5px;
    }

    /* Estilo para los encabezados de sección dentro de la tabla */
    .section-header {
        background-color: rgba(94,128,80,0.416);
        font-weight: bold;
        text-align: center;
    }

    /* Ajuste para móviles: permite scroll horizontal solo en la tabla si es necesario */
    .table-responsive {
        margin-bottom: 1rem;
        border: none;
    }
    </style>
</x-app-layout>
