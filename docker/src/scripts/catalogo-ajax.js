// Controlador frontend para la gestión dinámica del catálogo con AJAX (fetch)

document.addEventListener('DOMContentLoaded', () => {
    // Referencias a elementos del DOM
    const formulario = document.getElementById('formulario-cancion');
    const inputId = document.getElementById('song-id');
    const inputTitle = document.getElementById('campo-title');
    const inputArtist = document.getElementById('campo-artist');
    const selectCategory = document.getElementById('campo-category');
    const inputDuration = document.getElementById('campo-duration');
    const selectSrc = document.getElementById('campo-src');
    
    const tituloFormulario = document.getElementById('form-modo-titulo');
    const btnGuardar = document.getElementById('btn-guardar');
    const btnCancelar = document.getElementById('btn-cancelar');
    
    const tbody = document.getElementById('tabla-canciones-body');
    const contenedorMensajes = document.getElementById('mensaje-estado');

    // Estado local en memoria
    let catalogoActual = [];
    let operacionEnCurso = false;

    /**
     * Obtiene el token CSRF publicado en la etiqueta meta de la página.
     */
    function obtenerCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    /**
     * Muestra mensajes de estado accesibles en el área designada.
     */
    function mostrarMensaje(texto, tipo = 'info') {
        contenedorMensajes.textContent = texto;
        contenedorMensajes.className = '';
        if (tipo === 'success') {
            contenedorMensajes.classList.add('msg-success');
        } else if (tipo === 'error') {
            contenedorMensajes.classList.add('msg-error');
        } else {
            contenedorMensajes.classList.add('msg-info');
        }
    }

    /**
     * Oculta el área de mensajes.
     */
    function limpiarMensaje() {
        contenedorMensajes.textContent = '';
        contenedorMensajes.className = '';
        contenedorMensajes.style.display = 'none';
    }

    /**
     * Bloquea o desbloquea controles para prevenir dobles envíos concurrentes.
     */
    function setOperacionEnCurso(enCurso) {
        operacionEnCurso = enCurso;
        btnGuardar.disabled = enCurso;
        btnCancelar.disabled = enCurso;
        const botonesTabla = tbody.querySelectorAll('button');
        botonesTabla.forEach(btn => btn.disabled = enCurso);
    }

    /**
     * Formatea segundos a minutos y segundos legibles.
     */
    function formatearDuracion(segundosTotales) {
        const total = Number(segundosTotales) || 0;
        const minutos = Math.floor(total / 60);
        const segundos = total % 60;
        return `${minutos}m ${segundos.toString().padStart(2, '0')}s`;
    }

    /**
     * Renderiza la tabla completa a partir de una lista de canciones usando textContent y DOM seguro.
     */
    function renderizarCanciones(canciones) {
        catalogoActual = Array.isArray(canciones) ? canciones : [];
        tbody.replaceChildren();

        if (catalogoActual.length === 0) {
            const filaVacia = document.createElement('tr');
            filaVacia.className = 'empty-row';
            const celdaVacia = document.createElement('td');
            celdaVacia.colSpan = 7;
            celdaVacia.textContent = 'Todavía no hay canciones registradas en el catálogo.';
            filaVacia.appendChild(celdaVacia);
            tbody.appendChild(filaVacia);
            return;
        }

        catalogoActual.forEach(cancion => {
            const tr = document.createElement('tr');

            // ID
            const tdId = document.createElement('td');
            tdId.textContent = cancion.id;
            tr.appendChild(tdId);

            // Título (texto seguro contra inyección XSS)
            const tdTitle = document.createElement('td');
            tdTitle.textContent = cancion.title;
            tr.appendChild(tdTitle);

            // Artista
            const tdArtist = document.createElement('td');
            tdArtist.textContent = cancion.artist;
            tr.appendChild(tdArtist);

            // Categoría
            const tdCategory = document.createElement('td');
            tdCategory.textContent = cancion.category;
            tr.appendChild(tdCategory);

            // Duración
            const tdDuration = document.createElement('td');
            tdDuration.textContent = `${formatearDuracion(cancion.duration)} (${cancion.duration}s)`;
            tr.appendChild(tdDuration);

            // Archivo de audio
            const tdSrc = document.createElement('td');
            const codeSrc = document.createElement('code');
            codeSrc.textContent = cancion.src;
            tdSrc.appendChild(codeSrc);
            tr.appendChild(tdSrc);

            // Acciones: Editar y Eliminar
            const tdAcciones = document.createElement('td');
            tdAcciones.style.textAlign = 'center';

            const btnEdit = document.createElement('button');
            btnEdit.type = 'button';
            btnEdit.className = 'btn-edit';
            btnEdit.textContent = 'Editar';
            btnEdit.dataset.id = cancion.id;
            btnEdit.addEventListener('click', () => iniciarEdicion(cancion.id));

            const btnDelete = document.createElement('button');
            btnDelete.type = 'button';
            btnDelete.className = 'btn-danger';
            btnDelete.textContent = 'Eliminar';
            btnDelete.dataset.id = cancion.id;
            btnDelete.style.marginLeft = '8px';
            btnDelete.addEventListener('click', () => eliminarCancion(cancion.id));

            tdAcciones.appendChild(btnEdit);
            tdAcciones.appendChild(btnDelete);
            tr.appendChild(tdAcciones);

            tbody.appendChild(tr);
        });
    }

    /**
     * Consulta el catálogo completo al servidor (GET api/catalogo.php?action=list).
     */
    async function cargarCatalogo() {
        mostrarMensaje('Cargando catálogo musical...', 'info');
        setOperacionEnCurso(true);

        try {
            const respuesta = await fetch('api/catalogo.php?action=list', {
                headers: { 'Accept': 'application/json' }
            });
            const contenido = await respuesta.json();

            if (!respuesta.ok || contenido.ok !== true) {
                throw new Error(contenido.error || `Error HTTP ${respuesta.status}`);
            }

            renderizarCanciones(contenido.data);
            limpiarMensaje();
        } catch (error) {
            mostrarMensaje(`Error al cargar el catálogo: ${error.message}`, 'error');
        } finally {
            setOperacionEnCurso(false);
        }
    }

    /**
     * Prepara el formulario para editar una canción existente.
     */
    function iniciarEdicion(id) {
        const cancion = catalogoActual.find(c => Number(c.id) === Number(id));
        if (!cancion) {
            mostrarMensaje('La canción seleccionada no se encuentra en la lista local.', 'error');
            return;
        }

        inputId.value = cancion.id;
        inputTitle.value = cancion.title;
        inputArtist.value = cancion.artist;
        selectCategory.value = cancion.category;
        inputDuration.value = cancion.duration;
        selectSrc.value = cancion.src;

        tituloFormulario.textContent = `Editando: "${cancion.title}" (ID: ${cancion.id})`;
        btnGuardar.textContent = 'Guardar cambios';
        btnCancelar.style.display = 'inline-block';

        // Llevamos el foco al primer campo según requerimiento de accesibilidad
        inputTitle.focus();
        limpiarMensaje();
    }

    /**
     * Cancela la edición y devuelve el formulario al modo de alta.
     */
    function cancelarEdicion() {
        formulario.reset();
        inputId.value = '';
        tituloFormulario.textContent = 'Añadir nueva canción';
        btnGuardar.textContent = 'Añadir canción';
        btnCancelar.style.display = 'none';
        mostrarMensaje('Edición cancelada.', 'info');
        setTimeout(limpiarMensaje, 2500);
    }

    btnCancelar.addEventListener('click', cancelarEdicion);

    /**
     * Escucha el envío del formulario para Crear o Actualizar según el modo activo.
     */
    formulario.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (operacionEnCurso) return;

        // Comprobación de validación nativa de HTML5
        if (!formulario.reportValidity()) return;

        const id = inputId.value ? Number(inputId.value) : null;
        const esModoEdicion = id !== null && id > 0;
        const action = esModoEdicion ? 'update' : 'create';

        const payload = {
            title: inputTitle.value.trim(),
            artist: inputArtist.value.trim(),
            category: selectCategory.value,
            duration: Number(inputDuration.value),
            src: selectSrc.value
        };

        if (esModoEdicion) {
            payload.id = id;
        }

        const token = obtenerCsrfToken();
        if (!token) {
            mostrarMensaje('Error de seguridad: No se pudo obtener el token CSRF.', 'error');
            return;
        }

        mostrarMensaje(esModoEdicion ? 'Guardando cambios...' : 'Añadiendo canción...', 'info');
        setOperacionEnCurso(true);

        try {
            const respuesta = await fetch(`api/catalogo.php?action=${action}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': token
                },
                body: JSON.stringify(payload)
            });

            const contenido = await respuesta.json();

            if (!respuesta.ok || contenido.ok !== true) {
                throw new Error(contenido.error || `Error del servidor (HTTP ${respuesta.status})`);
            }

            // Actualizar vista con la lista devuelta por el servidor
            renderizarCanciones(contenido.data);
            
            // Éxito: limpiamos formulario y salimos del modo edición
            formulario.reset();
            inputId.value = '';
            tituloFormulario.textContent = 'Añadir nueva canción';
            btnGuardar.textContent = 'Añadir canción';
            btnCancelar.style.display = 'none';

            mostrarMensaje(esModoEdicion ? '¡Cambios guardados con éxito!' : '¡Canción añadida con éxito!', 'success');
        } catch (error) {
            // En error: se conservan los datos del formulario para permitir corrección
            mostrarMensaje(`No se pudo guardar: ${error.message}`, 'error');
        } finally {
            setOperacionEnCurso(false);
        }
    });

    /**
     * Elimina una canción tras confirmación explícita del usuario.
     */
    async function eliminarCancion(id) {
        if (operacionEnCurso) return;

        const cancion = catalogoActual.find(c => Number(c.id) === Number(id));
        const nombreCancion = cancion ? cancion.title : `ID ${id}`;

        const confirmado = window.confirm(`¿Estás seguro/a de que deseas eliminar la canción "${nombreCancion}" del catálogo?`);
        if (!confirmado) return;

        const token = obtenerCsrfToken();
        if (!token) {
            mostrarMensaje('Error de seguridad: No se pudo obtener el token CSRF.', 'error');
            return;
        }

        mostrarMensaje(`Eliminando "${nombreCancion}"...`, 'info');
        setOperacionEnCurso(true);

        try {
            const respuesta = await fetch('api/catalogo.php?action=delete', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': token
                },
                body: JSON.stringify({ id: Number(id) })
            });

            const contenido = await respuesta.json();

            if (!respuesta.ok || contenido.ok !== true) {
                throw new Error(contenido.error || `Error del servidor (HTTP ${respuesta.status})`);
            }

            renderizarCanciones(contenido.data);

            // Si se estaba editando la canción que acabamos de borrar, cancelamos la edición
            if (Number(inputId.value) === Number(id)) {
                cancelarEdicion();
            }

            mostrarMensaje(`Canción "${nombreCancion}" eliminada con éxito.`, 'success');
        } catch (error) {
            mostrarMensaje(`Error al eliminar: ${error.message}`, 'error');
        } finally {
            setOperacionEnCurso(false);
        }
    }

    // Carga inicial al arrancar
    cargarCatalogo();
});
