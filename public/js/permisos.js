// Mejora progresiva (la página funciona igual sin JavaScript): sincroniza el perfil con las casillas de permisos.
(function () {
    'use strict';

    var contenedor = document.querySelector('[data-perfil-permisos]');
    if (!contenedor) { return; }

    var plantillas;
    try { plantillas = JSON.parse(contenedor.getAttribute('data-plantillas')); } catch (e) { return; }

    var selector = contenedor.querySelector('select[name="perfil"]');
    var casillas = contenedor.querySelectorAll('input[name="permisos[]"]');
    if (!selector || !casillas.length) { return; }

    function aplicarPlantilla() {
        var plantilla = plantillas[selector.value];
        if (!plantilla) { return; } // "Personalizado": no se tocan las casillas
        casillas.forEach(function (c) { c.checked = plantilla.indexOf(c.value) !== -1; });
    }

    function marcarPersonalizado() {
        var plantilla = plantillas[selector.value];
        if (!plantilla) { return; }
        var actuales = Array.prototype.filter.call(casillas, function (c) { return c.checked; })
            .map(function (c) { return c.value; });
        var igual = actuales.length === plantilla.length && actuales.every(function (v) { return plantilla.indexOf(v) !== -1; });
        if (!igual) { selector.value = 'Personalizado'; }
    }

    selector.addEventListener('change', aplicarPlantilla);
    casillas.forEach(function (c) { c.addEventListener('change', marcarPersonalizado); });
})();
