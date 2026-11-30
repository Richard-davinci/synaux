<?php

use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// La administración se otorga deliberadamente a una cuenta existente desde la consola local.
Artisan::command('synaux:admin {email}', function () {
    $user = User::where('email', $this->argument('email'))->first();
    if (!$user) {
        $this->error('La cuenta no existe. Registrala primero desde la aplicación.');

        return 1;
    }
    // La habilitación global también incorpora al usuario como administrador en el equipo de synaux.
    DB::transaction(function () use ($user) {
        $user->is_admin = true;
        $user->save();
        Organizacion::principal()->miembros()->syncWithoutDetaching([$user->id => ['rol' => 'administrador']]);
    });
    $this->info('La cuenta ahora puede acceder a Gestión y Administración.');

    return 0;
})->purpose('Habilita la gestión de Synaux para una cuenta registrada');

// El comando nuevo previsualiza por defecto; confirmar exige una cuenta administrativa como responsable.
Artisan::command('synaux:referencias {archivo} {--confirmar} {--administrador=}', function (\App\Services\Referencias\ImportadorReferencias $importador) {
    $path = $this->argument('archivo');
    try {
        if (!is_file($path) || !is_readable($path) || filesize($path) > 2 * 1024 * 1024) throw new \RuntimeException('El archivo local no existe, no se puede leer o supera 2 MB.');
        $contenido = file_get_contents($path);
        $p = $importador->previsualizar($contenido);
        $this->info($p['resumen']['servicios'] . ' servicios · ' . $p['resumen']['referencias'] . ' referencias');
        if (!$p['valido']) {
            foreach (array_slice($p['errores'], 0, 10) as $error) $this->error('Fila ' . ($error['fila'] ?? 'general') . ': ' . implode(' ', $error['errores']));
            return 1;
        }
        if (!$this->option('confirmar')) {
            $this->info('Previsualización válida. No se importó nada. Para confirmar usá --confirmar --administrador=ID.');
            return 0;
        }
        $usuario = User::find($this->option('administrador'));
        if (!$usuario || !$usuario->puedeAdministrarSynaux()) throw new \RuntimeException('Indicá una cuenta administrativa válida con --administrador=ID.');
        $resultado = $importador->importar($contenido, $usuario->id, basename($path));
        $this->info($resultado['created'] ? 'Referencias importadas. No se modificaron precios comerciales.' : 'La versión ya existe; no se duplicaron referencias.');
        return 0;
    } catch (\Throwable $error) {
        $this->error('No se importaron referencias: ' . $error->getMessage());
        return 1;
    }
})->purpose('Previsualiza o confirma un archivo de referencias externas sin modificar el tarifario comercial');

// No se restaura una descarga remota implícita que pudiera cambiar precios con un comando obsoleto.
Artisan::command('synaux:tarifario', function () {
    $this->error('Comando retirado. Usá synaux:referencias ARCHIVO para previsualizar y confirmar por separado.');
    return 1;
})->purpose('Informa el reemplazo seguro del importador remoto comercial');
