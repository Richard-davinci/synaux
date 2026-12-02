<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Admin\PreciosCatalogo;
use App\Services\Catalog\ServiceCatalog;
use App\Services\Catalog\TipoCliente;
use App\Services\Estimates\EstimateStore;
use App\Services\Presupuestos\ConsultasPresupuestos;
use App\Services\Presupuestos\GestionPresupuestos;
use App\Services\Solicitudes\GestionSolicitudes;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// Carga una demostración local completa sin alterar precios compartidos ni documentos anteriores.
class LiliTechDemoSeeder extends Seeder
{
    private const SERVICIO = 'tienda-online-ecommerce-basico';
    private const TITULO = 'Desarrollo de tienda online LiliTech';

    public function run(): void
    {
        DB::transaction(function () {
            // La versión aceptada identifica el caso terminado. Una segunda ejecución no crea otra tarifa ni proyecto.
            $cliente = User::query()->where('company', 'LiliTech')->sole();
            $gestor = User::query()->where('is_admin', true)->orderBy('id')->firstOrFail();
            $existente = DB::table('project_requests as r')
                ->join('budgets as b', 'b.project_request_id', '=', 'r.id')
                ->join('budget_versions as v', 'v.budget_id', '=', 'b.id')
                ->join('projects as p', 'p.accepted_budget_version_id', '=', 'v.id')
                ->where('r.user_id', $cliente->id)->where('r.title', self::TITULO)
                ->where('v.version_number', 2)->where('v.status', 'accepted')->first(['p.id']);
            if ($existente) {
                $this->command?->info("Caso LiliTech existente: proyecto {$existente->id}.");
                return;
            }
            if (DB::table('project_requests')->where('user_id', $cliente->id)->where('title', self::TITULO)->exists()) {
                throw new RuntimeException('Ya existe una solicitud LiliTech parcial. Revisala antes de repetir la carga.');
            }
            if ($cliente->esCuentaInterna() || !$gestor->puedeGestionarSynaux()) {
                throw new RuntimeException('Las cuentas existentes no tienen los permisos requeridos para este recorrido.');
            }

            [$servicio, $conceptos, $preguntas] = $this->catalogo();
            $catalogo = app(ServiceCatalog::class);
            $respuestas = $this->respuestas($preguntas);
            $calculo = $catalogo->calculate(self::SERVICIO, $respuestas);
            if ($calculo['mode'] !== 'automatic' || (float)$calculo['min'] !== 1135.0
                || (float)$calculo['max'] !== 1135.0 || $calculo['currency'] !== 'USD') {
                throw new RuntimeException('El cálculo del caso LiliTech no coincide con USD 1.135.');
            }
            $estimacion = app(EstimateStore::class)->save($cliente->id, $calculo);

            // La solicitud conserva el snapshot generado por el motor, las respuestas y el contacto del perfil existente.
            $solicitud = app(GestionSolicitudes::class)->save($cliente->id, [
                'service_id' => $servicio, 'estimate_id' => $estimacion, 'title' => self::TITULO,
                'description' => 'Desarrollo de una tienda online especializada en productos tecnológicos, accesorios informáticos y electrónica, con catálogo, búsqueda, filtros, comparación de productos, pagos, envíos y administración de ventas.',
                'visibility' => 'private', 'skills' => [], 'budget_reference' => 'Hasta USD 1.500',
                'desired_deadline' => '45 días', 'publish' => true,
            ]);

            // El documento formal desglosa la base y los adicionales del snapshot, con un concepto por renglón.
            $lineas = [['description' => 'Tienda online básica: WooCommerce, hasta 30 productos, una pasarela de pago y tres rondas de ajustes',
                'quantity' => 1, 'unit_price' => (float)$calculo['base_min']]];
            foreach ($calculo['items'] as $item) {
                $lineas[] = ['description' => $item['name'] . ($item['quantity'] > 1 ? ' · ' . $item['quantity'] . ' ' . $item['unit'] : ''),
                    'quantity' => 1, 'unit_price' => (float)$item['subtotal_min'],
                    'component_id' => $item['component_id']];
            }
            if (ConsultasPresupuestos::importes($lineas, 0)[0] !== 113500) {
                throw new RuntimeException('El presupuesto inicial no conserva el subtotal de la estimación.');
            }
            $presupuestos = app(GestionPresupuestos::class);
            $datos = [
                'request_id' => $solicitud, 'title' => self::TITULO, 'currency_code' => 'USD',
                // El editor formal inicia sin IVA; no se inventa una tasa impositiva para este caso.
                'tax_rate' => 0, 'valid_until' => today()->addDays(15)->toDateString(),
                'estimated_delivery_days' => 45,
                'terms' => 'Incluye hasta 30 productos, una pasarela de pago, personalización básica, panel de administración, diseño responsive y tres rondas de revisiones. El alcance adicional se detalla en los conceptos de esta versión.',
                'modalidad_pago' => 'sena_saldo', 'porcentaje_sena' => 50,
                'instrucciones_transferencia' => 'Coordinar los datos de transferencia con synaux antes de abonar.',
                'send' => true,
            ];
            $primera = $presupuestos->save($this->peticion($gestor, [...$datos, 'items' => $this->sinIdentificadores($lineas)]));
            $presupuestos->decide($this->peticion($cliente, [
                'id' => $primera, 'decision' => 'rejected', 'confirmed' => true,
                'motivo_rechazo' => 'Solicito quitar la pasarela de pago adicional; usaré únicamente la pasarela incluida en el servicio.',
            ]));

            $presupuesto = DB::table('budget_versions')->where('id', $primera)->value('budget_id');
            $segundaLinea = array_values(array_filter($lineas,
                fn(array $linea) => ($linea['component_id'] ?? null) !== $conceptos['pasarela-adicional']));
            if (ConsultasPresupuestos::importes($segundaLinea, 0)[0] !== 108500) {
                throw new RuntimeException('La segunda versión no conserva el subtotal esperado de USD 1.085.');
            }
            $segunda = $presupuestos->save($this->peticion($gestor, [
                ...$datos, 'budget_id' => $presupuesto, 'items' => $this->sinIdentificadores($segundaLinea),
            ]));
            $proyecto = $presupuestos->decide($this->peticion($cliente, [
                'id' => $segunda, 'decision' => 'accepted', 'confirmed' => true,
            ]));
            $this->command?->info("Servicio {$servicio}; estimación {$estimacion}; solicitud {$solicitud}; presupuesto {$presupuesto}; versiones {$primera}/{$segunda}; proyecto {$proyecto}.");
        }, 3);
    }

    // La carga de precios usa el versionado vigente: copia lo anterior y agrega solo los importes de este servicio.
    private function catalogo(): array
    {
        $categoria = DB::table('service_categories')->where('slug', 'tiendas-online')->first();
        $categoriaId = $categoria?->id ?? DB::table('service_categories')->insertGetId([
            'name' => 'Tiendas online', 'slug' => 'tiendas-online',
            'description' => 'Desarrollo y configuración de tiendas de comercio electrónico.', 'active' => true,
        ]);
        $existente = DB::table('services')->where('slug', self::SERVICIO)->first();
        if ($existente) throw new RuntimeException('El servicio ya existe sin el caso completo. Revisá su configuración antes de cargarlo.');
        $servicio = DB::table('services')->insertGetId([
            'service_category_id' => $categoriaId, 'name' => 'Desarrollo Tienda Online (eCommerce Básico)',
            'slug' => self::SERVICIO, 'estimation_mode' => 'automatic', 'active' => false,
            'summary' => 'Tienda online en WooCommerce o Shopify, con hasta 30 productos, pagos y administración.',
            'description' => 'Diseño, configuración y puesta en funcionamiento de una tienda online mediante WooCommerce o Shopify, con personalización básica de plantilla, catálogo de productos, integración de pagos y panel de administración.',
            'deliverables' => json_encode([
                'WooCommerce o Shopify', 'Hasta 30 productos', 'Una pasarela de pago',
                'Personalización básica del tema', 'Panel de administración', 'Diseño responsive',
                'Tres rondas de revisiones y ajustes',
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'excluded_items' => '[]', 'conditions' => null, 'updated_at' => now(),
        ]);

        // Los nueve conceptos específicos tienen precio por unidad; el logotipo enlaza la identidad central vigente.
        $definiciones = [
            'productos-adicionales' => ['Productos adicionales a los 30 incluidos', 'producto', 'cantidad', 3],
            'pasarela-adicional' => ['Pasarela de pago adicional', 'pasarela', 'cantidad', 50],
            'tema-avanzado' => ['Personalización avanzada del tema', 'tema', 'unico', 150],
            'integracion-envios' => ['Integración de sistema de envíos', 'integración', 'unico', 80],
            'filtros-avanzados' => ['Filtros avanzados de productos', 'filtros', 'unico', 75],
            'comparacion-productos' => ['Comparación de productos', 'comparación', 'unico', 80],
            'lista-favoritos' => ['Lista de favoritos', 'lista', 'unico', 60],
            'google-analytics' => ['Integración de Google Analytics', 'integración', 'unico', 50],
            'rondas-adicionales' => ['Rondas adicionales de ajustes', 'ronda', 'cantidad', 30],
        ];
        $conceptos = [];
        foreach ($definiciones as $slug => [$nombre, $unidad, $modo]) {
            $conceptos[$slug] = DB::table('service_components')->insertGetId([
                'service_id' => $servicio, 'name' => $nombre, 'slug' => $slug, 'description' => $nombre,
                'unit_code' => $unidad, 'modo_cobro' => $modo, 'active' => true,
                'is_default' => false, 'default_quantity' => 1,
            ]);
        }
        $compartido = DB::table('shared_components')->where('slug', 'diseno-de-logotipo-profesional')->where('active', 1)->first();
        $vigente = app(PreciosCatalogo::class)->vigente();
        if (!$compartido || !$vigente || $vigente->currency_code !== 'USD'
            || !DB::table('shared_component_prices')->where('tariff_version_id', $vigente->id)
                ->where('shared_component_id', $compartido->id)->exists()) {
            throw new RuntimeException('Falta una tarifa USD vigente o el precio del logotipo compartido.');
        }
        $conceptos['logotipo'] = DB::table('service_components')->insertGetId([
            'service_id' => $servicio, 'shared_component_id' => $compartido->id,
            'name' => $compartido->name, 'slug' => $compartido->slug, 'description' => $compartido->description,
            'unit_code' => $compartido->unit_code, 'modo_cobro' => $compartido->modo_cobro,
            'active' => true, 'is_default' => false, 'default_quantity' => 1,
        ]);
        $preguntas = $this->preguntas($servicio, $conceptos);
        $segmentos = TipoCliente::opcionesActivas();
        if ($segmentos->count() !== 3) throw new RuntimeException('Faltan las tres opciones de tipo de cliente.');
        $importes = ['particular' => 250, 'pyme' => 500, 'empresa' => 750];
        app(PreciosCatalogo::class)->guardarServicio($servicio, [
            'segmentos' => $segmentos->map(fn($s) => ['id' => $s->id, 'min' => $importes[$s->clave_segmento], 'max' => $importes[$s->clave_segmento]])->all(),
            'conceptos' => collect($definiciones)->map(fn($dato, $slug) => [
                'id' => $conceptos[$slug], 'min' => $dato[3], 'max' => $dato[3],
            ])->values()->all(),
        ]);
        if (!app(PreciosCatalogo::class)->tieneCobertura($servicio)) throw new RuntimeException('La tarifa nueva no cubre el servicio.');
        DB::table('services')->where('id', $servicio)->update(['active' => true]);
        return [$servicio, $conceptos, $preguntas];
    }

    // Preguntas propias: una opción sin recargo, tres cantidades opcionales y siete pares Sí/No.
    private function preguntas(int $servicio, array $conceptos): array
    {
        $configuracion = [
            'plataforma' => ['¿Qué plataforma preferís para tu tienda?', 'single_choice', true, null, ['WooCommerce', 'Shopify', 'Necesito asesoramiento'], 'Plataforma y catálogo'],
            'productos' => ['¿Cuántos productos adicionales a los 30 incluidos necesitás?', 'number', false, 'productos-adicionales', [], 'Plataforma y catálogo'],
            'pasarelas' => ['¿Cuántas pasarelas de pago adicionales necesitás?', 'number', false, 'pasarela-adicional', [], 'Pagos e integraciones'],
            'tema' => ['¿Necesitás personalización avanzada del tema?', 'single_choice', true, 'tema-avanzado', ['Sí', 'No'], 'Diseño y marca'],
            'envios' => ['¿Necesitás integrar un sistema de envíos?', 'single_choice', true, 'integracion-envios', ['Sí', 'No'], 'Pagos e integraciones'],
            'filtros' => ['¿Necesitás filtros avanzados de productos?', 'single_choice', true, 'filtros-avanzados', ['Sí', 'No'], 'Plataforma y catálogo'],
            'comparacion' => ['¿Necesitás comparación de productos?', 'single_choice', true, 'comparacion-productos', ['Sí', 'No'], 'Plataforma y catálogo'],
            'favoritos' => ['¿Necesitás una lista de favoritos?', 'single_choice', true, 'lista-favoritos', ['Sí', 'No'], 'Plataforma y catálogo'],
            'logotipo' => ['¿Necesitás diseño de logotipo profesional?', 'single_choice', true, 'logotipo', ['Sí', 'No'], 'Diseño y marca'],
            'analytics' => ['¿Necesitás integrar Google Analytics?', 'single_choice', true, 'google-analytics', ['Sí', 'No'], 'Pagos e integraciones'],
            'rondas' => ['¿Cuántas rondas adicionales a las tres incluidas necesitás?', 'number', false, 'rondas-adicionales', [], 'Diseño y marca'],
        ];
        $preguntas = [];
        foreach ($configuracion as $clave => [$texto, $tipo, $obligatoria, $concepto, $opciones, $categoria]) {
            $id = DB::table('estimator_questions')->insertGetId([
                'service_id' => $servicio, 'quantity_component_id' => $tipo === 'number' ? $conceptos[$concepto] : null,
                'question' => $texto, 'category' => $categoria, 'input_type' => $tipo, 'sort_order' => count($preguntas) + 1,
                'active' => true, 'required' => $obligatoria, 'is_yes_no' => $opciones === ['Sí', 'No'],
            ]);
            $ids = [];
            foreach ($opciones as $orden => $etiqueta) {
                $opcion = DB::table('estimator_options')->insertGetId([
                    'question_id' => $id, 'label' => $etiqueta, 'sort_order' => $orden, 'active' => true,
                ]);
                $ids[$etiqueta] = $opcion;
                if ($etiqueta === 'Sí' && $concepto) {
                    DB::table('estimation_rules')->insert([
                        'estimator_option_id' => $opcion, 'service_component_id' => $conceptos[$concepto],
                        'quantity' => 1, 'active' => true,
                    ]);
                }
            }
            $preguntas[$clave] = ['id' => $id, 'options' => $ids];
        }
        return $preguntas;
    }

    // Las respuestas usan IDs reales; el logotipo rechazado no activa su precio compartido.
    private function respuestas(array $preguntas): array
    {
        $tipo = TipoCliente::opcionesActivas()->firstWhere('clave_segmento', 'pyme');
        return [
            $tipo->question_id => $tipo->id,
            $preguntas['plataforma']['id'] => $preguntas['plataforma']['options']['WooCommerce'],
            $preguntas['productos']['id'] => 20, $preguntas['pasarelas']['id'] => 1,
            $preguntas['tema']['id'] => $preguntas['tema']['options']['Sí'],
            $preguntas['envios']['id'] => $preguntas['envios']['options']['Sí'],
            $preguntas['filtros']['id'] => $preguntas['filtros']['options']['Sí'],
            $preguntas['comparacion']['id'] => $preguntas['comparacion']['options']['Sí'],
            $preguntas['favoritos']['id'] => $preguntas['favoritos']['options']['Sí'],
            $preguntas['logotipo']['id'] => $preguntas['logotipo']['options']['No'],
            $preguntas['analytics']['id'] => $preguntas['analytics']['options']['Sí'],
            $preguntas['rondas']['id'] => 1,
        ];
    }

    // Los presupuestos formales reciben únicamente campos que valida su servicio de dominio.

    private function peticion(User $actor, array $datos): Request
    {
        $peticion = Request::create('/presupuestos', 'POST', $datos);
        $peticion->setUserResolver(fn() => $actor);
        return $peticion;
    }

    private function sinIdentificadores(array $lineas): array
    {
        return array_map(fn(array $linea) => [
            'description' => $linea['description'], 'quantity' => 1, 'unit_price' => $linea['unit_price'],
        ], $lineas);
    }
}
