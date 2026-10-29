// Integración del Jukebox con la API de PHP

document.addEventListener('DOMContentLoaded', async () => {
    const titleEl = document.getElementById('current-title');
    const artistEl = document.getElementById('current-artist');
    const playBtn = document.getElementById('play-btn');
    const pauseBtn = document.getElementById('pause-btn');
    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    const trackListEl = document.getElementById('track-list');
    const statusMsgEl = document.getElementById('status-msg');

    let songs = [];
    let currentIndex = 0;
    let currentHowl = null;

    try {
        // 1. Petición al endpoint PHP privado
        const response = await fetch('./api/canciones.php');
        if (!response.ok) {
            throw new Error(`Error en la API: HTTP ${response.status}`);
        }

        songs = await response.json();

        // 2. Control de catálogo vacío
        if (!Array.isArray(songs) || songs.length === 0) {
            statusMsgEl.textContent = 'El catálogo está vacío. Añade canciones desde la administración.';
            playBtn.disabled = true;
            pauseBtn.disabled = true;
            prevBtn.disabled = true;
            nextBtn.disabled = true;
            return;
        }

        // 3. Renderizar la lista de reproducción
        trackListEl.innerHTML = '';
        songs.forEach((song, idx) => {
            const li = document.createElement('li');
            li.style.cursor = 'pointer';
            li.style.padding = '8px';
            li.style.marginBottom = '5px';
            li.style.border = '1px solid #ddd';
            li.style.borderRadius = '4px';

            // Usamos textContent por seguridad (evitar inyecciones XSS)
            li.textContent = `${song.title} - ${song.artist}`;
            li.addEventListener('click', () => {
                loadTrack(idx, true);
            });
            trackListEl.appendChild(li);
        });

        // 4. Cargar la primera pista
        loadTrack(0, false);

    } catch (err) {
        statusMsgEl.textContent = `No se pudo conectar con el catálogo: ${err.message}`;
        statusMsgEl.style.color = '#d9534f';
    }

    function loadTrack(index, autoPlay = false) {
        if (index < 0 || index >= songs.length) return;
        currentIndex = index;
        const song = songs[currentIndex];

        if (currentHowl) {
            currentHowl.stop();
            currentHowl.unload();
        }

        titleEl.textContent = song.title;
        artistEl.textContent = song.artist;
        statusMsgEl.textContent = `Pista ${currentIndex + 1} de ${songs.length} (${song.category})`;

        // Resaltar elemento activo en la lista
        const items = trackListEl.querySelectorAll('li');
        items.forEach((item, idx) => {
            if (idx === currentIndex) {
                item.style.backgroundColor = '#e7f3fe';
                item.style.borderColor = '#0275d8';
            } else {
                item.style.backgroundColor = '';
                item.style.borderColor = '#ddd';
            }
        });

        // Instancia de Howler
        currentHowl = new Howl({
            src: [song.src],
            html5: true,
            onplay: () => {
                playBtn.disabled = true;
                pauseBtn.disabled = false;
            },
            onpause: () => {
                playBtn.disabled = false;
                pauseBtn.disabled = true;
            },
            onstop: () => {
                playBtn.disabled = false;
                pauseBtn.disabled = true;
            },
            onend: () => {
                // Pasar automáticamente a la siguiente pista
                if (currentIndex + 1 < songs.length) {
                    loadTrack(currentIndex + 1, true);
                } else {
                    loadTrack(0, false);
                }
            },
            onloaderror: (id, err) => {
                statusMsgEl.textContent = `Aviso: Archivo de audio no encontrado (${song.src}).`;
            }
        });

        if (autoPlay) {
            currentHowl.play();
        } else {
            playBtn.disabled = false;
            pauseBtn.disabled = true;
        }
    }

    // Controles del reproductor
    playBtn.addEventListener('click', () => {
        if (currentHowl) currentHowl.play();
    });

    pauseBtn.addEventListener('click', () => {
        if (currentHowl) currentHowl.pause();
    });

    prevBtn.addEventListener('click', () => {
        const prevIdx = currentIndex > 0 ? currentIndex - 1 : songs.length - 1;
        loadTrack(prevIdx, true);
    });

    nextBtn.addEventListener('click', () => {
        const nextIdx = (currentIndex + 1) % songs.length;
        loadTrack(nextIdx, true);
    });
});
