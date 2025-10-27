// misorteos-main/giveaways_new.js

document.addEventListener('DOMContentLoaded', function() {
    const calendarBody = document.getElementById('calendar-body');
    const monthYearDisplay = document.getElementById('month-year');
    const prevMonthButton = document.getElementById('prev-month');
    const nextMonthButton = document.getElementById('next-month');
    let currentMonth = new Date().getMonth();
    let currentYear = new Date().getFullYear();
    let allGiveaways = {};

    function fetchGiveaways() {
        fetch('api/obtener_sorteos_publicados.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                allGiveaways = data;
                // CORRECCIÓN APLICADA AQUÍ:
                // Esta línea, que redibuja el calendario, se había perdido. La hemos restaurado.
                renderCalendar(currentMonth, currentYear);
            })
            .catch(error => {
                console.error('Error fetching giveaways:', error);
                calendarBody.innerHTML = '<tr><td colspan="7" class="text-center text-red-500">Error al cargar los sorteos. Inténtalo de nuevo más tarde.</td></tr>';
            });
    }

    function renderCalendar(month, year) {
        calendarBody.innerHTML = '';
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        const daysInMonth = lastDay.getDate();
        const startDay = firstDay.getDay() === 0 ? 6 : firstDay.getDay() - 1;

        monthYearDisplay.textContent = `${firstDay.toLocaleString('es-ES', { month: 'long' })} ${year}`;

        let date = 1;
        for (let i = 0; i < 6; i++) {
            let row = document.createElement('tr');
            for (let j = 0; j < 7; j++) {
                if (i === 0 && j < startDay) {
                    let cell = document.createElement('td');
                    cell.classList.add('p-2', 'border', 'border-gray-700', 'h-32', 'bg-gray-800');
                    row.appendChild(cell);
                } else if (date > daysInMonth) {
                    let cell = document.createElement('td');
                    cell.classList.add('p-2', 'border', 'border-gray-700', 'h-32', 'bg-gray-800');
                    row.appendChild(cell);
                } else {
                    let cell = document.createElement('td');
                    cell.classList.add('p-2', 'border', 'border-gray-700', 'h-32', 'align-top', 'relative');
                    let cellDate = new Date(year, month, date);
                    let dateString = cellDate.toISOString().split('T')[0];

                    let dateDiv = document.createElement('div');
                    dateDiv.classList.add('font-bold', 'text-lg', 'mb-1');
                    dateDiv.textContent = date;
                    
                    if (isToday(cellDate)) {
                        dateDiv.classList.add('bg-blue-500', 'text-white', 'rounded-full', 'w-8', 'h-8', 'flex', 'items-center', 'justify-center');
                    }
                    
                    cell.appendChild(dateDiv);
                    
                    if (allGiveaways[dateString]) {
                        let giveawaysContainer = document.createElement('div');
                        giveawaysContainer.classList.add('giveaways-container', 'space-y-1', 'overflow-y-auto', 'max-h-24');
                        
                        allGiveaways[dateString].forEach(giveaway => {
                            let giveawayDiv = document.createElement('div');
                            giveawayDiv.classList.add('giveaway-entry', 'p-1', 'rounded', 'text-xs', 'cursor-pointer', 'flex', 'items-center');
                            giveawayDiv.dataset.giveawayId = giveaway.id;
                            
                            let imageUrl = `api/obtener_imagen.php?id=${giveaway.id}`;

                            giveawayDiv.innerHTML = `
                                <img src="${imageUrl}" alt="${giveaway.prize}" class="w-6 h-6 mr-1 rounded-sm object-cover">
                                <span class="truncate">${giveaway.prize}</span>
                            `;

                            giveawayDiv.style.backgroundColor = giveaway.is_priority_time ? '#4a1d32' : '#1f2937';
                            giveawayDiv.addEventListener('click', () => showGiveawayDetails(giveaway.id));
                            giveawaysContainer.appendChild(giveawayDiv);
                        });
                        cell.appendChild(giveawaysContainer);
                    }
                    row.appendChild(cell);
                    date++;
                }
            }
            calendarBody.appendChild(row);
        }
    }
    
    function isToday(date) {
        const today = new Date();
        return date.getDate() === today.getDate() &&
               date.getMonth() === today.getMonth() &&
               date.getFullYear() === today.getFullYear();
    }

    prevMonthButton.addEventListener('click', () => {
        currentMonth--;
        if (currentMonth < 0) {
            currentMonth = 11;
            currentYear--;
        }
        renderCalendar(currentMonth, currentYear);
    });

    nextMonthButton.addEventListener('click', () => {
        currentMonth++;
        if (currentMonth > 11) {
            currentMonth = 0;
            currentYear++;
        }
        renderCalendar(currentMonth, currentYear);
    });

    function showGiveawayDetails(giveawayId) {
        window.VistaPrevia_v3.open(giveawayId);
    }

    // Exponemos la función de refresco para que pueda ser llamada globalmente.
    window.refrescarCalendario = fetchGiveaways;
    
    // Llamada inicial para cargar los sorteos al entrar en la página.
    fetchGiveaways();
});