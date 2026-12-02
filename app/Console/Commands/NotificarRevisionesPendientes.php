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

        $revisiones = RevisionDesempeno::whereNotIn('estado', ['gerencia', 'terminado'])
            ->get();

        foreach ($revisiones as $rev) {

            // GH
            if ($rev->asignado_gh && is_null($rev->gh_diligenciado_por)) {
                $pendientesPorUsuario[$rev->asignado_gh][] = $rev->id;
            }

            // SST
            if ($rev->asignado_sst && is_null($rev->sst_diligenciado_por)) {
                $pendientesPorUsuario[$rev->asignado_sst][] = $rev->id;
            }

            // JEFE
            if ($rev->jefe && is_null($rev->jefe_diligenciado_por)) {
                $pendientesPorUsuario[$rev->jefe][] = $rev->id;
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
