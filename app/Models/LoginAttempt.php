<?php

namespace App\Models;

use App\Events\SecurityEventRecorded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class LoginAttempt extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'identifier_hash', 'ip_address', 'status', 'user_agent', 'created_at',
    ];

    // Cada intento registrado se emite en tiempo real al panel de seguridad.
    // Si el servidor de WebSockets no está encendido, el login NO debe romperse.
    protected static function booted(): void
    {
        static::created(function (LoginAttempt $attempt) {
            try {
                SecurityEventRecorded::dispatch([
                    'id' => $attempt->id,
                    'status' => $attempt->status,
                    'ip_address' => $attempt->ip_address,
                    'created_at' => $attempt->created_at?->format('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) {
                Log::warning('No se pudo emitir el evento en tiempo real', ['error' => $e->getMessage()]);
            }
        });
    }

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
