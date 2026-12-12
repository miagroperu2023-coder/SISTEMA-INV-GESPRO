<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">
            <img src="{{ asset('logo.jpeg') }}" alt="" class="img-fluid"
                style="width: 45px; height: 50px; border-radius: 10%">
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
            aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav flex-wrap">

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('sales.index') ? 'active' : '' }}"
                        href="{{ route('sales.index') }}">Ventas</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('caja.index') ? 'active' : '' }}"
                        href="{{ route('caja.index') }}">Caja</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('clients.index') ? 'active' : '' }}"
                        href="{{ route('clients.index') }}">Clientes</a>
                </li>

                @if (auth()->user()->esDuenoOAdmin())

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs(['products.index', 'importar.index', 'categories.index', 'sizesets.index', 'fotos.index']) ? 'active' : '' }}"
                            href="#" id="dropdownCatalogo" role="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            Catálogo
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="dropdownCatalogo">
                            <li><a class="dropdown-item {{ request()->routeIs('products.index') ? 'active' : '' }}"
                                    href="{{ route('products.index') }}">Productos</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('fotos.index') ? 'active' : '' }}"
                                    href="{{ route('fotos.index') }}">Fotos</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('importar.index') ? 'active' : '' }}"
                                    href="{{ route('importar.index') }}">Importar</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('categories.index') ? 'active' : '' }}"
                                    href="{{ route('categories.index') }}">Categorías</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('sizesets.index') ? 'active' : '' }}"
                                    href="{{ route('sizesets.index') }}">Tallas</a></li>
                        </ul>
                    </li>

                    @php $negocioActivo = auth()->user()->negocioActivo(); @endphp

                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs(['configuracion.index', 'series.index', 'comprobantes.index', 'sedes.index', 'equipo.index','anterior.index']) ? 'active' : '' }}"
                            href="#" id="dropdownNegocio" role="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            Negocio
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="dropdownNegocio">
                            <li><a class="dropdown-item {{ request()->routeIs('configuracion.index') ? 'active' : '' }}"
                                    href="{{ route('configuracion.index') }}">Configuración</a></li>

                            @if ($negocioActivo && $negocioActivo->tipo_documento === 'ruc')
                                <li><a class="dropdown-item {{ request()->routeIs('series.index') ? 'active' : '' }}"
                                        href="{{ route('series.index') }}">Series</a></li>
                                <li><a class="dropdown-item {{ request()->routeIs('comprobantes.index') ? 'active' : '' }}"
                                        href="{{ route('comprobantes.index') }}">Comprobantes</a></li>
                            @endif

                            <li><a class="dropdown-item {{ request()->routeIs('sedes.index') ? 'active' : '' }}"
                                    href="{{ route('sedes.index') }}">Sedes</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('equipo.index') ? 'active' : '' }}"
                                    href="{{ route('equipo.index') }}">Equipo</a></li>
                            <li><a class="dropdown-item {{ request()->routeIs('anterior.index') ? 'active' : '' }}"
                                    href="{{ route('anterior.index') }}">Ventas anteriores</a></li>
                        </ul>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('reports.index') ? 'active' : '' }}"
                            href="{{ route('reports.index') }}">Reportes</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('investment.index') ? 'active' : '' }}"
                            href="{{ route('investment.index') }}">Inversiones</a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('cambio.index') ? 'active' : '' }}"
                            href="{{ route('cambio.index') }}">Cambio/devolución</a>
                    </li>

                    @livewire('sede.sede-selector')
                @endif

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle {{ request()->routeIs(['perfil.index']) ? 'active' : '' }}"
                        href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        Cerrar Sistema
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="navbarDropdown">
                        <li><a class="dropdown-item" href="#">Hola: {{ auth()->user()->name }} </a></li>
                        <li>
                            <a class="dropdown-item {{ request()->routeIs('perfil.index') ? 'active' : '' }}"
                                href="{{ route('perfil.index') }}">Perfil</a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li class="text-center">
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="btn btn-danger w-100">Cerrar Sistema</button>
                            </form>
                        </li>
                    </ul>
                </li>

            </ul>
        </div>
    </div>
</nav>
