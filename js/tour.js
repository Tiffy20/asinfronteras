let viaje = {};
let currentImageIndex = 0;
let galleryImages = [];

window.addEventListener('load', () => {
    getTrip();
});

function getTrip() {
    const queryString = window.location.search;
    const urlParams = new URLSearchParams(queryString);
    let slug = urlParams.get('tour');
    
    if (!slug) {
        document.getElementById('viaje-body').innerHTML = '<div class="text-center py-5"><h3>Tour no especificado.</h3><a href="/" class="btn btn-primary mt-3">Volver al inicio</a></div>';
        return;
    }

    // Map outdated/inactive slugs to active ones on WordPress
    const slugMap = {
        'imperios-de-asia-2026': 'imperios-de-asia-dubai-tailandia-phuket-y-japon-2027',
        'punta-cana-y-santo-domingo-2026': 'punta-cana-y-santo-domingo-2027',
        'japon-y-china-2026': 'dubai-china-y-japon-2027',
        'los-pasos-en-japon': 'jeques-y-samurais-con-nefertari-2027',
        'euro-express-2026': 'los-pasos-en-europa-magica-2026'
    };

    if (slugMap[slug]) {
        slug = slugMap[slug];
        // Cleanly update browser history URL without reloading
        try {
            const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?tour=' + slug;
            window.history.replaceState({ path: newUrl }, '', newUrl);
        } catch (e) {
            console.error("Failed to update history URL: ", e);
        }
    }

    // Show loading spinner
    document.getElementById('viaje-body').innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"><span class="sr-only">Cargando...</span></div><p class="mt-3">Obteniendo detalles del tour...</p></div>';

    $.ajax({
        type: "GET",
        url: 'https://nefertaritravel.com.mx/wp-json/custom/v1/get-tour-by-slug?slug=' + slug,
        success: function(data) {
            if (!data || typeof data !== 'object' || !data.id) {
                document.getElementById('viaje-body').innerHTML = '<div class="text-center py-5"><h3>Tour no encontrado.</h3><p>El viaje solicitado no está disponible o no existe.</p><a href="/" class="btn btn-primary mt-3">Volver al inicio</a></div>';
                return;
            }
            
            viaje = data;
            
            // Format dates and prepare fields
            document.title = viaje.name + ' - Amigos sin Fronteras';
            
            const metaDesc = document.querySelector('meta[name="description"]');
            if (metaDesc) {
                metaDesc.setAttribute('content', `Conoce nuestro viaje: ${viaje.name}. Duración de ${viaje.dias} días / ${viaje.noches} noches.`);
            }
            
            const ogImageMeta = document.querySelector('meta[property="og:image"]');
            if (ogImageMeta) {
                ogImageMeta.setAttribute('content', viaje.flyer || (viaje.imagen_destacada ? viaje.imagen_destacada.url : ''));
            }
            
            loadViaje();
        },
        error: function(xhr, textStatus, errorThrown) {
            document.getElementById('viaje-body').innerHTML = '<div class="text-center py-5"><h3>Error de conexión.</h3><p>Hubo un problema al obtener los detalles del tour. Por favor, intenta de nuevo.</p><a href="/" class="btn btn-primary mt-3">Reintentar</a></div>';
        }
    });
}

function loadViaje() {
    // 1. Prepare country and city strings
    let paisesStr = 'Internacional';
    let paisesHtml = '';
    if (viaje.paises && viaje.paises.length > 0) {
        paisesStr = viaje.paises.map(p => p.pais).join(', ');
        paisesHtml = viaje.paises.map(p => `
            <div class="passport-stamp">
                <span class="stamp-inner">${p.pais}</span>
            </div>
        `).join('');
    } else if (viaje.destinos_detalles && viaje.destinos_detalles.length > 0) {
        paisesStr = viaje.destinos_detalles.map(d => d.name).join(', ');
        paisesHtml = viaje.destinos_detalles.map(d => `
            <div class="passport-stamp">
                <span class="stamp-inner">${d.name}</span>
            </div>
        `).join('');
    } else {
        paisesHtml = `
            <div class="passport-stamp">
                <span class="stamp-inner">Internacional</span>
            </div>
        `;
    }
    
    let ciudadesStr = 'Consultar itinerario';
    let ciudadesRouteHtml = '';
    if (viaje.ciudades && viaje.ciudades.length > 0) {
        ciudadesStr = viaje.ciudades.map(c => c.ciudad).join(', ');
        viaje.ciudades.forEach((c, idx) => {
            let isLast = idx === viaje.ciudades.length - 1;
            ciudadesRouteHtml += `
                <div class="route-node" data-city="${c.ciudad.toLowerCase()}">
                    <div class="node-marker-wrapper">
                        <div class="node-marker"></div>
                        ${!isLast ? '<div class="node-connector"></div>' : ''}
                    </div>
                    <div class="node-label">${c.ciudad}</div>
                </div>
            `;
        });
    } else {
        ciudadesRouteHtml = `<p class="text-muted pl-3">Consultar itinerario detallado</p>`;
    }

    // 2. Prepare Hero image URL
    let heroImageUrl = '';
    if (viaje.imagen_destacada && viaje.imagen_destacada.url) {
        heroImageUrl = viaje.imagen_destacada.url;
    } else if (viaje.flyer) {
        heroImageUrl = viaje.flyer;
    } else if (viaje.galeria && viaje.galeria.length > 0) {
        heroImageUrl = viaje.galeria[0];
    } else {
        heroImageUrl = 'images/aboutus.webp';
    }

    // 3. Render Hero Header (Fondo del banner visual)
    let headHtml = `
        <div class="tour-bg-banner" style="background-image: url('${heroImageUrl}');">
            <!-- Fade bottom gradient (20% height for a subtle transition) -->
            <div style="position: absolute; bottom: -2px; left: 0; width: 100%; height: 20%; background: linear-gradient(to bottom, rgba(250, 248, 242, 0) 0%, rgba(250, 248, 242, 1) 100%); z-index: 1;"></div>
        </div>
    `;
    document.getElementById('viaje-head').innerHTML = headHtml;

    // 4. Formulate pricing row helper
    const formatPrice = (priceVal) => {
        let num = parseFloat(priceVal);
        return (!isNaN(num) && num > 0) ? `$${num.toLocaleString('en-US')} ${viaje.moneda || 'USD'}` : 'Consultar';
    };

    let priceDoble = formatPrice(viaje.doble);
    let priceTriple = formatPrice(viaje.triple);
    let priceSencilla = formatPrice(viaje.sencilla);
    let priceMenor = formatPrice(viaje.menor_de_12);
    let priceDesde = formatPrice(viaje.desde);
    
    let hasTaxes = parseFloat(viaje.impuestos_no_incluidos) > 0;
    let taxesHtml = hasTaxes ? `<p class="taxes-notice">* + Impuestos: $${parseFloat(viaje.impuestos_no_incluidos).toLocaleString('en-US')} ${viaje.moneda || 'USD'}</p>` : '';

    // 5. Tabs Section Construction
    let tabsHeaderHtml = `
        <div class="tour-tabs-container">
            <div class="tour-tabs">
                <button class="tour-tab-btn active" onclick="switchTab('tab-itinerario', this)">Itinerario</button>
                <button class="tour-tab-btn" onclick="switchTab('tab-incluye', this)">Qué Incluye</button>
                <button class="tour-tab-btn" onclick="switchTab('tab-no-incluye', this)">Qué No Incluye</button>
    `;
    
    if (viaje.opcionales && viaje.opcionales.length > 0) {
        tabsHeaderHtml += `<button class="tour-tab-btn" onclick="switchTab('tab-opcionales', this)">Opcionales</button>`;
    }
    
    if ((viaje.hoteles_previstos && viaje.hoteles_previstos.length > 0) || (viaje.notas && viaje.notas.length > 0)) {
        tabsHeaderHtml += `<button class="tour-tab-btn" onclick="switchTab('tab-notas', this)">Notas e Información</button>`;
    }
    
    let downloadBtnHtml = '';
    if (viaje.itinerario && viaje.itinerario.length > 0) {
        downloadBtnHtml = `
            <div class="d-flex justify-content-end mb-4">
                <button onclick="downloadItineraryPdf()" class="btn btn-download-itinerary rounded-pill px-4 py-2 font-weight-bold" style="background-color: var(--primary, #2A585E); color: #ffffff; font-size: 0.85rem; letter-spacing: 0.5px; transition: all 0.3s; border: none; box-shadow: 0 4px 10px rgba(0,0,0,0.1); cursor: pointer;">
                    <i class="fas fa-file-download mr-2"></i> DESCARGAR ITINERARIO (PDF)
                </button>
            </div>
        `;
    }

    tabsHeaderHtml += `
            </div>
            
            <div class="tour-tabs-content">
            
            <!-- Panel Itinerario -->
            <div id="tab-itinerario" class="tour-tab-pane active">
                ${downloadBtnHtml}
                <div class="itinerary-timeline">
    `;
    
    if (viaje.itinerario && viaje.itinerario.length > 0) {
        viaje.itinerario.forEach((day, index) => {
            tabsHeaderHtml += `
                <div class="timeline-day">
                    <div class="timeline-dot"></div>
                    <div class="timeline-content-box">
                        <h4 class="timeline-title">${day['titulo-itinerario']}</h4>
                        <div class="timeline-desc">${day['detalle-por-dia']}</div>
                    </div>
                </div>
            `;
        });
    } else {
        tabsHeaderHtml += `<p class="text-muted">Itinerario detallado disponible a la solicitud.</p>`;
    }
    
    tabsHeaderHtml += `
                </div>
            </div>
            
            <!-- Panel Incluye -->
            <div id="tab-incluye" class="tour-tab-pane">
                <ul class="inclusion-list">
    `;
    
    if (viaje.si_incluye && viaje.si_incluye.length > 0) {
        viaje.si_incluye.forEach(item => {
            tabsHeaderHtml += `<li class="inclusion-item"><i class="fas fa-check-circle"></i> ${item['si-incluido']}</li>`;
        });
    } else {
        tabsHeaderHtml += `<p class="text-muted">Favor de consultar inclusiones con un asesor.</p>`;
    }
    
    tabsHeaderHtml += `
                </ul>
            </div>
            
            <!-- Panel No Incluye -->
            <div id="tab-no-incluye" class="tour-tab-pane">
                <ul class="exclusion-list">
    `;
    
    if (viaje.no_incluido && viaje.no_incluido.length > 0) {
        viaje.no_incluido.forEach(item => {
            tabsHeaderHtml += `<li class="exclusion-item"><i class="fas fa-times-circle"></i> ${item['no-incluido']}</li>`;
        });
    } else {
        tabsHeaderHtml += `<p class="text-muted">No se especifican exclusiones.</p>`;
    }
    
    tabsHeaderHtml += `
                </ul>
            </div>
    `;
    
    if (viaje.opcionales && viaje.opcionales.length > 0) {
        tabsHeaderHtml += `
            <!-- Panel Opcionales -->
            <div id="tab-opcionales" class="tour-tab-pane">
        `;
        viaje.opcionales.forEach(op => {
            // Split optionals by "•" character to create separate lines
            let bulletPoints = op.opcionales.split('•').map(item => item.trim()).filter(item => item !== '');
            let optionalContent = '';
            
            if (op.opcionales.includes('•')) {
                // First element is usually the package name (e.g. "EUROGO" or "MINI EUROGO")
                optionalContent = `<div class="optional-title">${bulletPoints[0]}</div>`;
                if (bulletPoints.length > 1) {
                    optionalContent += '<ul class="mt-2 mb-0 pl-3" style="list-style-type: disc; color: #211E1C;">';
                    for (let idx = 1; idx < bulletPoints.length; idx++) {
                        optionalContent += `<li class="mb-1">${bulletPoints[idx]}</li>`;
                    }
                    optionalContent += '</ul>';
                }
            } else {
                optionalContent = `<div class="optional-desc">${op.opcionales}</div>`;
            }
            
            tabsHeaderHtml += `
                <div class="optional-card" style="align-items: flex-start;">
                    <div class="optional-info">
                        ${optionalContent}
                    </div>
                    <div class="optional-cost" style="align-self: center;">$${op['costo-opcionales']} ${op.moneda || viaje.moneda}</div>
                </div>
            `;
        });
        tabsHeaderHtml += `</div>`;
    }
    
    if ((viaje.hoteles_previstos && viaje.hoteles_previstos.length > 0) || (viaje.notas && viaje.notas.length > 0)) {
        tabsHeaderHtml += `
            <!-- Panel Notas -->
            <div id="tab-notas" class="tour-tab-pane">
        `;
        
        if (viaje.hoteles_previstos && viaje.hoteles_previstos.length > 0) {
            tabsHeaderHtml += `
                <h5 class="font-weight-bold text-primary mb-3"><i class="fas fa-hotel"></i> Hoteles Previstos</h5>
                <div class="hotels-grid mb-4">
            `;
            viaje.hoteles_previstos.forEach(hotel => {
                tabsHeaderHtml += `<div class="hotel-card">${hotel}</div>`;
            });
            tabsHeaderHtml += `</div>`;
        }
        
        if (viaje.notas && viaje.notas.length > 0) {
            tabsHeaderHtml += `
                <h5 class="font-weight-bold text-primary mb-3"><i class="fas fa-info-circle"></i> Notas Importantes</h5>
                <ul class="notes-list">
            `;
            viaje.notas.forEach(note => {
                tabsHeaderHtml += `<li class="note-item">${note.notas}</li>`;
            });
            tabsHeaderHtml += `</ul>`;
        }
        
        tabsHeaderHtml += `</div>`;
    }
    
    tabsHeaderHtml += `</div>`; // End of tour-tabs-content
    tabsHeaderHtml += `</div>`; // End of tour-tabs-container

    // 6. Photo Gallery Section
    let galleryHtml = '';
    galleryImages = [];
    
    // Add image_destacada first if available, then other gallery images
    if (viaje.imagen_destacada && viaje.imagen_destacada.url) {
        galleryImages.push(viaje.imagen_destacada.url);
    }
    if (viaje.galeria && viaje.galeria.length > 0) {
        viaje.galeria.forEach(img => {
            if (!galleryImages.includes(img)) {
                galleryImages.push(img);
            }
        });
    }
    
    if (galleryImages.length > 0) {
        galleryHtml = `
            <div class="gallery-section">
                <h3 class="pricing-title">Galería de Imágenes</h3>
                <div class="gallery-main-wrapper">
                    <img id="gallery-main" class="gallery-main-img" src="${galleryImages[0]}" alt="${viaje.name}">
                    ${galleryImages.length > 1 ? `
                        <button class="gallery-nav-btn prev" onclick="navigateGallery(-1)"><i class="fas fa-chevron-left"></i></button>
                        <button class="gallery-nav-btn next" onclick="navigateGallery(1)"><i class="fas fa-chevron-right"></i></button>
                    ` : ''}
                </div>
                ${galleryImages.length > 1 ? `
                    <div class="gallery-thumbs">
                ` : ''}
        `;
        
        if (galleryImages.length > 1) {
            galleryImages.forEach((img, idx) => {
                let activeClass = idx === 0 ? 'active' : '';
                galleryHtml += `
                    <div class="gallery-thumb-wrapper ${activeClass}" onclick="setGalleryImage(${idx}, this)">
                        <img class="gallery-thumb-img" src="${img}" alt="">
                    </div>
                `;
            });
            galleryHtml += `</div>`;
        }
        galleryHtml += `</div>`;
    }

    // 7. Assemble Body Layout (Bootstrap Grid + Title Block)
    let dataS = localStorage.getItem('data');
    let cacheData = dataS ? JSON.parse(dataS) : null;
    let whatsappNum = (cacheData && cacheData.contacto) ? cacheData.contacto.whatsapp : '8112345678';
    
    let bodyHtml = `
        <!-- Title Block centered below the banner -->
        <div class="row mb-5">
            <div class="col-12 text-center">
                <h1 class="tour-main-title">${viaje.name}</h1>
                <div class="tour-main-meta mt-3">
                    <span><i class="fa fa-map-marker-alt"></i> ${paisesStr}</span>
                    <span class="mx-3">•</span>
                    <span><i class="fa fa-sun"></i> ${viaje.dias} Días / <i class="fa fa-moon"></i> ${viaje.noches} Noches</span>
                    <span class="mx-3">•</span>
                    <span>Código: ${viaje.clave || 'N/A'}</span>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left Column: Details, Prices, Tabs, Gallery (66.6% width on large screens) -->
            <div class="col-lg-8 col-md-12 mb-5">
                
                <div class="tour-badges-section">
                    <div class="tour-badges-header">
                        <h4 class="tour-badges-title" style="font-size: 1.5rem !important;"><i class="fas fa-route tour-highlight-icon"></i> Mapa de Ruta del Viaje</h4>
                    </div>
                    
                    <div class="tour-badge-group mt-3" style="flex-direction: column; align-items: flex-start; gap: 8px; width: 100%;">
                        <span class="tour-badge-label"><i class="fas fa-city tour-highlight-icon"></i> Ruta de Ciudades:</span>
                        <div class="tour-route-line-wrapper" style="width: 100%;">
                            <div class="tour-route-line-container">
                                ${ciudadesRouteHtml}
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="pricing-section">
                    <h3 class="pricing-title">Precios por Persona</h3>
                    <div class="pricing-table-wrapper">
                        <table class="pricing-table">
                            <thead>
                                <tr>
                                    <th>Ocupación / Categoría</th>
                                    <th style="text-align: right;">Precio base</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Desde (Tarifa básica)</td>
                                    <td style="text-align: right;" class="price-value-primary">${priceDesde}</td>
                                </tr>
                                <tr>
                                    <td>Habitación Doble</td>
                                    <td style="text-align: right;" class="price-value">${priceDoble}</td>
                                </tr>
                                <tr>
                                    <td>Habitación Triple</td>
                                    <td style="text-align: right;" class="price-value">${priceTriple}</td>
                                </tr>
                                <tr>
                                    <td>Habitación Sencilla</td>
                                    <td style="text-align: right;" class="price-value">${priceSencilla}</td>
                                </tr>
                                <tr>
                                    <td>Menor (0 - 11 años)</td>
                                    <td style="text-align: right;" class="price-value">${priceMenor}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    ${taxesHtml}
                </div>
                
                ${tabsHeaderHtml}
                ${galleryHtml}
                
            </div>
            
            <!-- Right Column: Flyer & CTA (33.3% width on large screens) -->
            <div class="col-lg-4 col-md-12">
                <div class="tour-sidebar">
    `;
    
    if (viaje.flyer) {
        bodyHtml += `
            <div class="flyer-wrapper" onclick="openFlyerModal('${viaje.flyer}')" style="cursor: zoom-in;" title="Click para ver pantalla completa">
                <img class="flyer-img" src="${viaje.flyer}" alt="Flyer Informativo">
            </div>
        `;
    }
    
    bodyHtml += `
                    <div class="booking-card">
                        <h4 class="booking-title">¿Listo para viajar?</h4>
                        <p class="booking-text">Reserva tu lugar ahora o solicita más información detallada con uno de nuestros asesores expertos.</p>
                        <a href="https://api.whatsapp.com/send/?phone=52${whatsappNum}&text=Hola,%20me%20interesa%20el%20viaje%20${encodeURIComponent(viaje.name)}" target="_blank" class="btn btn-primary btn-block rounded-pill py-3 d-flex align-items-center justify-content-center">
                            <i class="fab fa-whatsapp mr-2" style="font-size: 1.25rem;"></i> Contactar por WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('viaje-body').innerHTML = bodyHtml;
}

// Interactive helper functions
function switchTab(tabId, buttonElement) {
    // Hide all tab panes
    document.querySelectorAll('.tour-tab-pane').forEach(pane => {
        pane.classList.remove('active');
    });
    
    // Deactivate all tab buttons
    document.querySelectorAll('.tour-tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show target tab pane
    document.getElementById(tabId).classList.add('active');
    
    // Activate clicked button
    buttonElement.classList.add('active');
}

function setGalleryImage(idx, thumbElement) {
    currentImageIndex = idx;
    
    const mainImg = document.getElementById('gallery-main');
    if (mainImg) {
        // Smooth transition effect
        mainImg.style.opacity = '0.3';
        setTimeout(() => {
            mainImg.src = galleryImages[idx];
            mainImg.style.opacity = '1';
        }, 150);
    }
    
    // Highlight thumb
    document.querySelectorAll('.gallery-thumb-wrapper').forEach(t => {
        t.classList.remove('active');
    });
    if (thumbElement) {
        thumbElement.classList.add('active');
    }
}

function navigateGallery(direction) {
    currentImageIndex += direction;
    if (currentImageIndex < 0) {
        currentImageIndex = galleryImages.length - 1;
    } else if (currentImageIndex >= galleryImages.length) {
        currentImageIndex = 0;
    }
    
    // Find matching thumb element and call setGalleryImage
    const thumbs = document.querySelectorAll('.gallery-thumb-wrapper');
    if (thumbs && thumbs[currentImageIndex]) {
        setGalleryImage(currentImageIndex, thumbs[currentImageIndex]);
        
        // Scroll thumbnail into view
        thumbs[currentImageIndex].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    } else {
        const mainImg = document.getElementById('gallery-main');
        if (mainImg) {
            mainImg.src = galleryImages[currentImageIndex];
        }
    }
}

// Lightbox emergente interactivo para el flyer
if (!document.getElementById('flyer-modal')) {
    let modalDiv = document.createElement('div');
    modalDiv.id = 'flyer-modal';
    modalDiv.className = 'flyer-modal';
    modalDiv.innerHTML = `
        <span class="flyer-modal-close" onclick="closeFlyerModal()">&times;</span>
        <div class="flyer-modal-content">
            <img id="flyer-modal-img" src="" alt="Flyer completo">
        </div>
    `;
    document.body.appendChild(modalDiv);
    
    // Cerrar haciendo click en el fondo difuminado
    modalDiv.addEventListener('click', (e) => {
        if (e.target === modalDiv) {
            closeFlyerModal();
        }
    });
}

function openFlyerModal(imgSrc) {
    let modal = document.getElementById('flyer-modal');
    let modalImg = document.getElementById('flyer-modal-img');
    if (modal && modalImg) {
        modalImg.src = imgSrc;
        modal.style.display = 'flex';
        modal.offsetHeight; // forzar reflow para animación
        modal.classList.add('open');
        document.body.style.overflow = 'hidden'; // bloquear scroll de la página de fondo
    }
}

function closeFlyerModal() {
    let modal = document.getElementById('flyer-modal');
    if (modal) {
        modal.classList.remove('open');
        document.body.style.overflow = ''; // reactivar scroll de la página
        setTimeout(() => {
            modal.style.display = 'none';
        }, 400); // duración de la transición
    }
}

// Filtro de ciudades interactivo para el mapa de ruta
function filterCities(query) {
    let cleanQuery = query.toLowerCase().trim();
    let nodes = document.querySelectorAll('.route-node');
    nodes.forEach(node => {
        let city = node.getAttribute('data-city');
        if (cleanQuery === '') {
            node.classList.remove('faded');
            node.classList.remove('highlighted');
        } else if (city.includes(cleanQuery)) {
            node.classList.remove('faded');
            node.classList.add('highlighted');
        } else {
            node.classList.remove('highlighted');
            node.classList.add('faded');
        }
    });
}

function downloadItineraryPdf() {
    if (!viaje || !viaje.itinerario || viaje.itinerario.length === 0) {
        alert("El itinerario no está disponible para descarga.");
        return;
    }

    // Cambiar el texto del botón para indicar que está procesando
    const btn = document.querySelector('.btn-download-itinerary');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Generando PDF...';
    btn.disabled = true;

    // Crear un iframe temporal limpio
    const iframe = document.createElement('iframe');
    iframe.style.position = 'fixed';
    iframe.style.left = '-9999px';
    iframe.style.top = '0';
    iframe.style.width = '800px';
    iframe.style.height = '600px';
    iframe.style.zIndex = '-999999';
    iframe.style.border = 'none';
    iframe.style.visibility = 'visible';
    document.body.appendChild(iframe);

    const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
    iframeDoc.open();
    iframeDoc.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="utf-8">
            <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;600;700&display=swap" rel="stylesheet">
            <style>
                body {
                    font-family: 'Plus Jakarta Sans', sans-serif;
                    margin: 0;
                    padding: 0;
                    background-color: #ffffff;
                    color: #211E1C;
                    -webkit-print-color-adjust: exact;
                }
            </style>
        </head>
        <body>
            <div id="pdf-content" class="pdf-container">
                <style>
                    .pdf-container {
                        width: 680px;
                        padding: 0;
                        box-sizing: border-box;
                        background-color: #ffffff;
                        color: #211E1C;
                        font-family: 'Plus Jakarta Sans', sans-serif;
                    }
                    .pdf-day-card {
                        display: block;
                        margin-bottom: 20px;
                        background-color: #ffffff;
                        padding: 15px;
                        border-radius: 8px;
                        border-left: 4px solid #2A585E;
                        border-top: 1px solid #e2e8f0;
                        border-right: 1px solid #e2e8f0;
                        border-bottom: 1px solid #e2e8f0;
                        page-break-inside: avoid !important;
                        break-inside: avoid !important;
                    }
                </style>
                <table style="width: 100%; border-collapse: collapse; border-bottom: 2px solid #2A585E; padding-bottom: 15px; margin-bottom: 30px;">
                    <tr>
                        <td style="vertical-align: middle; padding-bottom: 10px;">
                            <div style="font-family: 'Playfair Display', serif; font-size: 2.2rem; font-weight: 700; color: #2A585E; margin-bottom: 5px; line-height: 1.2;">Amigos sin Fronteras</div>
                            <div style="font-size: 0.85rem; letter-spacing: 2px; color: #F4BC33; text-transform: uppercase; font-weight: 600;">Más amigos, menos fronteras</div>
                        </td>
                        <td style="text-align: right; vertical-align: middle; width: 120px; padding-bottom: 10px;">
                            <img src="images/logo-amigos-sin-fronteras.png" style="height: 70px; display: inline-block; object-fit: contain;" />
                        </td>
                    </tr>
                </table>

                <div style="margin-bottom: 30px;">
                    <h1 style="font-family: 'Playfair Display', serif; font-size: 1.8rem; color: #2A585E; margin: 10px 0; line-height: 1.3;">${viaje.name}</h1>
                    <div style="font-size: 0.95rem; color: #718096; margin-bottom: 5px;"><strong>Duración:</strong> ${viaje.dias} Días / ${viaje.noches} Noches</div>
                    <div style="font-size: 0.95rem; color: #718096; margin-bottom: 5px;"><strong>Clave:</strong> ${viaje.clave || 'N/A'}</div>
                </div>

                <div>
                    ${viaje.itinerario.map(day => `
                        <div class="pdf-day-card">
                            <div style="font-family: 'Playfair Display', serif; font-size: 1.2rem; color: #2A585E; border-bottom: 1px solid rgba(42, 88, 94, 0.1); padding-bottom: 5px; margin-bottom: 8px; font-weight: 700;">${day['titulo-itinerario']}</div>
                            <div style="font-size: 0.9rem; text-align: justify; line-height: 1.5; color: #2D3748;">${day['detalle-por-dia']}</div>
                        </div>
                    `).join('')}
                </div>
            </div>
        </body>
        </html>
    `);
    iframeDoc.close();

    const executeDownload = () => {
        const opt = {
            margin:       [20, 15, 20, 15],
            filename:     `Itinerario-${viaje.slug || 'Viaje'}.pdf`,
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2, useCORS: true, logging: false, scrollY: 0 },
            jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' },
            pagebreak:    { mode: ['css'] }
        };

        const targetElement = iframeDoc.getElementById('pdf-content');
        html2pdf().from(targetElement).set(opt).save().then(() => {
            iframe.remove();
            btn.innerHTML = originalText;
            btn.disabled = false;
        }).catch(err => {
            console.error("PDF generation failed:", err);
            iframe.remove();
            btn.innerHTML = originalText;
            btn.disabled = false;
            alert("Hubo un problema al generar el PDF. Por favor, intenta de nuevo.");
        });
    };

    // Esperar a que se carguen el documento y todas las imágenes (incluyendo el logo)
    const images = iframeDoc.getElementsByTagName('img');
    const promises = Array.from(images).map(img => {
        if (img.complete) return Promise.resolve();
        return new Promise(resolve => {
            img.onload = resolve;
            img.onerror = resolve;
        });
    });

    if (typeof html2pdf === 'undefined') {
        const script = document.createElement('script');
        script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
        script.onload = () => {
            Promise.all(promises).then(executeDownload);
        };
        script.onerror = () => {
            iframe.remove();
            btn.innerHTML = originalText;
            btn.disabled = false;
            alert("No se pudo cargar la librería de exportación a PDF.");
        };
        document.head.appendChild(script);
    } else {
        Promise.all(promises).then(executeDownload);
    }
}
