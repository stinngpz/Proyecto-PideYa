{{-- Envía con Fetch cualquier formulario con data-fetch de la página.
     data-metodo: POST, PUT, PATCH o DELETE (por defecto POST)
     data-confirmar: texto de confirmación antes de enviar (opcional)
     Los errores salen en #errores y el mensaje de éxito en #aviso.
     Al terminar se vuelve a pedir la página por Fetch y solo se cambia el contenido, sin recargar. --}}
<script>
const tokenCsrf = document.querySelector('meta[name="csrf-token"]').content;
let ocultarAviso = null;

function mostrarErrores(lista) {
    const cajaErrores = document.getElementById('errores');
    document.getElementById('aviso')?.classList.add('hidden');
    cajaErrores.replaceChildren();
    lista.forEach(function (texto) {
        const linea = document.createElement('p');
        linea.textContent = texto;
        cajaErrores.appendChild(linea);
    });
    cajaErrores.classList.remove('hidden');
    cajaErrores.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

// El aviso flota abajo a la derecha para verlo desde cualquier parte de la página
function mostrarAviso(texto) {
    const cajaAviso = document.getElementById('aviso');
    if (!cajaAviso) {
        return;
    }
    cajaAviso.textContent = texto;
    cajaAviso.classList.add('fixed', 'bottom-6', 'right-6', 'z-50', 'shadow-lg');
    cajaAviso.classList.remove('hidden');
    clearTimeout(ocultarAviso);
    ocultarAviso = setTimeout(function () { cajaAviso.classList.add('hidden'); }, 3500);
}

// Trae la página otra vez y cambia solo el contenido. Si hay un mapa o un gráfico, recarga completa.
async function refrescarContenido(texto) {
    const contenedor = document.getElementById('contenido-panel');
    if (!contenedor || contenedor.querySelector('.leaflet-container, canvas')) {
        mostrarAviso(texto);
        setTimeout(function () { location.reload(); }, 1200);
        return;
    }

    try {
        const respuesta = await fetch(location.href, { headers: { 'Accept': 'text/html' } });
        const pagina = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
        const nuevo = pagina.getElementById('contenido-panel');
        if (!respuesta.ok || !nuevo) {
            throw new Error('sin contenido');
        }
        contenedor.innerHTML = nuevo.innerHTML;
        enlazarFormularios(contenedor);
        mostrarAviso(texto);
    } catch (e) {
        location.reload();
    }
}

async function enviarFormulario(evento) {
    evento.preventDefault();
    const formulario = evento.currentTarget;

    if (formulario.dataset.confirmar && !confirm(formulario.dataset.confirmar)) {
        return;
    }

    // FormData también toma los campos de la fila que usan form="id-del-formulario"
    const datos = new FormData(formulario);
    const metodo = (formulario.dataset.metodo || 'POST').toUpperCase();
    // Laravel recibe PUT, PATCH y DELETE como POST con el campo _method
    if (metodo !== 'POST') {
        datos.append('_method', metodo);
    }

    // Mientras se envía, el botón avisa y no se puede volver a presionar
    const boton = formulario.querySelector('button:not([type="button"])');
    const textoOriginal = boton ? boton.textContent : '';
    if (boton) {
        boton.disabled = true;
        boton.textContent = 'Procesando...';
    }

    const respuesta = await fetch(formulario.action, {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': tokenCsrf },
        body: datos,
    });
    const resultado = await respuesta.json().catch(function () { return {}; });

    if (!respuesta.ok) {
        if (boton) {
            boton.disabled = false;
            boton.textContent = textoOriginal;
        }
        const errores = resultado.errors ? Object.values(resultado.errors).flat() : [];
        mostrarErrores(errores.length ? errores : [resultado.message || 'No se pudo completar la acción.']);
        return;
    }

    document.getElementById('errores')?.classList.add('hidden');

    // Si el servidor indica a dónde seguir (siguiente paso), va allá
    if (resultado.redirigir) {
        mostrarAviso(resultado.mensaje || 'Listo.');
        setTimeout(function () { location.href = resultado.redirigir; }, 1200);
        return;
    }

    refrescarContenido(resultado.mensaje || 'Listo.');
}

// En los formularios de edición el botón dice "Guardado" y queda apagado hasta que se cambie algún campo
function vigilarCambios(formulario) {
    const boton = formulario.querySelector('button:not([type="button"])');
    // elements también incluye los campos de la fila que usan form="id-del-formulario"
    const campos = Array.from(formulario.elements).filter(function (campo) {
        return campo.name && campo.type !== 'hidden' && campo !== boton;
    });
    if (!boton || campos.length === 0) {
        return;
    }

    const valor = function (campo) {
        return campo.type === 'checkbox' || campo.type === 'radio' ? String(campo.checked) : campo.value;
    };
    const iniciales = campos.map(valor);
    const texto = boton.textContent.trim();

    function revisar() {
        const cambio = campos.some(function (campo, i) { return valor(campo) !== iniciales[i]; });
        boton.disabled = !cambio;
        boton.textContent = cambio ? texto : 'Guardado';
        boton.classList.toggle('opacity-40', !cambio);
        boton.classList.toggle('cursor-default', !cambio);
    }

    campos.forEach(function (campo) {
        campo.addEventListener('input', revisar);
        campo.addEventListener('change', revisar);
    });
    revisar();
}

function enlazarFormularios(raiz) {
    raiz.querySelectorAll('form[data-fetch]').forEach(function (formulario) {
        formulario.addEventListener('submit', enviarFormulario);
        if (formulario.dataset.metodo === 'PUT') {
            vigilarCambios(formulario);
        }
    });
}

enlazarFormularios(document);
</script>
