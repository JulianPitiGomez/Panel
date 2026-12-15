<div class="h-full bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900 flex flex-col overflow-hidden"
     x-data="{
         temporizadorActivo: null,
         iniciarTemporizador(tiempo = 5) {
             if (this.temporizadorActivo) {
                 clearInterval(this.temporizadorActivo);
             }

             let segundosRestantes = tiempo;
             const contadorElement = document.getElementById('contador');

             if (contadorElement) {
                 contadorElement.textContent = segundosRestantes;
             }

             this.temporizadorActivo = setInterval(() => {
                 segundosRestantes--;

                 if (contadorElement) {
                     contadorElement.textContent = segundosRestantes;

                     if (segundosRestantes <= 3) {
                         contadorElement.className = 'font-bold text-red-500 animate-pulse';
                     } else if (segundosRestantes <= 5) {
                         contadorElement.className = 'font-bold text-yellow-500';
                     } else {
                         contadorElement.className = 'font-bold text-[#FFAF22]';
                     }
                 }

                 if (segundosRestantes <= 0) {
                     clearInterval(this.temporizadorActivo);
                     $wire.call('limpiarPantalla');
                     setTimeout(() => {
                         const input = document.getElementById('codigoInput');
                         if (input) {
                             input.focus();
                             input.select();
                         }
                     }, 200);
                 }
             }, 1000);
         }
     }"
     @iniciar-temporizador.window="iniciarTemporizador($event.detail.tiempo || 5)"
     @enfocar-campo.window="setTimeout(() => { document.getElementById('codigoInput')?.focus(); document.getElementById('codigoInput')?.select(); }, 100)">
    <!-- Header -->
    <div class="bg-gray-800 border-b border-gray-700 p-4">
        <div class="container mx-auto flex items-center justify-between">
            <h1 class="text-2xl font-primary font-bold text-white flex items-center">
                <i class="fas fa-barcode text-[#FFAF22] mr-3"></i>
                Consulta de Precios
            </h1>
            <div class="text-sm text-gray-300 font-secondary">
                {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>
    </div>

    <!-- Contenido Principal -->
    <div class="flex-1 min-h-0 flex flex-col items-center p-4 overflow-y-auto">
        
        @if(!$mostrarInfo)
        <!-- Estado Inicial - Esperando Código -->
        <div class="text-center space-y-1 max-w-2xl m-auto">
            
            <!-- Título -->
            <h2 class="text-4xl font-primary font-bold text-white mb-2">
                Escanee el código de barras
            </h2>
            
            <!-- Campo de Entrada -->
            <div class="space-y-4">
                <div class="relative max-w-md mx-auto">
                    <div
                            x-data
                            x-init="$nextTick(() => { 
                                $refs.input?.focus();
                            })"
                            wire:ignore.self
                        >
                        <input 
                            type="text" 
                            wire:model.live.debounce.500ms="codigoProducto" 
                            wire:keydown.enter="buscarProducto"
                            placeholder="Código del producto..."
                            class="w-full px-6 py-4 text-2xl font-secondary text-center border-2 border-gray-600 rounded-xl bg-gray-800 text-white placeholder-gray-400 focus:border-[#FFAF22] focus:ring-2 focus:ring-[#FFAF22] focus:ring-opacity-50 transition-all duration-200"
                            autofocus
                            autocomplete="off"
                            autocorrect="off"
                            autocapitalize="off"
                            spellcheck="false"
                            id="codigoInput">
                        <div class="absolute inset-y-0 right-0 flex items-center pr-4">
                            <i class="fas fa-search text-gray-400 text-xl"></i>
                        </div>
                    </div>
                </div>
                
                <p class="text-sm text-gray-400 font-secondary">
                    O escriba el código manualmente y presione Enter
                </p>
            </div>

        </div>
        
        @else
        <!-- Información del Producto -->
        @php $compacto = count($otrasPromos) > 0; @endphp
        <div class="text-center {{ $compacto ? 'space-y-3 w-full max-w-6xl' : 'space-y-6 max-w-4xl' }} m-auto animate-fadeIn">
            
            @if($producto && $producto->nombre !== 'PRODUCTO NO ENCONTRADO')
            <!-- Producto Encontrado -->
            <div class="{{ $compacto ? 'space-y-3' : 'space-y-8' }}">
                <!-- Nombre del Producto -->
                <div class="bg-gray-800 bg-opacity-50 rounded-2xl {{ $compacto ? 'p-4' : 'p-8' }} border border-gray-600">
                    <h2 class="text-4xl md:text-3xl font-primary font-bold text-white leading-tight">
                        {{ $producto->nombre }}
                    </h2>
                </div>
                
                <!-- Precio (con promos: precio a la izquierda, promos al costado) -->
                <div class="{{ $compacto ? 'flex flex-col md:flex-row md:items-center gap-4' : '' }}">
                <div class="{{ $compacto ? 'flex-1 min-w-0' : '' }}">
                @if($esPromocion)
                <!-- Promoción Activa -->
                <div class="relative">
                    <!-- Badge de Oferta -->
                    <div class="absolute -top-4 {{ $compacto ? 'right-2' : '-right-4' }} bg-red-500 text-white px-6 py-2 rounded-full transform rotate-12 shadow-lg z-10">
                        <span class="font-bold text-lg">¡OFERTA!</span>
                    </div>
                    
                    <div class="bg-gradient-to-r from-red-500 to-[#FFAF22] rounded-2xl {{ $compacto ? 'p-4' : 'p-8' }} shadow-2xl border-4 border-red-400">
                        <!-- Precio Original Tachado -->
                        <div class="text-2xl text-red-100 font-secondary mb-2">
                            <span class="line-through opacity-75">Precio normal: ${{ $this->getPrecioOriginal() }}</span>
                        </div>
                        
                        <!-- Precio de Oferta -->
                        <div class="text-4xl {{ $compacto ? 'md:text-6xl xl:text-8xl' : 'md:text-8xl' }} font-primary font-black text-white mb-4">
                            ${{ $this->getPrecioMostrar() }}
                        </div>
                        
                        <!-- Información de la Promoción -->
                        <div class="space-y-2">
                            <p class="text-2xl font-secondary font-bold text-red-100">
                                {{ $promocion->nompromo }}
                            </p>
                            @if($this->getFechaVencimientoPromocion() !== '')
                            <p class="text-xl font-secondary text-red-100">
                                <i class="fas fa-calendar-alt mr-2"></i>
                                Válida hasta: {{ $this->getFechaVencimientoPromocion() }}
                            </p>
                            @endif
                            @if($condicionesOferta)
                            <p class="text-xl font-secondary font-bold text-white">
                                <i class="fas fa-info-circle mr-2"></i>{{ implode(' · ', $condicionesOferta) }}
                            </p>
                            @endif
                        </div>
                        
                        <!-- Ahorro -->
                        @php
                            $ahorro = $producto->precioven - $promocion->precio_especial;
                        @endphp
                        @if($ahorro > 0)
                        <div class="mt-4 bg-red-600 bg-opacity-50 rounded-xl p-4">
                            <p class="text-xl font-secondary font-bold text-white">
                                <i class="fas fa-piggy-bank mr-2"></i>
                                Ahorra: ${{ number_format($ahorro, 2, ',', '.') }}
                            </p>
                        </div>
                        @endif
                    </div>
                </div>
                
                @else
                <!-- Precio Normal -->
                <div class="bg-gradient-to-r from-blue-600 to-blue-800 rounded-2xl {{ $compacto ? 'p-5' : 'p-8' }} shadow-2xl border-2 border-blue-500">
                    <div class="text-4xl {{ $compacto ? 'md:text-6xl xl:text-8xl' : 'md:text-8xl' }} font-primary font-black text-white">
                        ${{ $this->getPrecioMostrar() }}
                    </div>
                    <p class="text-2xl font-secondary text-blue-100 mt-4">
                        Precio vigente
                    </p>
                </div>
                @endif
                
                </div>

                <!-- Otras promociones del artículo -->
                @if($compacto)
                <div class="text-left md:w-72 lg:w-80 shrink-0">
                    <p class="text-base font-secondary font-semibold text-[#FFAF22] mb-2">
                        <i class="fas fa-tags mr-2"></i>{{ count($otrasPromos) === 1 ? 'También tiene esta promo' : 'También tiene estas promos' }}
                    </p>
                    <div class="space-y-2">
                        @foreach($otrasPromos as $promo)
                        <div class="bg-gray-800 rounded-xl px-4 py-2 border border-[#FFAF22]/40">
                            <p class="text-lg font-primary font-bold text-white leading-tight">{{ $promo['texto'] }}</p>
                            @if($promo['nombre'] !== '')
                            <p class="text-sm font-secondary text-gray-300 leading-snug">{{ $promo['nombre'] }}</p>
                            @endif
                            @if($promo['condiciones'])
                            <p class="text-xs font-secondary text-gray-400 leading-snug">{{ implode(' · ', $promo['condiciones']) }}</p>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
                </div>

                <!-- Código del Producto -->
                <div class="bg-gray-700 bg-opacity-50 rounded-xl {{ $compacto ? 'p-2' : 'p-4' }}">
                    <p class="text-xl font-secondary text-gray-300">
                        <i class="fas fa-barcode mr-2"></i>
                        Código: {{ $codigoProducto }}
                    </p>
                </div>
            </div>
            
            @else
            <!-- Producto No Encontrado -->
            <div class="space-y-8">
                <div class="bg-red-600 bg-opacity-20 rounded-full p-8 mx-auto w-32 h-32 flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-500 text-6xl"></i>
                </div>
                
                <div class="bg-red-800 bg-opacity-50 rounded-2xl p-8 border-2 border-red-600">
                    <h2 class="text-4xl md:text-5xl font-primary font-bold text-red-300 mb-4">
                        PRODUCTO NO ENCONTRADO
                    </h2>
                    <p class="text-xl font-secondary text-red-200">
                        <i class="fas fa-barcode mr-2"></i>
                        Código: {{ $codigoProducto }}
                    </p>
                </div>
                
                <p class="text-lg font-secondary text-gray-300">
                    Verifique el código e intente nuevamente
                </p>
            </div>
            @endif
            
            <!-- Contador de Tiempo -->
            <div class="{{ $compacto ? '' : 'mt-8' }}">
                <div class="bg-gray-800 bg-opacity-50 rounded-xl {{ $compacto ? 'p-2' : 'p-4' }}">
                    <p class="text-lg font-secondary text-gray-300">
                        <i class="fas fa-clock mr-2"></i>
                        La pantalla se limpiará automáticamente en <span id="contador" class="font-bold text-[#FFAF22]">{{ $tiempoMostrar }}</span> segundos
                    </p>
                </div>
            </div>
            
            <!-- Botón Manual de Limpiar -->
            <div class="{{ $compacto ? '' : 'mt-6' }}">
                <button
                    type="button"
                    x-on:click="$wire.call('limpiarPantalla').then(() => { setTimeout(() => { const input = document.getElementById('codigoInput'); if (input) { input.focus(); input.select(); } }, 200); })"
                    class="{{ $compacto ? 'px-6 py-2' : 'px-8 py-4' }} bg-gray-700 hover:bg-gray-600 text-white rounded-xl font-secondary text-lg transition-colors duration-200">
                    <i class="fas fa-refresh mr-2"></i>
                    Nueva Consulta
                </button>
            </div>
        </div>
        @endif
    </div>
    
    <!-- Footer -->
    <div class="bg-gray-800 border-t border-gray-700 p-4">
        <div class="container mx-auto text-center">
            <p class="text-sm text-gray-400 font-secondary">
                Escanee un código de barras o escriba el código del producto para consultar precios
            </p>
        </div>
    </div>
</div>
    <!-- Estilos adicionales -->
    @push('styles')
    <style>
    .animate-fadeIn {
        animation: fadeIn 0.5s ease-in-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Evitar zoom en móviles */
    input[type="text"] {
        font-size: 16px !important;
    }

    @media (max-width: 768px) {
        input[type="text"] {
            font-size: 18px !important;
        }
    }
    </style>
    @endpush


