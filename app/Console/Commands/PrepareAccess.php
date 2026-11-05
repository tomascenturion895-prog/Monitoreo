<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class PrepareAccess extends Command
{
    protected $signature = 'monitor:preparar-accesos {cantidad=3 : Usuarios de prueba a crear}';

    protected $description = 'Crea/renueva el admin y usuarios de prueba con contraseñas aleatorias (se muestran una sola vez)';

    public function handle(): int
    {
        $cuentas = [['Admin', 'admin@monitor.test']];
        for ($i = 1; $i <= (int) $this->argument('cantidad'); $i++) {
            $cuentas[] = ["Usuario de prueba {$i}", "usuario{$i}@monitor.test"];
        }

        $filas = [];
        foreach ($cuentas as [$nombre, $email]) {
            $clave = Str::password(14, symbols: false);
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill([
                'name' => $user->name ?: $nombre,
                'password' => $clave,
                'blocked_at' => null,
            ])->save();
            $filas[] = [$email, $clave, $user->isAdmin() ? 'admin' : 'usuario'];
        }

        $this->table(['Correo', 'Contraseña', 'Rol'], $filas);
        $this->warn('Guardá estas contraseñas ahora: no se pueden volver a ver. Si repetís el comando, se regeneran.');

        return self::SUCCESS;
    }
}
