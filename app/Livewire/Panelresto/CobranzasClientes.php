<?php
namespace App\Livewire\Panelresto;

use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Livewire\Attributes\Layout;

class CobranzasClientes extends Component
{
    use WithPagination;

    public $fechaDesde;
    public $fechaHasta;
    public $clienteSeleccionado = '';
    public $cajaSeleccionada = '';
    public $soloSinCerrar = false;

    // Datos
    public $resumenFormasPago = [];
    public $totalPagos = 0;

    // Panel lateral
    public $mostrarDetallePago = false;
    public $pagoSeleccionado = null;
    public $detallePagoCon = [];

    // Configuración
    public $mostrarDetalle = true;
    public $mostrarResumen = true;
    public $paginacionSize = 20; // Elementos por página

    protected $tablePrefix;
    protected $paginationTheme = 'tailwind';

    private const FORMA_PAGCON = "CASE WHEN pc.OBSERVA LIKE '% NRO % VTO %' OR pc.OBSERVA LIKE 'CHEQUE%' THEN 'CHEQUES' ELSE COALESCE(NULLIF(TRIM(SUBSTRING_INDEX(pc.OBSERVA, ':', 1)), ''), 'Sin especificar') END";

    public function mount()
    {
        $this->setupClientDatabase();

        // Fechas por defecto (últimos 7 días)
        $this->fechaDesde = Carbon::now()->subDays(7)->format('Y-m-d');
        $this->fechaHasta = Carbon::now()->format('Y-m-d');

        $this->calcularTotalPagos();
        $this->calcularResumenFormasPago();
    }

    private function setupClientDatabase()
    {
        $clientId = session('client_id');
        if ($clientId) {
            $cliente = \App\Models\Cliente::find($clientId);

            if ($cliente) {
                \Illuminate\Support\Facades\Config::set('database.connections.client_db.database', $cliente->base);
                DB::purge('client_db');
                session(['client_table_prefix' => $cliente->getTablePrefix()]);
                $this->tablePrefix = $cliente->getTablePrefix();
            }
        }
    }

    public function getPagosProperty()
    {
        $this->setupClientDatabase();

        $query = DB::connection('client_db')
            ->table($this->tablePrefix . 'pagos as p')
            ->leftJoin($this->tablePrefix . 'clientes as c', 'p.CLIENTE', '=', 'c.codigo')
            ->select(
                'p.NUMERO',
                'p.CLIENTE',
                'c.nombre as cliente_nombre',
                'p.TOTAL',
                'p.FECHA',
                'p.USUARIO',
                'p.OBSERVA',
                'p.caja',
                'p.id_cierre',
                'p.checkeado'
            )
            ->whereBetween('p.FECHA', [$this->fechaDesde, $this->fechaHasta])
            ->orderBy('p.FECHA', 'desc')
            ->orderBy('p.NUMERO', 'desc');

        // Filtros adicionales
        if ($this->clienteSeleccionado) {
            $query->where('p.CLIENTE', $this->clienteSeleccionado);
        }

        if ($this->cajaSeleccionada) {
            $query->where('p.caja', $this->cajaSeleccionada);
        }

        if ($this->soloSinCerrar) {
            $query->where('p.checkeado', true);
        }

        return $query->paginate($this->paginacionSize);
    }

    public function calcularTotalPagos()
    {
        $this->setupClientDatabase();

        $query = DB::connection('client_db')
            ->table($this->tablePrefix . 'pagos as p')
            ->whereBetween('p.FECHA', [$this->fechaDesde, $this->fechaHasta]);

        // Aplicar los mismos filtros
        if ($this->clienteSeleccionado) {
            $query->where('p.CLIENTE', $this->clienteSeleccionado);
        }

        if ($this->cajaSeleccionada) {
            $query->where('p.caja', $this->cajaSeleccionada);
        }

        if ($this->soloSinCerrar) {
            $query->where('p.checkeado', true);
        }

        $this->totalPagos = $query->sum('TOTAL');
    }

    public function calcularResumenFormasPago()
    {
        $this->setupClientDatabase();

        $query = DB::connection('client_db')
            ->table($this->tablePrefix . 'pagcon as pc')
            ->join($this->tablePrefix . 'pagos as p', 'pc.NUMERO', '=', 'p.NUMERO')
            ->select(
                // El nombre sale de pagcon.OBSERVA (como en concfact): CODCON no siempre es
                // un código de forpag (anticipos, retenciones, cheques, MP). Los cheques traen
                // banco/número/vto en el texto y "MERCADO PAGO: 123" trae el nro de operación.
                DB::raw(self::FORMA_PAGCON . ' as forma_pago'),
                DB::raw('SUM(pc.IMPORTE) as total_importe'),
                DB::raw('COUNT(*) as cantidad_pagos')
            )
            ->whereBetween('p.FECHA', [$this->fechaDesde, $this->fechaHasta]);

        if ($this->clienteSeleccionado) {
            $query->where('p.CLIENTE', $this->clienteSeleccionado);
        }

        if ($this->cajaSeleccionada) {
            $query->where('p.caja', $this->cajaSeleccionada);
        }

        if ($this->soloSinCerrar) {
            $query->where('p.checkeado', true);
        }

        $this->resumenFormasPago = $query
            ->groupBy('forma_pago')
            ->orderBy('total_importe', 'desc')
            ->get();
    }

    public function limpiarFiltros()
    {
        $this->clienteSeleccionado = '';
        $this->cajaSeleccionada = '';
        $this->soloSinCerrar = false;
        $this->fechaDesde = Carbon::now()->subDays(7)->format('Y-m-d');
        $this->fechaHasta = Carbon::now()->format('Y-m-d');

        $this->resetPage(); // Resetear paginación
        $this->actualizarDatos();
    }

    public function toggleDetalle()
    {
        $this->mostrarDetalle = !$this->mostrarDetalle;

        // Si se oculta el detalle, cerrar también el panel de detalle del pago
        if (!$this->mostrarDetalle) {
            $this->cerrarDetallePago();
        }
    }

    public function toggleResumen()
    {
        $this->mostrarResumen = !$this->mostrarResumen;
    }

    public function verDetallePago($numeroPago)
    {
        $this->setupClientDatabase();

        // Obtener información del pago
        $this->pagoSeleccionado = DB::connection('client_db')
            ->table($this->tablePrefix . 'pagos as p')
            ->leftJoin($this->tablePrefix . 'clientes as c', 'p.CLIENTE', '=', 'c.codigo')
            ->select(
                'p.NUMERO',
                'p.CLIENTE',
                'c.nombre as cliente_nombre',
                'p.TOTAL',
                'p.FECHA',
                'p.USUARIO',
                'p.OBSERVA',
                'p.caja',
                'p.id_cierre',
                'p.checkeado'
            )
            ->where('p.NUMERO', $numeroPago)
            ->first();

        // Obtener detalle de formas de pago
        $this->detallePagoCon = DB::connection('client_db')
            ->table($this->tablePrefix . 'pagcon as pc')
            ->select(
                'pc.CODCON',
                DB::raw(self::FORMA_PAGCON . ' as forma_pago'),
                'pc.IMPORTE',
                'pc.OBSERVA',
                'pc.tipocon'
            )
            ->where('pc.NUMERO', $numeroPago)
            ->orderBy('pc.IMPORTE', 'desc')
            ->get();

        $this->mostrarDetallePago = true;
    }

    public function cerrarDetallePago()
    {
        $this->mostrarDetallePago = false;
        $this->pagoSeleccionado = null;
        $this->detallePagoCon = [];
    }

    public function cambiarTamanoPagina($size)
    {
        $this->paginacionSize = $size;
        $this->resetPage();
    }

    private function actualizarDatos()
    {
        $this->calcularTotalPagos();
        $this->calcularResumenFormasPago();
    }

    #[Layout('layouts.app')]
    public function render()
    {
        $this->setupClientDatabase();

        $clientes = DB::connection('client_db')
            ->table($this->tablePrefix . 'clientes')
            ->select('codigo', 'nombre')
            ->orderBy('nombre')
            ->get();

        $cajas = DB::connection('client_db')
            ->table($this->tablePrefix . 'pagos')
            ->select('caja')
            ->distinct()
            ->whereNotNull('caja')
            ->orderBy('caja')
            ->get();

        return view('panelresto.cobranzas-clientes', [
            'pagos' => $this->pagos,
            'clientes' => $clientes,
            'cajas' => $cajas,
        ]);
    }

    // Watchers para actualizar automáticamente
    public function updated($propertyName)
    {
        if (in_array($propertyName, ['fechaDesde', 'fechaHasta', 'clienteSeleccionado', 'cajaSeleccionada', 'soloSinCerrar'])) {
            $this->resetPage(); // Resetear a la primera página cuando cambian los filtros
            $this->actualizarDatos();
        }
    }
}
