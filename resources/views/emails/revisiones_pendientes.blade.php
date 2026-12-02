<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body>
    <p>Estimado(a) <strong>{{ $user->name }}</strong>,</p>

    <p>
        Actualmente usted tiene 
        <strong>{{ $cantidad }}</strong> 
        revisión(es) de desempeño pendientes por diligenciar en el sistema.
    </p>

    <p>
        Por favor ingrese a la plataforma para realizar la gestión correspondiente.
    </p>

    <p>
        <strong>Gestión Humana</strong><br>
        Sistema de Revisión de Desempeño
    </p>
</body>
</html>
