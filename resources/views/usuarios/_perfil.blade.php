{{-- Perfil y permisos. Sin JavaScript funciona igual: con un perfil distinto de "Personalizado" se aplican sus permisos base. --}}
@php
    $plantillas = collect(\App\Support\Permisos::PERFILES)->mapWithKeys(fn ($p) => [$p => \App\Support\Permisos::plantilla($p)]);
    $actual = old('perfil', $usuario?->perfil ?? 'Inspector / Informante');
    $marcados = old('permisos', $usuario?->permisos ?? \App\Support\Permisos::plantilla('Inspector / Informante'));
@endphp

<div data-plantillas="{{ json_encode($plantillas) }}" data-perfil-permisos>
    <div class="campo">
        <label for="perfil">Perfil</label>
        <select id="perfil" name="perfil">
            @foreach ($perfiles as $perfil)
                <option value="{{ $perfil }}" @selected($actual === $perfil)>{{ $perfil }}</option>
            @endforeach
        </select>
        <p class="ayuda">Al elegir un perfil se aplican sus permisos base. Si marca o desmarca permisos, el perfil pasa a "Personalizado".</p>
    </div>

    <fieldset class="permisos-edicion">
        <legend>Permisos</legend>
        <p class="ayuda">Con un perfil distinto de "Personalizado" el servidor aplica los permisos base del perfil.</p>
        @foreach (\App\Support\Permisos::agrupados() as $grupo => $permisos)
            <div class="grupo-permisos">
                <h3>{{ $grupo }}</h3>
                @foreach ($permisos as $clave => $nombre)
                    <label class="casilla">
                        <input type="checkbox" name="permisos[]" value="{{ $clave }}" @checked(in_array($clave, $marcados, true))>
                        <span><strong>{{ $nombre }}</strong><br><span class="ayuda">{{ \App\Support\Permisos::DESCRIPCIONES[$clave] }}</span></span>
                    </label>
                @endforeach
            </div>
        @endforeach
    </fieldset>
</div>

@push('scripts')
    <script src="{{ asset('js/permisos.js') }}" defer></script>
@endpush
