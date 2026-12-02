<x-app-layout>
    <x-appbar />




<link rel="stylesheet" href="{{ asset('css/estilos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/css_dascboard.css') }}">

    <div class="contenedor-principal">

        <x-sidebar />

        <div class="container " style="margin-bottom: 30px;">
        <h2>Reporte Revisiones de Desempeño</h2>

        <form method="GET" action="{{ route('revision_desempeno.reporte') }}">

        Fecha inicio <br>
        <input type="date" name="fecha_inicio"><br><br>

        Fecha fin <br>
        <input type="date" name="fecha_fin"><br><br>

        Estado <br>

        <select name="estado"><br><br>

        <option value="">Todos</option>
        <option value="elaborado">Elaborado</option>
        <option value="gh">GH</option>
        <option value="sst">SST</option>
        <option value="jefe">Jefatura</option>
        <option value="gerencia">Gerencia</option>
        <option value="terminado">Terminado</option>

        </select><br><br>

        <button class="btn btn-primary">
        Buscar
        </button>

        </form>
       <br><br><br>

        @if(isset($registros))
<!-- FORMULARIO QUE ENVÍA LOS IDS AL PDF -->
<form action="{{ route('revision_desempeno.reporte_pdf') }}" method="POST" target="_blank">

@csrf

<table class="table table-striped text-center">

<tr>
<th>
<input type="checkbox" id="checkAll">
</th>

<th>Cédula</th>
<th>Trabajador</th>
<th>Fecha</th>
<th>Estado</th>

</tr>

@foreach($registros as $registro)

<tr>

<td>
<input type="checkbox" name="ids[]" value="{{ $registro->id }}">
</td>

<td>{{ $registro->cedula }}</td>
<td>{{ $registro->nombre_trabajador }}</td>
<td>{{ $registro->fecha_solicitud }}</td>
<td>{{ $registro->estado }}</td>

</tr>

@endforeach

</table>

{{ $registros->links() }}

<br>

<button class="btn btn-danger">
📄 Generar PDF Seleccionados
</button>

</form>

</div>


<script>

document.getElementById('checkAll').addEventListener('change',function(){

document.querySelectorAll('input[name="ids[]"]').forEach(c=>{
c.checked=this.checked
})

})

</script>

@endif
        </div>

<x-footer />

</x-app-layout>