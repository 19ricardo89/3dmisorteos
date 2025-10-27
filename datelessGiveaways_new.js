const DatelessGiveaways = {
    // Dejamos las propiedades aquí, pero las inicializaremos en init()
    modal: null,
    giveawayList: null,
    closeButton: null,
    openLimboButton: null,
    giveaways: [],

    init: function() {
        // CORRECCIÓN: Movemos la búsqueda de elementos aquí dentro.
        // Esto asegura que el HTML exista antes de que JavaScript intente usarlo.
        this.modal = document.getElementById('dateless-modal-v4');
        this.giveawayList = document.getElementById('dateless-giveaway-list-v4');
        this.closeButton = document.getElementById('dateless-close-btn-v4');
        this.openLimboButton = document.getElementById('open-limbo-v4-btn');
        
        // Si alguno de los elementos cruciales no existe, detenemos la inicialización.
        if (!this.modal || !this.openLimboButton || !this.closeButton) {
            console.warn('No se encontraron los elementos necesarios para el módulo de sorteos sin fecha (Limbo).');
            return;
        }

        this.openLimboButton.addEventListener('click', this.open.bind(this));
        this.closeButton.addEventListener('click', this.close.bind(this));
    },

    fetchGiveaways: async function() {
        try {
            const response = await fetch('api/obtener_sorteos_limbo.php');
            if (!response.ok) {
                throw new Error('La respuesta del servidor no fue OK');
            }
            this.giveaways = await response.json();
            this.render();
        } catch (error) {
            console.error('Error al obtener los sorteos del limbo:', error);
            this.giveawayList.innerHTML = '<p class="text-red-400">No se pudieron cargar los sorteos.</p>';
        }
    },

    render: function() {
        if (!this.giveawayList) return;
        
        this.giveawayList.innerHTML = '';
        if (this.giveaways.length === 0) {
            this.giveawayList.innerHTML = '<p class="text-gray-400">No hay sorteos en el limbo.</p>';
            return;
        }

        this.giveaways.forEach(giveaway => {
            const giveawayEl = document.createElement('div');
            giveawayEl.className = 'flex items-center justify-between p-2 bg-gray-700 rounded mb-2';
            giveawayEl.innerHTML = `
                <div class="flex items-center">
                    <img src="api/obtener_imagen.php?id=${giveaway.id}" class="w-10 h-10 rounded object-cover mr-3">
                    <span class="text-white">${giveaway.titulo}</span>
                </div>
                <div>
                    <button data-id="${giveaway.id}" class="edit-limbo-btn bg-blue-500 hover:bg-blue-600 text-white font-bold py-1 px-2 rounded text-xs mr-2">Revisar</button>
                    <button data-id="${giveaway.id}" class="delete-limbo-btn bg-red-600 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-xs">Descartar</button>
                </div>
            `;
            this.giveawayList.appendChild(giveawayEl);
        });
        
        this.addEventListenersToButtons();
    },

    addEventListenersToButtons: function() {
        this.giveawayList.querySelectorAll('.edit-limbo-btn').forEach(button => {
            button.addEventListener('click', (e) => {
                const id = e.target.dataset.id;
                this.close(); // Cierra el limbo
                if (window.VistaPrevia_v3) {
                    window.VistaPrevia_v3.open(id); // Abre el editor
                }
            });
        });

        this.giveawayList.querySelectorAll('.delete-limbo-btn').forEach(button => {
            button.addEventListener('click', async (e) => {
                const id = e.target.dataset.id;
                if (confirm('¿Estás seguro de que quieres descartar este sorteo?')) {
                     if (window.VistaPrevia_v3) {
                        await window.VistaPrevia_v3.delete(id, true); // Llama a la función de borrado
                        this.fetchGiveaways(); // Refresca la lista del limbo
                    }
                }
            });
        });
    },

    open: function() {
        this.fetchGiveaways();
        this.modal.classList.remove('hidden');
    },

    close: function() {
        this.modal.classList.add('hidden');
    }
};

// Asegura que el DOM esté completamente cargado antes de inicializar el módulo.
document.addEventListener('DOMContentLoaded', () => {
    DatelessGiveaways.init();
});