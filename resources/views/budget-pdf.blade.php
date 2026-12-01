<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Presupuesto synaux</title>
    <style>
        {!! file_get_contents(resource_path('css/documentos/paleta-documental.css')) !!}

        /* La impresión usa las fuentes y los recursos locales de la marca con paginación de tablas. */
        @font-face {
            font-family: Nunito;
            src: url("{{ resource_path('fonts/Nunito-Regular.ttf') }}") format("truetype");
        }

        @font-face {
            font-family: SpaceGrotesk;
            src: url("{{ resource_path('fonts/SpaceGrotesk-Bold.ttf') }}") format("truetype");
        }

        @font-face {
            font-family: Nunito;
            font-weight: bold;
            src: url("{{ resource_path('fonts/Nunito-Bold.ttf') }}") format("truetype");
        }

        @page {
            margin: 32px 36px;
        }

        body {
            font-family: Nunito, sans-serif;
            font-size: 12px;
            color: #153b64;
            line-height: 1.45;
        }

        h1, h2, h3 {
            font-family: SpaceGrotesk, sans-serif;
        }

        h1 {
            font-size: 23px;
            margin: 10px 0 4px;
        }

        h2 {
            font-size: 16px;
            margin: 16px 0 8px;
            page-break-after: avoid;
        }

        h3 {
            margin: 0 0 8px;
            font-size: 13px;
        }

        p {
            margin: 3px 0;
            overflow-wrap: break-word;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        /* Dompdf compone el mismo membrete con celdas que se mantienen juntas al imprimir. */
        .document-heading, .document-dates {
            page-break-inside: avoid;
        }

        .document-heading td {
            padding: 11px 18px;
            vertical-align: middle;
        }

        .document-heading img {
            display: block;
            width: 82px;
            height: auto;
        }

        .document-label {
            margin: 0 0 4px;
            font-family: SpaceGrotesk, sans-serif;
            font-size: 17px;
            text-transform: uppercase;
        }

        .document-number {
            margin: 0;
            font-size: 10px;
        }

        .document-dates td {
            padding: 7px 14px;
            font-size: 10px;
        }

        .document-title {
            margin: 15px 0 9px;
            page-break-after: avoid;
        }

        .document-section-title {
            font-size: 12px;
        }

        .document-party {
            width: 50%;
            padding: 8px 10px;
            vertical-align: top;
            border: 4px solid white;
        }

        .document-party h3 {
            margin-bottom: 7px;
            padding-bottom: 4px;
            border-bottom: 1px solid #d2e7e9;
            color: #1f6f7f;
            font-size: 10px;
            text-transform: uppercase;
        }

        .document-party p {
            margin: 2px 0;
            line-height: 1.28;
        }

        .document-items th {
            text-align: left;
            font-size: 10px;
        }

        .document-items td, .document-items th {
            padding: 7px;
            border-bottom: 1px solid #d2e7e9;
        }

        .document-items td {
            vertical-align: top;
            overflow-wrap: break-word;
        }

        .document-items p {
            color: #446075;
            font-size: 10px;
        }

        .document-items thead {
            display: table-header-group;
        }

        .document-items tr {
            page-break-inside: avoid;
        }

        .amount, .document-items th.amount {
            text-align: right;
        }

        .quantity, .document-items th.quantity {
            text-align: center;
        }

        .totals {
            width: 48%;
            margin: 10px 0 0 auto;
            page-break-inside: avoid;
        }

        .totals td {
            padding: 4px 7px;
            border-bottom: 1px solid #d2e7e9;
        }

        .document-grand-total {
            font-size: 13px;
            font-weight: bold;
        }

        .terms {
            white-space: pre-wrap;
        }

        /* Las cuotas y sus instrucciones se leen juntas si el bloque cabe en una página. */
        .document-conditions {
            margin-top: 10px;
            padding: 8px 11px;
            border: 1px solid #d2e7e9;
        }

        .payment-plan {
            page-break-inside: avoid;
        }

        .document-conditions h2 {
            margin: 0 0 6px;
        }

        .payment-plan p {
            line-height: 1.3;
            margin: 2px 0;
        }

        .payment-plan h3 {
            margin: 6px 0 3px;
        }

        /* Las instrucciones breves quedan al lado de las cuotas. Las extensas usan todo el ancho. */
        .payment-columns .payment-installments {
            float: left;
            width: 55%;
        }

        .payment-columns .payment-transfer {
            float: right;
            width: 42%;
        }

        .payment-columns h3 {
            margin-top: 0;
        }

        .payment-clear {
            clear: both;
        }

        .document-footer {
            margin-top: 10px;
            page-break-before: avoid;
            border-top: 1px solid #d2e7e9;
            padding: 6px 12px;
            text-align: center;
            font-size: 10px;
        }
    </style>
</head>
<body class="budget-document">
@php
    // El documento muestra la moneda de la versión, con un formato independiente de la configuración del equipo.
    $money = fn ($value) => $budget['currency_code'].' '.number_format((float) $value, 2, ',', '.');
    $date = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d/m/Y') : 'A coordinar';
    $client = $budget['client'] ?? [];
    $issuer = $budget['issuer'] ?? [];
    $transfer = $budget['plan_pago']['instrucciones'] ?? '';
    $transferInColumns = $transfer !== '' && mb_strlen($transfer) <= 240 && substr_count($transfer, "\n") <= 4;
    // Las nuevas propuestas muestran un importe por concepto; las versiones históricas retienen sus cantidades.
    $items = collect($budget['items']);
    $mostrarCantidad = $items->contains(fn ($item) => (float) $item->quantity !== 1.0);
    $tieneImportes = $items->contains(fn ($item) => is_numeric($item->unit_price));
    $pendiente = $items->contains(fn ($item) => $item->unit_price === null || $item->unit_price === '');
    $formatoPrecio = fn ($value) => is_numeric($value) ? $money($value) : 'A cotizar';
@endphp
<table class="document-heading">
    <tr>
        <td><img src="{{ $logo }}" alt="synaux"></td>
        <td class="amount">
            <p class="document-label">Presupuesto</p>
            <p class="document-number">PRE-{{ $budget['budget_id'] }} · Versión {{ $budget['version_number'] }}{{ $budget['status'] === 'draft' ? ' · Borrador' : '' }}</p>
        </td>
    </tr>
</table>
<table class="document-dates">
    <tr>
        <td>Fecha: {{ $date($budget['sent_at'] ?? $budget['created_at']) }}</td>
        <td class="amount">Válido hasta: {{ $date($budget['valid_until']) }}</td>
    </tr>
</table>
<h1 class="document-title">{{ $budget['title'] }}</h1>
<table class="document-parties">
    <tr>
        <td class="document-party"><h3>Cliente</h3>
            <p><strong>{{ ($client['company'] ?? '') ?: ($client['name'] ?? 'Cliente por definir') }}</strong></p>
            @if(!empty($client['company']) && !empty($client['name']))
                <p>{{ $client['name'] }}</p>
            @endif
            @if(!empty($client['cuit']))
                <p>CUIT {{ $client['cuit'] }}</p>
            @endif
            @foreach(['email','phone','address'] as $field)
                @if(!empty($client[$field]))
                    <p>{{ $client[$field] }}</p>
                @endif
            @endforeach</td>
        <td class="document-party"><h3>Proveedor</h3>
            <p><strong>{{ $issuer['name'] ?? 'synaux' }}</strong></p>
            {{-- El CUIT se imprime con los datos de la versión guardada del presupuesto. --}}
            @if(!empty($issuer['cuit']))
                <p>CUIT {{ $issuer['cuit'] }}</p>
            @endif
            {{-- La identidad de emisión corresponde a la instantánea guardada con esta versión. --}}
            @foreach(['contact', 'email', 'phone', 'address'] as $field)
                @if(!empty($issuer[$field]))
                    <p>{{ $issuer[$field] }}</p>
                @endif
            @endforeach</td>
    </tr>
</table>
<h2 class="document-section-title">Detalle de servicios</h2>
<table class="document-items">
    <thead>
    <tr>
        <th style="width:{{ $mostrarCantidad ? '58%' : '76%' }}">Concepto y alcance</th>
        @if($mostrarCantidad)
            <th class="quantity" style="width:8%">Cant.</th>
            <th class="amount" style="width:17%">Precio unit.</th>
            <th class="amount" style="width:17%">Subtotal</th>
        @else
            <th class="amount" style="width:24%">Importe</th>
        @endif
    </tr>
    </thead>
    <tbody>
    @foreach($budget['items'] as $item)
        @php
            // La primera línea identifica el concepto. El resto conserva el alcance guardado.
            [$concepto, $alcance] = array_pad(explode("\n", (string) $item->description, 2), 2, '');
        @endphp
        <tr>
            <td><strong>{{ $concepto ?: 'Servicio por definir' }}</strong>
                @if($alcance !== '')
                    <p class="terms">{{ $alcance }}</p>
                @endif
            </td>
            @if($mostrarCantidad)
                <td class="quantity">{{ $item->quantity }}</td>
                <td class="amount">{{ $formatoPrecio($item->unit_price) }}</td>
                <td class="amount">{{ is_numeric($item->unit_price) ? $money($item->quantity * $item->unit_price) : 'A cotizar' }}</td>
            @else
                <td class="amount">{{ $formatoPrecio($item->unit_price) }}</td>
            @endif
        </tr>
    @endforeach
    </tbody>
</table>
<table class="totals">
    <tr>
        <td>Subtotal{{ $pendiente ? ' cotizado' : '' }}</td>
        <td class="amount">{{ $tieneImportes ? $money($budget['subtotal']) : 'Por definir' }}</td>
    </tr>
    <tr>
        <td>{{ (float) $budget['tax_rate'] > 0 ? 'IVA ('.(float) $budget['tax_rate'].'%)' : 'IVA no incluido' }}</td>
        <td class="amount">{{ $tieneImportes ? $money($budget['total'] - $budget['subtotal']) : '—' }}</td>
    </tr>
    <tr class="document-grand-total">
        <td>{{ !$tieneImportes ? 'Total por definir' : ($pendiente ? 'Subtotal valorado' : 'Total') }}</td>
        <td class="amount">{{ $tieneImportes ? $money($budget['total']) : 'Sin importes definidos' }}</td>
    </tr>
</table>
<div class="document-conditions">
    <h2 class="document-section-title">Plazos y condiciones</h2>
    <p>Entrega estimada: {{ $budget['estimated_delivery_days'] }} días desde el inicio acordado.</p>
    <p class="terms">{{ $budget['terms'] }}</p>
</div>
{{-- El PDF conserva las cuotas y las instrucciones de la versión emitida. --}}
@if(!empty($budget['plan_pago']['cuotas']))
    <div class="document-conditions payment-plan{{ $transferInColumns ? ' payment-columns' : '' }}">
        <h2 class="document-section-title">Plan de pago</h2>
        <div class="payment-installments">
            @foreach($budget['plan_pago']['cuotas'] as $cuota)
                <p><strong>{{ $cuota['titulo'] }}@if(isset($cuota['porcentaje']))
                            · {{ $cuota['porcentaje'] }}%
                        @endif · {{ $money($cuota['importe_centavos'] / 100) }}</strong></p>
                <p>{{ $cuota['momento'] }}</p>
            @endforeach
        </div>
        @if($transfer !== '')
            <div class="payment-transfer">
                <h3>Datos para la transferencia</h3>
                <p class="terms">{{ $transfer }}</p>
            </div>
        @endif
        <div class="payment-clear"></div>
    </div>
@endif
<p class="document-footer">{{ $issuer['name'] ?? 'synaux' }}
    @foreach(['email', 'phone'] as $field)
        @if(!empty($issuer[$field])) · {{ $issuer[$field] }}@endif
    @endforeach
</p>
</body>
</html>
