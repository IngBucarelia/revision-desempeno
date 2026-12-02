<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">

<style>

body{
font-family: DejaVu Sans;
font-size:11px;
}

.page-break{
page-break-after:always;
}

</style>

</head>

<body>

@foreach($registros as $registro)

@include('faltas_disciplinarias.pdf_individual')

@if(!$loop->last)
<div class="page-break"></div>
@endif

@endforeach

</body>

</html>