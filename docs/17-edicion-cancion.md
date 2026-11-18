# Bloque 17 · Editar la canción elegida

## 1. Qué cambia y por qué
Se añade la operación Update (`POST api/catalogo.php?action=update`) reutilizando el formulario de la interfaz para modificar una pista existente sin crear duplicados ni alterar otras filas.

## 2. Diferenciación de modos en el frontend
- **Modo Alta**:
  - Campo oculto `#song-id` vacío.
  - Título del formulario: «Añadir nueva canción».
  - Botón principal: «Añadir canción» (ejecuta `action=create`).
  - Botón Cancelar oculto.
- **Modo Edición**:
  - Se activa al pulsar el botón «Editar» de cualquier fila.
  - Se extrae `const id = Number(boton.dataset.id)` y se localiza la canción con `catalogoActual.find(c => c.id === id)`.
  - Se rellenan los campos del formulario y el campo oculto `#song-id` con el valor del `id`.
  - Título del formulario: «Editando: "[Título]" (ID: X)».
  - Botón principal: «Guardar cambios» (ejecuta `action=update`).
  - Se muestra el botón «Cancelar edición» (`type="button"`).
  - Se traslada el foco del teclado al campo de título (`inputTitle.focus()`).
- **Acción Cancelar**:
  - Resetea el formulario, limpia `#song-id` y oculta el botón Cancelar.
  - **No realiza ninguna petición de red ni modifica archivos en el servidor**.

## 3. Seguridad y consistencia en el servidor
- El servidor recibe el `id` en el cuerpo JSON junto con los datos actualizados.
- Bajo el bloqueo exclusivo `flock(LOCK_EX)`, PHP busca la ficha cuyo `id` coincida exactamente.
- Si otra sesión o pestaña eliminó la canción entretanto, el servidor responde con `HTTP 404 Not Found` («La canción solicitada no existe en el catálogo») y aborta sin crear una nueva pista.
- Tras la actualización exitosa, el servidor devuelve `HTTP 200 OK` con la lista completa reindexada en `data`.
