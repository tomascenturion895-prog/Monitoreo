<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;

// Métricas del servidor: cualquier usuario con sesión y sin bloqueo
Broadcast::channel('server.metrics', fn (User $user) => ! $user->isBlocked());

// Eventos de seguridad: solo administradores
Broadcast::channel('security.events', fn (User $user) => Gate::forUser($user)->allows('viewSecurityDashboard'));

// Canal personal: avisa a cada usuario si se bloquea su cuenta
Broadcast::channel('user.{id}', fn (User $user, int $id) => $user->id === $id);
