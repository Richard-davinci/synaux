<?php

namespace App\Services\Tariffs;

use RuntimeException;

/** @deprecated La importación comercial remota fue sustituida por referencias externas con confirmación. */
final class TariffImport
{
    // Un consumidor antiguo falla de forma explícita, sin red ni escrituras en precios comerciales.
    public function sync(): never
    {
        throw new RuntimeException('La importación remota comercial fue retirada. Usá Referencias tarifarias o synaux:referencias con un archivo JSON.');
    }
}
