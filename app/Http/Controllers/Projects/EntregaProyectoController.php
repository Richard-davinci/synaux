<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Services\Projects\EntregasProyecto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class EntregaProyectoController extends Controller
{
    public function __construct(private EntregasProyecto $entregas)
    {
    }

    // El formulario admite documentos y enlaces HTTPS/HTTP, con límites de cantidad y tamaño desde el servidor.
    private function datos(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:180',
            'description' => 'required|string|max:20000',
            'links' => 'nullable|array|max:10',
            'links.*.label' => 'required|string|max:120',
            'links.*.url' => 'required|url:http,https|max:2048',
            'files' => 'nullable|array|max:10',
            'files.*' => 'required|file|mimes:pdf,png,jpg,jpeg,webp,zip,docx,xlsx,txt|max:10240',
            'remove_file_ids' => 'nullable|array|max:10',
            'remove_file_ids.*' => 'integer|min:1|distinct',
        ]);
    }

    private function autorizarEdicion(Request $request, int $proyecto): void
    {
        abort_unless($this->entregas->puedeEditar($this->entregas->nivel($request->user(), $proyecto)), 403);
    }

    // Los archivos se guardan fuera de public y solo se registran con una entrega de este proyecto.
    private function guardarArchivos(Request $request, int $proyecto, int $entrega, array &$nuevos): void
    {
        foreach ($request->file('files', []) as $archivo) {
            $ruta = $archivo->store("entregas-proyectos/$proyecto", 'local');
            if (!$ruta) throw ValidationException::withMessages(['files' => 'No pudimos guardar los archivos. Volvé a intentarlo.']);
            $nuevos[] = $ruta;
            $nombre = basename(str_replace('\\', '/', $archivo->getClientOriginalName()));
            $nombre = preg_replace('/[\x00-\x1F\x7F]/', '', $nombre) ?: 'archivo';
            DB::table('project_delivery_files')->insert([
                'delivery_id' => $entrega, 'stored_path' => $ruta,
                'original_name' => mb_substr($nombre, 0, 180),
                'mime_type' => $archivo->getMimeType() ?: 'application/octet-stream',
                'size' => $archivo->getSize(), 'created_at' => now(),
            ]);
        }
    }

    public function crear(Request $request, int $proyecto)
    {
        $this->autorizarEdicion($request, $proyecto);
        $datos = $this->datos($request);
        $nuevos = [];
        try {
            DB::transaction(function () use ($request, $proyecto, $datos, &$nuevos) {
                DB::table('projects')->where('id', $proyecto)->lockForUpdate()->firstOrFail();
                $entrega = DB::table('project_deliveries')->insertGetId([
                    'project_id' => $proyecto, 'version' => 1, 'title' => $datos['title'],
                    'description' => $datos['description'], 'links' => json_encode($datos['links'] ?? []),
                    'status' => 'draft', 'created_by' => $request->user()->id,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $this->guardarArchivos($request, $proyecto, $entrega, $nuevos);
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($nuevos);
            throw $error;
        }
        return back()->with('notice', 'Borrador de entrega guardado.');
    }

    public function editar(Request $request, int $proyecto, int $entrega)
    {
        $this->autorizarEdicion($request, $proyecto);
        $datos = $this->datos($request);
        $nuevos = [];
        $retirados = [];
        try {
            DB::transaction(function () use ($request, $proyecto, $entrega, $datos, &$nuevos, &$retirados) {
                DB::table('projects')->where('id', $proyecto)->lockForUpdate()->firstOrFail();
                $actual = DB::table('project_deliveries')->where('project_id', $proyecto)->where('id', $entrega)
                    ->lockForUpdate()->firstOrFail();
                abort_unless($actual->status === 'draft', 409);
                $retirarIds = $datos['remove_file_ids'] ?? [];
                $retirados = DB::table('project_delivery_files')->where('delivery_id', $entrega)
                    ->whereIn('id', $retirarIds)->get(['id', 'stored_path']);
                if ($retirados->count() !== count($retirarIds)) {
                    throw ValidationException::withMessages(['remove_file_ids' => 'Elegí archivos de esta entrega.']);
                }
                $cantidad = DB::table('project_delivery_files')->where('delivery_id', $entrega)->count()
                    - $retirados->count() + count($request->file('files', []));
                if ($cantidad > 10) throw ValidationException::withMessages(['files' => 'Podés conservar hasta diez archivos por versión.']);
                DB::table('project_deliveries')->where('id', $entrega)->update([
                    'title' => $datos['title'], 'description' => $datos['description'],
                    'links' => json_encode($datos['links'] ?? []), 'updated_at' => now(),
                ]);
                DB::table('project_delivery_files')->where('delivery_id', $entrega)->whereIn('id', $retirarIds)->delete();
                $this->guardarArchivos($request, $proyecto, $entrega, $nuevos);
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($nuevos);
            throw $error;
        }
        // Una referencia compartida por otra versión mantiene el archivo físico.
        foreach ($retirados as $archivo) {
            if (!DB::table('project_delivery_files')->where('stored_path', $archivo->stored_path)->exists()) {
                Storage::disk('local')->delete($archivo->stored_path);
            }
        }
        return back()->with('notice', 'Borrador de entrega actualizado.');
    }

    public function presentar(Request $request, int $proyecto, int $entrega)
    {
        $this->autorizarEdicion($request, $proyecto);
        DB::transaction(function () use ($request, $proyecto, $entrega) {
            DB::table('projects')->where('id', $proyecto)->lockForUpdate()->firstOrFail();
            $actual = DB::table('project_deliveries')->where('project_id', $proyecto)->where('id', $entrega)
                ->lockForUpdate()->firstOrFail();
            abort_unless($actual->status === 'draft', 409);
            DB::table('project_deliveries')->where('id', $entrega)->update([
                'status' => 'presented', 'presented_by' => $request->user()->id,
                'presented_at' => now(), 'updated_at' => now(),
            ]);
        });
        return back()->with('notice', 'Entrega presentada al cliente.');
    }

    // Una revisión copia el contenido en un borrador nuevo y conserva intacta la versión presentada.
    public function nuevaVersion(Request $request, int $proyecto, int $entrega)
    {
        $this->autorizarEdicion($request, $proyecto);
        DB::transaction(function () use ($request, $proyecto, $entrega) {
            DB::table('projects')->where('id', $proyecto)->lockForUpdate()->firstOrFail();
            $anterior = DB::table('project_deliveries')->where('project_id', $proyecto)->where('id', $entrega)
                ->lockForUpdate()->firstOrFail();
            abort_unless($anterior->status === 'presented', 409);
            $raiz = $anterior->root_delivery_id ?: $anterior->id;
            // Una secuencia avanza desde su última versión presentada, sin bifurcar entregas antiguas.
            $ultima = DB::table('project_deliveries')->where(fn($consulta) => $consulta->where('id', $raiz)
                ->orWhere('root_delivery_id', $raiz))->orderByDesc('version')->first();
            abort_unless((int)$ultima->id === $entrega, 409);
            abort_if(DB::table('project_deliveries')->where('root_delivery_id', $raiz)->where('status', 'draft')->exists(), 409);
            $version = $ultima->version + 1;
            $nueva = DB::table('project_deliveries')->insertGetId([
                'project_id' => $proyecto, 'root_delivery_id' => $raiz, 'previous_delivery_id' => $entrega,
                'version' => $version, 'title' => $anterior->title, 'description' => $anterior->description,
                'links' => $anterior->links, 'status' => 'draft', 'created_by' => $request->user()->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach (DB::table('project_delivery_files')->where('delivery_id', $entrega)->get() as $archivo) {
                DB::table('project_delivery_files')->insert([
                    'delivery_id' => $nueva, 'stored_path' => $archivo->stored_path,
                    'original_name' => $archivo->original_name, 'mime_type' => $archivo->mime_type,
                    'size' => $archivo->size, 'created_at' => now(),
                ]);
            }
        });
        return back()->with('notice', 'Nueva versión de la entrega creada como borrador.');
    }

    public function descargar(Request $request, int $proyecto, int $entrega, int $archivo)
    {
        $nivel = $this->entregas->nivel($request->user(), $proyecto);
        $registro = DB::table('project_deliveries')->where('project_id', $proyecto)->where('id', $entrega)->firstOrFail();
        abort_unless($registro->status === 'presented' || $this->entregas->puedeEditar($nivel), 404);
        $adjunto = DB::table('project_delivery_files')->where('delivery_id', $entrega)->where('id', $archivo)->firstOrFail();
        abort_unless(str_starts_with($adjunto->stored_path, "entregas-proyectos/$proyecto/"), 404);
        $disco = Storage::disk('local');
        abort_unless($disco->exists($adjunto->stored_path), 404);
        return $disco->download($adjunto->stored_path, $adjunto->original_name, [
            'Content-Type' => 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
