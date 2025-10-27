window.VistaPrevia_v3 = {
    // Propiedades del DOM, se inicializarán en init()
    modal: null,
    closeButton: null,
    saveButton: null,
    deleteButton: null,
    imageElement: null,
    form: null,
    countdownBar: null,
    countdownLabel: null,
    playPauseButton: null,

    // Estado interno
    currentSorteoId: null,
    countdownTimer: null,
    isPaused: false,
    
    // Evento personalizado para notificar cuando se cierra el editor
    vistaPreviaCerradaEvent: new CustomEvent('vistaPreviaCerrada'),

    init: function() {
        // CORRECCIÓN: Movemos la búsqueda de elementos aquí dentro.
        this.modal = document.getElementById('vista-previa-v3');
        this.closeButton = document.getElementById('vp3-close-btn');
        this.saveButton = document.getElementById('vp3-save-btn');
        this.deleteButton = document.getElementById('vp3-delete-btn');
        this.imageElement = document.getElementById('vp3-imagen-sorteo');
        this.form = document.getElementById('vp3-form');
        this.countdownBar = document.getElementById('vp3-countdown-bar');
        this.countdownLabel = document.getElementById('vp3-countdown-label');
        this.playPauseButton = document.getElementById('vp3-play-pause-btn');

        if (!this.modal || !this.form) {
            console.warn("No se encontraron los elementos necesarios para el editor VistaPrevia_v3.");
            return;
        }
        
        this.closeButton.addEventListener('click', this.close.bind(this));
        this.saveButton.addEventListener('click', this.save.bind(this));
        this.deleteButton.addEventListener('click', () => this.delete(this.currentSorteoId));
        this.playPauseButton.addEventListener('click', this.togglePause.bind(this));
        
        // Pausar la cuenta atrás si el usuario interactúa con el formulario
        this.form.addEventListener('input', this.pause.bind(this));
    },

    open: async function(id) {
        this.currentSorteoId = id;
        this.isPaused = false; // Reiniciar estado de pausa
        this.updatePlayPauseIcon();
        
        try {
            const response = await fetch(`api/obtener_sorteo.php?id=${id}`);
            if (!response.ok) {
                throw new Error('No se pudo obtener la información del sorteo.');
            }
            const sorteo = await response.json();
            this.populateForm(sorteo);
            this.imageElement.src = `api/obtener_imagen.php?id=${id}`;
            this.modal.classList.remove('hidden');
            this.saveButton.disabled = false;
        } catch (error) {
            console.error("Error al abrir la vista previa:", error);
            alert("No se pudo cargar el sorteo. Inténtalo de nuevo.");
        }
    },

    close: function() {
        this.modal.classList.add('hidden');
        this.stopCountdown();
        document.dispatchEvent(this.vistaPreviaCerradaEvent);
    },

    populateForm: function(sorteo) {
        this.form.elements['vp3-id'].value = sorteo.id || '';
        this.form.elements['vp3-titulo'].value = sorteo.titulo || '';
        this.form.elements['vp3-cuentas'].value = sorteo.cuentas || '';
        this.form.elements['vp3-plataforma'].value = sorteo.plataforma || 'instagram';
        
        let fechaFin = '';
        if (sorteo.end_at_utc) {
            // La fecha viene en formato 'YYYY-MM-DD HH:MM:SS' de la BD
            // El input type="datetime-local" necesita 'YYYY-MM-DDTHH:MM'
            fechaFin = sorteo.end_at_utc.substring(0, 16).replace(' ', 'T');
        }
        this.form.elements['vp3-fecha-fin'].value = fechaFin;

        this.form.elements['vp3-link'].value = sorteo.link_publicacion || '';
        this.form.elements['vp3-valor'].value = sorteo.valor_premio || '0';
        this.form.elements['vp3-categoria'].value = sorteo.categoria || 'Otros';
        this.form.elements['vp3-estado'].value = sorteo.estado || 'borrador';
    },

    save: async function() {
        this.saveButton.disabled = true;
        this.saveButton.textContent = 'Guardando...';

        const formData = new FormData(this.form);
        const data = Object.fromEntries(formData.entries());

        try {
            const response = await fetch('api/actualizar_sorteo.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.status === 'OK') {
                // Si existe la función para refrescar el calendario, la llamamos
                if (window.refrescarCalendario) {
                    window.refrescarCalendario();
                }
                this.close();
            } else {
                throw new Error(result.message || 'Error desconocido al guardar.');
            }
        } catch (error) {
            console.error('Error al guardar el sorteo:', error);
            alert(`Error al guardar: ${error.message}`);
        } finally {
            this.saveButton.disabled = false;
            this.saveButton.textContent = 'Guardar Cambios';
        }
    },

    delete: async function(id, silent = false) {
        if (!id) {
            alert('No hay un sorteo seleccionado para eliminar.');
            return;
        }

        const confirmed = silent ? true : confirm('¿Estás seguro de que quieres descartar este sorteo?');

        if (confirmed) {
            try {
                const response = await fetch('api/eliminar_sorteo.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });

                const result = await response.json();

                if (result.status === 'OK') {
                    if (window.refrescarCalendario) {
                        window.refrescarCalendario();
                    }
                    if (!silent) {
                        this.close();
                    }
                } else {
                    throw new Error(result.message || 'Error desconocido al eliminar.');
                }
            } catch (error) {
                console.error('Error al eliminar el sorteo:', error);
                if (!silent) {
                    alert(`Error al eliminar: ${error.message}`);
                }
            }
        }
    },

    startCountdown: function(duration = 5) {
        this.stopCountdown();
        let remainingTime = duration;
        
        const updateCountdown = () => {
            if (this.isPaused) return;

            remainingTime -= 0.05; // Actualizar cada 50ms para una barra más fluida
            const percentage = (remainingTime / duration) * 100;
            this.countdownBar.style.width = `${percentage}%`;
            this.countdownLabel.textContent = `Cerrando en ${Math.ceil(remainingTime)}s...`;

            if (remainingTime <= 0) {
                this.stopCountdown();
                this.save();
            }
        };

        this.countdownTimer = setInterval(updateCountdown, 50);
    },

    stopCountdown: function() {
        clearInterval(this.countdownTimer);
        this.countdownTimer = null;
        this.countdownBar.style.width = '100%';
        this.countdownLabel.textContent = '';
    },

    pause: function() {
        if (!this.isPaused) {
            this.isPaused = true;
            this.updatePlayPauseIcon();
        }
    },
    
    togglePause: function() {
        this.isPaused = !this.isPaused;
        this.updatePlayPauseIcon();
    },

    updatePlayPauseIcon: function() {
        // Asumiendo que usas FontAwesome o similar en tu HTML
        const icon = this.playPauseButton.querySelector('i');
        if (icon) {
            icon.classList.toggle('fa-pause', !this.isPaused);
            icon.classList.toggle('fa-play', this.isPaused);
        }
    }
};

// Inicializar el módulo cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    window.VistaPrevia_v3.init();
});