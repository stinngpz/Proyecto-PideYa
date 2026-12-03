{{-- Bienvenida animada: la moto entra, se enciende "PideYa" y la moto sale. Una vez por visita; un clic la salta. --}}
<div id="splash" role="presentation">
    <div class="splash-escena">
        <svg class="splash-moto" viewBox="0 0 240 160" aria-hidden="true">
            <g class="splash-velocidad" stroke="#76BB20" stroke-width="4" stroke-linecap="round">
                <line x1="2" y1="70" x2="24" y2="70" />
                <line x1="10" y1="88" x2="30" y2="88" />
                <line x1="0" y1="106" x2="18" y2="106" />
            </g>

            <ellipse cx="122" cy="150" rx="88" ry="6" fill="#022c22" opacity="0.12" />

            <g class="splash-cuerpo">
                <rect x="30" y="46" width="40" height="36" rx="5" fill="#76BB20" />
                <rect x="30" y="46" width="40" height="8" rx="4" fill="#5e9a17" />
                <circle cx="50" cy="66" r="6" fill="#F0E7E2" />

                <path d="M40 114 Q40 88 70 86 L104 86 Q112 86 112 96 L112 114 Z" fill="#459361" />
                <rect x="66" y="80" width="40" height="8" rx="4" fill="#022c22" />
                <rect x="70" y="106" width="76" height="10" rx="5" fill="#459361" />
                <path d="M138 114 L150 70 L163 70 L160 82 L151 114 Z" fill="#459361" />
                <path d="M162 114 Q182 94 202 114 Z" fill="#3a7f53" />
                <path d="M42 114 Q62 96 82 114 Z" fill="#3a7f53" />
                <circle cx="166" cy="78" r="4" fill="#F0E7E2" />

                <path d="M101 82 L124 92 L134 108" fill="none" stroke="#1f2937" stroke-width="11" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M100 82 L113 54" stroke="#022c22" stroke-width="17" stroke-linecap="round" />
                <path d="M114 58 L158 66" stroke="#022c22" stroke-width="8" stroke-linecap="round" />
                <path d="M152 70 L170 61" stroke="#022c22" stroke-width="5" stroke-linecap="round" />
                <circle cx="159" cy="66" r="4.5" fill="#F0E7E2" />
                <circle cx="119" cy="38" r="14" fill="#76BB20" />
                <rect x="121" y="33" width="13" height="9" rx="4" fill="#F0E7E2" />
            </g>

            <g class="splash-rueda">
                <circle cx="62" cy="130" r="20" fill="#1f2937" />
                <circle cx="62" cy="130" r="9" fill="#F0E7E2" />
                <path d="M62 112 L62 148 M44 130 L80 130" stroke="#1f2937" stroke-width="3" />
            </g>
            <g class="splash-rueda">
                <circle cx="182" cy="130" r="20" fill="#1f2937" />
                <circle cx="182" cy="130" r="9" fill="#F0E7E2" />
                <path d="M182 112 L182 148 M164 130 L200 130" stroke="#1f2937" stroke-width="3" />
            </g>
        </svg>

        {{-- las letras van pegadas en una sola línea para que no queden espacios entre ellas --}}
        <p class="splash-nombre" aria-label="PideYa">@foreach (str_split('PideYa') as $i => $letra)<span style="animation-delay: {{ 1.05 + $i * 0.09 }}s" class="{{ $i >= 4 ? 'splash-ya' : '' }}">{{ $letra }}</span>@endforeach</p>
        <p class="splash-frase">Lo que se te antoja, en minutos.</p>
    </div>
</div>

<style>
    #splash {
        position: fixed; inset: 0; z-index: 99999;
        display: flex; align-items: center; justify-content: center;
        background: #ffffff; overflow: hidden; cursor: pointer;
        animation: splash-desaparecer 0.45s ease 3.1s forwards;
    }
    .splash-escena { display: flex; flex-direction: column; align-items: center; }
    .splash-moto {
        width: min(70vw, 300px);
        animation: splash-entrar 1.1s cubic-bezier(.2, .8, .2, 1) both, splash-salir 0.6s ease-in 2.55s forwards;
    }
    .splash-cuerpo { animation: splash-rebote 0.28s ease-in-out infinite alternate; }
    .splash-rueda { transform-box: fill-box; transform-origin: center; animation: splash-girar 0.35s linear infinite; }
    .splash-velocidad { animation: splash-viento 0.4s linear infinite; }
    .splash-nombre { margin-top: 18px; font-size: clamp(2.5rem, 9vw, 3.5rem); font-weight: 800; letter-spacing: -0.02em; }
    .splash-nombre span { display: inline-block; color: #d1d5db; opacity: 0.4; animation: splash-encender 0.35s ease forwards; }
    .splash-frase { margin-top: 6px; color: #6b7280; font-weight: 500; opacity: 0; animation: splash-aparecer 0.5s ease 1.75s forwards; }

    @keyframes splash-entrar { from { transform: translateX(-110vw); } to { transform: translateX(0); } }
    @keyframes splash-salir { to { transform: translateX(110vw); } }
    @keyframes splash-rebote { to { transform: translateY(-2px); } }
    @keyframes splash-girar { to { transform: rotate(360deg); } }
    @keyframes splash-viento { 0% { opacity: 1; transform: translateX(0); } 100% { opacity: 0.2; transform: translateX(-12px); } }
    @keyframes splash-encender { from { transform: translateY(8px); } to { color: #022c22; opacity: 1; transform: translateY(0); } }
    @keyframes splash-aparecer { to { opacity: 1; } }
    @keyframes splash-desaparecer { to { opacity: 0; visibility: hidden; } }
    #splash .splash-ya { animation-name: splash-encender-ya; }
    @keyframes splash-encender-ya { from { transform: translateY(8px); } to { color: #76BB20; opacity: 1; transform: translateY(0); } }

    .dark #splash { background: #111827; }
    .dark .splash-nombre span { color: #374151; }
</style>

<script>
(() => {
    const splash = document.getElementById('splash');
    const yaSeVio = (() => { try { return sessionStorage.getItem('pideya.splash'); } catch { return null; } })();
    const sinMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (yaSeVio || sinMovimiento) {
        splash.remove();
        return;
    }

    try { sessionStorage.setItem('pideya.splash', '1'); } catch {}
    document.documentElement.style.overflow = 'hidden';

    const cerrar = () => {
        if (!splash.isConnected) return;
        splash.remove();
        document.documentElement.style.overflow = '';
    };

    splash.addEventListener('click', cerrar);
    document.addEventListener('keydown', cerrar, { once: true });
    setTimeout(cerrar, 3600);
})();
</script>
