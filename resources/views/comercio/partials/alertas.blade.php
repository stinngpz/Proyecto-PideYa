{{-- Aviso de pedidos nuevos en todo el panel del comercio: sonido, mensaje y contador en la pestaña --}}
<div id="alerta-pedido" class="fixed right-6 bottom-6 z-[9999] hidden w-80 rounded-2xl border-2 border-[#76BB20] bg-white p-4 shadow-2xl dark:bg-gray-800">
    <p class="text-xs font-semibold tracking-wide text-[#459361] uppercase">Pedido nuevo</p>
    <p id="alerta-texto" class="mt-1 text-lg font-bold text-gray-800 dark:text-white"></p>
    <div class="mt-3 flex gap-2">
        <a id="alerta-enlace" href="#" class="flex-1 rounded-lg bg-[#459361] px-3 py-2 text-center text-sm font-semibold text-white">Ver pedido</a>
        <button type="button" id="alerta-cerrar" class="rounded-lg px-3 py-2 text-sm font-semibold text-gray-500">Cerrar</button>
    </div>
</div>

<script>
(() => {
    const urlNovedades = @json(route('comercio.pedidos.novedades'));
    const urlPedidos = @json(url('/comercio/pedidos'));
    const tituloBase = document.title;
    const caja = document.getElementById('alerta-pedido');
    let audio = null;

    // El navegador solo deja sonar audio después de que el usuario interactúa con la página
    const activarAudio = () => { audio ??= new (window.AudioContext || window.webkitAudioContext)(); };
    document.addEventListener('click', activarAudio, { once: true });
    document.addEventListener('keydown', activarAudio, { once: true });

    function sonar() {
        if (!audio) return;
        [0, 0.3].forEach((retraso) => {
            const tono = audio.createOscillator();
            const volumen = audio.createGain();
            tono.frequency.value = 880;
            volumen.gain.value = 0.25;
            tono.connect(volumen).connect(audio.destination);
            tono.start(audio.currentTime + retraso);
            tono.stop(audio.currentTime + retraso + 0.18);
        });
    }

    // El aviso se guarda para que siga visible si la página se recarga, hasta que lo cierren o lo abran
    function avisar(idPedido, pendientes) {
        sessionStorage.setItem('pideya.aviso', JSON.stringify({ idPedido, pendientes }));
        document.getElementById('alerta-texto').textContent = `Pedido #${idPedido}` + (pendientes > 1 ? ` (${pendientes} por aceptar)` : '');
        document.getElementById('alerta-enlace').href = `${urlPedidos}/${idPedido}`;
        caja.classList.remove('hidden');
    }

    function quitarAviso() {
        sessionStorage.removeItem('pideya.aviso');
        caja.classList.add('hidden');
    }

    document.getElementById('alerta-cerrar').addEventListener('click', quitarAviso);
    document.getElementById('alerta-enlace').addEventListener('click', () => sessionStorage.removeItem('pideya.aviso'));

    const avisoGuardado = JSON.parse(sessionStorage.getItem('pideya.aviso') || 'null');
    if (avisoGuardado) avisar(avisoGuardado.idPedido, avisoGuardado.pendientes);

    // El último pedido visto se recuerda al cambiar de página para no sonar dos veces por el mismo
    const leerVisto = () => sessionStorage.getItem('pideya.ultimoPedido');
    const guardarVisto = (id) => sessionStorage.setItem('pideya.ultimoPedido', String(id));

    async function revisar() {
        const datos = await fetch(urlNovedades, { headers: { Accept: 'application/json' } })
            .then((r) => (r.ok ? r.json() : null))
            .catch(() => null);
        if (!datos) return;

        document.title = datos.pendientes > 0 ? `(${datos.pendientes}) ${tituloBase}` : tituloBase;

        const visto = leerVisto();
        if (visto !== null && datos.ultimo > Number(visto)) {
            sonar();
            avisar(datos.ultimo, datos.pendientes);
            window.dispatchEvent(new CustomEvent('pideya-pedido-nuevo', { detail: datos }));
        }
        if (visto === null || datos.ultimo > Number(visto)) guardarVisto(datos.ultimo);
    }

    revisar();
    setInterval(revisar, 10000);
})();
</script>
