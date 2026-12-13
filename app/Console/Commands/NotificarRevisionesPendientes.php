<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RevisionDesempeno;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use App\Mail\RevisionesPendientesMail;

class NotificarRevisionesPendientes extends Command
{
    protected $signature = 'revisiones:notificar-pendientes';
    protected $description = 'Notifica por correo a usuarios con revisiones de desempeño pendientes';

    public function handle()
    {
        // Array para acumular pendientes por usuario
        $pendientesPorUsuario = [];

        $revisiones = RevisionDesempeno::where('status', '!=', 0)->get();

        foreach ($revisiones as $rev) {

            if ($rev->etapaActual() === RevisionDesempeno::ESTADO_TERMINADO) {
                continue;
            }

            $usuarioId = $rev->responsableActual();

            if (! $usuarioId && $rev->etapaActual() === RevisionDesempeno::ESTADO_GERENCIA) {
                $usuarioId = User::where('role_id', 5)->value('id');
            }

            if ($usuarioId) {
                $pendientesPorUsuario[$usuarioId][] = $rev->id;
            }
        }

        // Enviar UN correo por usuario
        foreach ($pendientesPorUsuario as $userId => $revisionesIds) {

            $user = User::find($userId);

            if (!$user || !$user->email) {
                continue;
            }

            Mail::to($user->email)->send(
                new RevisionesPendientesMail(
                    $user,
                    count(array_unique($revisionesIds))
                )
            );
        }

        $this->info('Correos de revisiones pendientes enviados correctamente.');
    }
}
