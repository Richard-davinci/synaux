<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** @deprecated Conserva un rechazo explícito para integraciones antiguas, sin publicar tarifas. */
class TariffImportController extends Controller
{
    public function store(Request $request, ReferenciasTarifariasController $referencias)
    {
        return $referencias->legacy($request);
    }
}
