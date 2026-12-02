<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class RevisionesPendientesMail extends Mailable
{
    public $user;
    public $cantidad;

    public function __construct($user, $cantidad)
    {
        $this->user = $user;
        $this->cantidad = $cantidad;
    }

    public function build()
    {
        return $this->subject('Revisiones de Desempeño Pendientes')
            ->view('emails.revisiones_pendientes');
    }
}
