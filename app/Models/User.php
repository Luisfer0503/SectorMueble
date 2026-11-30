<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\VerificarEmailNotificacion;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'telefono', 'codigo_postal', 'carrito_guardado', 'favoritos_guardados', 'password', 'ruleta_jugada', 'ruleta_premio', 'google_id', 'facebook_id', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Envia la notificación de verificación de correo electrónico personalizada para Sector Mueble.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerificarEmailNotificacion());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ruleta_jugada' => 'boolean',
        ];
    }
}
