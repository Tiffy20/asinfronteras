let allTours = [];
let currentContinent = 'Todos';
let currentMonth = 'Todos';

window.addEventListener('load', () => {
    fetchAllTours();
});

async function fetchAllTours() {
    try {
        const response = await fetch("https://nefertaritravel.com.mx/wp-json/custom/v1/get-all-tours/");
        const data = await response.json();
        allTours = data;
        
        let continentes = new Set();
        let meses = new Set();
        
        renderContinentsFilter();
        renderMonthFilter();
        
        // Check URL parameter for initial filter
        const urlParams = new URLSearchParams(window.location.search);
        let destino = urlParams.get('destino');
        if (destino && destino !== 'Todos') {
            currentContinent = destino;
            
            setTimeout(() => {
                let safeDestino = currentContinent.replace(/\s+/g, '-');
                document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
                let targetBtn = document.getElementById('btn-' + safeDestino);
                if (targetBtn) targetBtn.classList.add('active');
            }, 100);
        }
        
        renderGrid();
    } catch (error) {
        console.error("Error fetching tours:", error);
        document.getElementById('grid-destinos').innerHTML = '<p class="text-center w-100 py-5">Error al cargar los viajes. Por favor, verifica tu conexión a internet.</p>';
    }
}

function renderContinentsFilter() {
    let container = document.getElementById('filtros-continentes');
    if (!container) return;
    
    let dataS = localStorage.getItem('data');
    let data = dataS ? JSON.parse(dataS) : null;
    let internacionalesList = data ? data.internacionales : [];
    
    let act = currentContinent === 'Todos' ? 'active' : '';
    let html = '';
    
    html += `<a href="#" onclick="filterBy('Todos', event)" class="filter-btn ${act}" id="btn-Todos" title="Todos">
                <i class="fa fa-map-marker-alt"></i>
                <span>Todos</span>
             </a>`;
             
    const icons = {
        'america': 'fa fa-sun',
        'asia': 'fa fa-vihara',
        'europa': 'fa fa-city',
        'medio-oriente': 'fa fa-mosque',
        'cruceros-en-grecia': 'fa fa-ship',
        'africa': 'fa fa-paw'
    };

    internacionalesList.forEach(item => {
        let slug = item.ruta.toLowerCase();
        let iconClass = icons[slug] || 'fa fa-map';
        let isAct = currentContinent === item.titulo ? 'active' : '';
        let btnId = 'btn-' + item.titulo.replace(/\s+/g, '-');
        
        html += `<a href="#" onclick="filterBy('${item.titulo}', event)" class="filter-btn ${isAct}" id="${btnId}" title="${item.titulo}">
                    <i class="${iconClass}"></i>
                    <span>${item.titulo}</span>
                 </a>`;
    });
    
    container.innerHTML = html;
}

function renderMonthFilter() {
    let container = document.getElementById('month-filter-container');
    if (!container) return;
    
    // Extract unique months from allTours
    let monthsSet = new Set();
    allTours.forEach(tour => {
        if (tour.mes_de_salidas && Array.isArray(tour.mes_de_salidas)) {
            tour.mes_de_salidas.forEach(m => monthsSet.add(m));
        }
    });
    
    const monthOrder = {
        "Enero": 1, "Febrero": 2, "Marzo": 3, "Abril": 4, "Mayo": 5, "Junio": 6,
        "Julio": 7, "Agosto": 8, "Septiembre": 9, "Octubre": 10, "Noviembre": 11, "Diciembre": 12
    };
    let months = Array.from(monthsSet).sort((a, b) => (monthOrder[a] || 99) - (monthOrder[b] || 99));
    
    let html = `
        <div class="dropdown d-inline-block">
            <button class="month-filter-wrapper btn dropdown-toggle shadow-sm" type="button" id="monthDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-display="static" style="padding-right: 35px;">
                <i class="far fa-calendar-alt"></i> <span id="month-btn-text">Cualquier Mes</span>
            </button>
            <div class="dropdown-menu dropdown-menu-right glass-dropdown" aria-labelledby="monthDropdown" style="margin-top: 5px;">
                <a class="dropdown-item custom-month-item" href="#" onclick="filterByMonth('Todos', 'Cualquier Mes', event)">Cualquier Mes</a>
    `;
    
    months.forEach(m => {
        html += `<a class="dropdown-item custom-month-item" href="#" onclick="filterByMonth('${m}', '${m}', event)">${m}</a>`;
    });
    html += `
            </div>
            <i class="fas fa-chevron-down arrow-icon" style="position: absolute; right: 15px; top: 50%; transform: translateY(-50%); font-size: 0.8rem; color: #2A585E !important; pointer-events: none;"></i>
        </div>
    `;
    
    container.innerHTML = html;
}

function filterBy(continent, event) {
    if (event) event.preventDefault();
    currentContinent = continent;
    
    document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
    if (event) {
        event.currentTarget.classList.add('active');
    }
    
    renderGrid();
}

function filterByMonth(month, label, event) {
    if (event) event.preventDefault();
    currentMonth = month;
    let btnText = document.getElementById('month-btn-text');
    if (btnText) btnText.innerText = label;
    renderGrid();
}

function renderGrid() {
    let container = document.getElementById('grid-destinos');
    if (!container) return;

    let filteredTours = [];
    
    let dataS = localStorage.getItem('data');
    let data = dataS ? JSON.parse(dataS) : null;
    let internacionalesList = data ? data.internacionales : [];
    
    // 1. Filter by Continent
    if (currentContinent === 'Todos') {
        let validSlugs = internacionalesList.map(i => i.ruta.toLowerCase());
        filteredTours = allTours.filter(tour => {
            return tour.destinos_detalles.some(d => validSlugs.includes(d.slug.toLowerCase()));
        });
    } else {
        filteredTours = allTours.filter(tour => {
            return tour.destinos_detalles.some(d => d.name.toLowerCase() === currentContinent.toLowerCase());
        });
    }
    
    // 2. Filter by Month
    if (currentMonth !== 'Todos') {
        filteredTours = filteredTours.filter(tour => {
            return tour.mes_de_salidas && Array.isArray(tour.mes_de_salidas) && tour.mes_de_salidas.includes(currentMonth);
        });
    }
    
    let html = '';
    if (filteredTours.length === 0) {
        html = '<div class="text-center w-100 py-5" style="grid-column: 1 / -1;"><h5 class="text-muted">No se encontraron viajes para este destino.</h5></div>';
    } else {
        filteredTours.forEach(tour => {
            let img = '';
            if (tour.imagen_destacada && tour.imagen_destacada.url) {
                img = tour.imagen_destacada.url;
            } else if (tour.flyer) {
                img = tour.flyer;
            } else {
                img = 'images/aboutus.webp';
            }

            let dias = tour.dias || 0;
            let noches = tour.noches || 0;
            let precio = tour.desde ? parseInt(tour.desde).toLocaleString('en-US') : '0';
            let moneda = tour.moneda || 'USD';
            let impuestos = tour.impuestos_no_incluidos ? parseInt(tour.impuestos_no_incluidos).toLocaleString('en-US') : null;
            
            let primerPais = 'Internacional';
            if (tour.paises && tour.paises.length > 0 && tour.paises[0].pais) {
                primerPais = tour.paises[0].pais;
            } else if (tour.destinos_detalles && tour.destinos_detalles.length > 0) {
                primerPais = tour.destinos_detalles[0].name;
            }
            
            let taxesHtml = impuestos ? `<span style="font-size: 0.75rem; color: #ccc; margin-left: 5px;">+ $${impuestos} ${moneda} Imp.</span>` : '';
            
            html += `
            <a href="tour.html?tour=${tour.slug}" class="destino-card" style="background-image: url('${img}');">
                <div class="badge-top">
                    <i class="fas fa-sun" style="color: #F4BC33;"></i> ${dias} | <i class="fas fa-moon" style="color: #F4BC33;"></i> ${noches}
                </div>
                <div class="overlay"></div>
                <div class="content">
                    <div class="location"><i class="fa fa-map-marker-alt" style="color: #F4BC33;"></i> ${primerPais}</div>
                    <div class="title">${tour.name}</div>
                    <div class="price-row" style="display: flex; align-items: baseline; font-size: 0.85rem; color: #e0e0e0;">
                        Desde&nbsp;<span class="price" style="color: #F4BC33; font-size: 1.3rem; font-weight: 700; margin-left: 5px;">$${precio} ${moneda}</span>
                        ${taxesHtml}
                    </div>
                </div>
            </a>`;
        });
    }
    
    container.innerHTML = html;
}
