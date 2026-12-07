
let bestSellers = []
let recents = []
let carrousel = []
let revista ='';
let portada = '';
let activeTours = [];

// Map outdated/inactive slugs to active ones on WordPress
const slugMap = {
    'imperios-de-asia-2026': 'imperios-de-asia-dubai-tailandia-phuket-y-japon-2027',
    'punta-cana-y-santo-domingo-2026': 'punta-cana-y-santo-domingo-2027',
    'japon-y-china-2026': 'dubai-china-y-japon-2027',
    'los-pasos-en-japon': 'jeques-y-samurais-con-nefertari-2027',
    'euro-express-2026': 'los-pasos-en-europa-magica-2026'
};

// Map outdated/inactive flyers to active flyer images on WordPress
const flyerMap = {
    'imperios-de-asia-2026': 'https://nefertaritravel.com.mx/wp-content/uploads/2026/07/Imperios-de-Asia-salon-baja.jpg',
    'punta-cana-y-santo-domingo-2026': 'https://nefertaritravel.com.mx/wp-content/uploads/2026/05/Punta-cana_mini.jpg',
    'japon-y-china-2026': 'https://nefertaritravel.com.mx/wp-content/uploads/2026/07/Dubai-China-y-Japon-salon-baja.jpg',
    'los-pasos-en-japon': 'https://nefertaritravel.com.mx/wp-content/uploads/2026/07/JEQUES-Y-SAMURAIS-CON-NEFERTARI-salon-baja.webp',
    'euro-express-2026': 'https://nefertaritravel.com.mx/wp-content/uploads/2025/05/los_pasos_en_europa_magica.jpg'
};

function getActiveTourData(itemSlug, originalImage) {
    // 1. Check manual mapping list first
    if (slugMap[itemSlug]) {
        return {
            viaje: slugMap[itemSlug],
            imagen: flyerMap[itemSlug] || originalImage
        };
    }
    
    // 2. Check if the tour is already active in WordPress list
    if (activeTours && activeTours.length > 0) {
        const isActive = activeTours.some(t => t.slug === itemSlug);
        if (isActive) {
            return {
                viaje: itemSlug,
                imagen: originalImage
            };
        }
        
        // 3. Auto-match matching active tour by keywords if inactive
        const keywords = itemSlug.split('-').filter(w => w.length > 2 && !/^\d+$/.test(w));
        let bestMatch = null;
        let maxScore = 0;
        
        for (const tour of activeTours) {
            if (!tour.slug) continue;
            let score = 0;
            for (const keyword of keywords) {
                if (tour.slug.toLowerCase().includes(keyword.toLowerCase())) {
                    score++;
                }
            }
            if (score > maxScore) {
                maxScore = score;
                bestMatch = tour;
            }
        }
        
        if (maxScore >= 1 && bestMatch) {
            const fallbackFlyer = bestMatch.flyer || (bestMatch.imagen_destacada ? bestMatch.imagen_destacada.url : originalImage);
            return {
                viaje: bestMatch.slug,
                imagen: fallbackFlyer
            };
        }
    }
    
    return {
        viaje: itemSlug,
        imagen: originalImage
    };
}


window.addEventListener('load', ()=>{
    getHome();
});

async function getHome(){
    // Fetch active tours from WordPress to check active status and perform auto-fallback
    try {
        const response = await fetch("https://nefertaritravel.com.mx/wp-json/custom/v1/get-all-tours/");
        activeTours = await response.json();
    } catch (e) {
        console.error("Failed to fetch active tours list:", e);
    }

    await $.ajax({
        type: "GET", 
        url: conf.api+'getHome',
        headers:{
            'Content-Type':'application/json',
            'x-api-key':conf.apikey
        },
        success: function(data) {
            bestSellers = data.masvendidos;
            recents = data.novedades;
            carrousel.push(...data.agenciabanner)
            carrousel.push(...data.banner)
            portada = data.portada;
            revista = data.revista;
            loadBestSellers();
            loadCarrusel();
            loadRecents();
            loadMagazine();
            initTestimonialsCarousel();
        },
        error: function(XMLHttpRequest, textStatus, errorThrown) {
            alert("Error al obtener datos");
         }
    });

}

function loadCarrusel(){
    let slides=[], indicators=[], html='', activeClass
   for (let i = 0; i < carrousel.length; i++) {
        const item = carrousel[i];
        
        activeClass = i == 0 ? 'active' : '';
        html = '<div class="carousel-item position-relative '+ activeClass +'" style="min-height: 450px; max-height: 450px;">'
        html += '<img class="position-absolute w-100 h-100" src="'+item.imagen+'" style="object-fit: cover;">'
        html += '<div class="carousel-caption d-flex flex-column align-items-center justify-content-center" style="background: rgba(0,0,0,0.4);">'
        html +=    '<div class="p-3" style="max-width: 900px;">'
        html +=        '<h3 class="display-4 text-capitalize text-white mb-3" style="font-family: \'Playfair Display\', serif;">'+item.titulo+'</h3>'
        html +=        '<p class="mx-md-5 px-5" style="font-size: 1.1rem; line-height: 1.6;">'+item.desc+'</p>'
        if(item.viaje.startsWith('http')){
            html +=        '<a class="btn btn-primary rounded-pill py-3 px-5 mt-3 animate__animated animate__fadeInUp" style="border: none;" href="'+item.viaje+'">Ver más detalles</a>'
        }else{
            html +=        '<a class="btn btn-primary rounded-pill py-3 px-5 mt-3 animate__animated animate__fadeInUp" style="border: none;" href="tour.html?tour='+item.viaje+'">Ver más detalles</a>'
        }
        html +=    '</div>'
        html += '</div>'
        html += '</div>'
        slides.push(html);

        activeClass = i == 0 ? 'class="active"' : '';
        html = '<li data-target="#header-carousel" data-slide-to="'+i+'" '+activeClass+'></li>'
        indicators.push(html);

    }

    document.getElementById('carousel-indicators').innerHTML = indicators.join('');
    document.getElementById('carousel-items').innerHTML = slides.join('');
}

async function loadBestSellers(){
    let slides=[];
    for (let i = 0; i < bestSellers.length; i++) {
        const item = bestSellers[i];

        if(item.imagen != null && item.imagen != ""){
            let tourData = getActiveTourData(item.viaje, item.imagen);
            let viajeSlug = tourData.viaje;
            let imagenUrl = tourData.imagen;
        
            html =   '<div class="service-item position-relative">'
            html +=   '<img class="img-fluid" style="border-radius: 0.5rem; box-shadow: 0 10px 20px rgba(0,0,0,0.1);" src="'+imagenUrl+'" alt="">'
            html +=    '<div class="service-text text-center">'
            html +=      '<div class="w-100 bg-transparent text-center py-4">'
            html +=          '<a class="btn btn-primary rounded-pill px-4 py-2" style="font-weight: 600; box-shadow: 0 5px 15px rgba(42, 88, 94, 0.2);" href="tour.html?tour='+viajeSlug+'">Ver más detalles</a>'
            html +=      '</div>'
            html +=     '</div>'
            html +=   '</div>'
    
            slides.push(html);
        }
    }

    const carouselDOM = document.querySelector("#best-sellers");
    carouselDOM.innerHTML = slides.join('');

    $(".best-carousel").owlCarousel({
        autoplay: true,
        smartSpeed: 1500,
        loop: true,
        dots: false,
        nav : false,
        responsive: {
            0:{
                items:1,
                margin: 15,
                stagePadding: 40
            },
            576:{
                items:2,
                margin: 20
            },
            768:{
                items:3,
                margin: 20
            },
            992:{
                items:4,
                margin: 24
            },
            1200:{
                items:5,
                margin: 24
            }
        }
    });
}

function loadRecents(){
    let slides=[];
    for (let i = 0; i < recents.length; i++) {
        const item = recents[i];

        if(item.imagen != null && item.imagen != ""){
            let tourData = getActiveTourData(item.viaje, item.imagen);
            let viajeSlug = tourData.viaje;
            let imagenUrl = tourData.imagen;
        
            html =   '<div class="service-item position-relative">'
            html +=   '<img class="img-fluid" style="border-radius: 0.5rem; box-shadow: 0 10px 20px rgba(0,0,0,0.1);" src="'+imagenUrl+'" alt="">'
            html +=    '<div class="service-text text-center">'
            html +=      '<div class="w-100 bg-transparent text-center py-4">'
            html +=          '<a class="btn btn-primary rounded-pill px-4 py-2" style="font-weight: 600; box-shadow: 0 5px 15px rgba(42, 88, 94, 0.2);" href="tour.html?tour='+viajeSlug+'">Ver más detalles</a>'
            html +=      '</div>'
            html +=     '</div>'
            html +=   '</div>'
    
            slides.push(html);
        }
    }

    const carouselDOM = document.querySelector("#recents");
    carouselDOM.innerHTML = slides.join('');

      $(".recents-carousel").owlCarousel({
        autoplay: true,
        smartSpeed: 1500,
        loop: true,
        dots: false,
        nav : false,
        responsive: {
            0:{
                items:1,
                margin: 15,
                stagePadding: 40
            },
            576:{
                items:2,
                margin: 20
            },
            768:{
                items:3,
                margin: 20
            },
            992:{
                items:4,
                margin: 24
            },
            1200:{
                items:5,
                margin: 24
            }
        }
    });

}

function loadMagazine(){

    // Description Card on Left
    html = '<div class="col-lg-7 pr-lg-0 d-flex align-items-center mb-4 mb-lg-0" style="position: relative; z-index: 1 !important;">';
    html +=    '<div class="magazine-card-overlap p-4 p-lg-5 w-100">';
    html +=        '<span class="d-inline-block text-primary text-uppercase pb-2 mb-3 font-weight-bold" style="border-bottom: 3px solid #F4BC33; letter-spacing: 2px; font-size: 0.85rem;">Edición Especial</span>';
    html +=        '<h2 class="mb-4" style="font-family: \'Playfair Display\', serif; font-weight: 600; color: #2A585E; line-height: 1.2;">Tu revista de viajes.</h2>';
    html +=        '<p class="mb-4" style="color: #211E1C !important; line-height: 1.7; text-align: justify;">';
    html +=            'En esta revista digital interactiva podrás encontrar diversidad de circuitos alrededor del mundo, conocer sus características y los detalles que te esperan de cada emocionante viaje.';
    html +=        '</p>';
    html +=        '<ul class="list-unstyled mb-4" style="font-size: 0.95rem; color: #211E1C; line-height: 1.6;">';
    html +=            '<li class="d-flex align-items-start mb-3">';
    html +=                '<span class="mr-2 mt-1" style="color: #F4BC33; font-size: 1rem;"><i class="fas fa-map-marked-alt"></i></span>';
    html +=                '<div><strong>Destinos Imperdibles:</strong> Viaja por el Medio Oriente, Grecia, Europa, América y Asia.</div>';
    html +=            '</li>';
    html +=            '<li class="d-flex align-items-start mb-3">';
    html +=                '<span class="mr-2 mt-1" style="color: #F4BC33; font-size: 1rem;"><i class="fas fa-fingerprint"></i></span>';
    html +=                '<div><strong>Contenido Interactivo:</strong> Explora mapas interactivos, itinerarios detallados y videos con un solo toque.</div>';
    html +=            '</li>';
    html +=            '<li class="d-flex align-items-start mb-3">';
    html +=                '<span class="mr-2 mt-1" style="color: #F4BC33; font-size: 1rem;"><i class="fas fa-concierge-bell"></i></span>';
    html +=                '<div><strong>Servicios Detallados:</strong> Conoce al instante vuelos, traslados, hospedaje, alimentos y guías incluidos.</div>';
    html +=            '</li>';
    html +=        '</ul>';
    html +=        '<div class="d-flex flex-row">';
    html +=            '<a href="revista.html" class="btn btn-magazine btn-magazine-primary mr-3">Quiero verla</a>';
    html +=            '<button onclick="downloadPdf()" class="btn btn-magazine btn-magazine-outline" id="download">Descargar PDF</button>';
    html +=        '</div>';
    html +=    '</div>';
    html += '</div>';

    // Cover Image on Right
    html += '<div class="col-lg-5 d-flex justify-content-center justify-content-lg-start align-items-center position-relative pl-lg-0" style="position: relative; z-index: 10 !important;">';
    html +=    '<div class="magazine-cover-wrapper">';
    html +=        '<img src="'+portada+'" class="magazine-cover-overlap img-fluid" alt="Portada Revista">';
    html +=    '</div>';
    html += '</div>';

    document.getElementById('magazine').innerHTML = html;

}

function downloadPdf(){
    document.getElementById('download').innerHTML = 'Descargando...'
    $('#download').prop('disabled', true);

    fetch(revista)
   .then(resp => resp.status === 200 ? resp.blob() : Promise.reject('Algo salió mal'))
   .then(blob => {
     const url = window.URL.createObjectURL(blob);
     const a = document.createElement('a');
     a.style.display = 'none';
     a.href = url;
     a.download = 'revista.pdf';
     document.body.appendChild(a);
     a.click();
     window.URL.revokeObjectURL(url);

     $('#download').prop('disabled', false);
     document.getElementById('download').innerHTML = 'Descargar'
     alert('La revista se ha descargado'); 
   })
   .catch(() => alert('Error'));
}

// Parallax scroll effect for magazine background image
window.addEventListener('scroll', () => {
    const section = document.getElementById('magazine-section');
    const bgImage = document.getElementById('magazine-bg-image');
    if (!section || !bgImage) return;

    const rect = section.getBoundingClientRect();
    const viewportHeight = window.innerHeight;

    if (rect.top < viewportHeight && rect.bottom > 0) {
        const totalDist = viewportHeight + rect.height;
        const scrolledDist = viewportHeight - rect.top;
        const percent = scrolledDist / totalDist; // 0 to 1

        // Translate from -8% to +8% to create smooth parallax movement
        const yOffset = (percent - 0.5) * 16; 
        bgImage.style.transform = `translateY(${yOffset}%)`;
    }
});

function initTestimonialsCarousel() {
    // 1. Truncar testimonios largos en el carrusel móvil y configurar modal
    const mobileCarousel = document.querySelector(".testimonials-carousel");
    const modal = document.getElementById('testimonial-modal');
    const modalQuote = document.getElementById('modal-quote');
    const modalAuthor = document.getElementById('modal-author');

    if (mobileCarousel && modal) {
        const cards = mobileCarousel.querySelectorAll(".testimonial-card");
        cards.forEach(card => {
            const quoteEl = card.querySelector(".testimonial-quote");
            if (quoteEl) {
                const originalText = quoteEl.textContent.trim();
                // Si el texto es mayor a 160 caracteres, lo truncamos
                if (originalText.length > 160) {
                    const truncatedText = originalText.substring(0, 140) + '...';
                    quoteEl.innerHTML = truncatedText + ' <a href="#" class="read-more-testimonial" style="color: #2A585E; font-weight: 700; text-decoration: underline; margin-left: 5px; white-space: nowrap;">Ver más</a>';
                    
                    const authorEl = card.querySelector(".testimonial-author");
                    
                    quoteEl.querySelector('.read-more-testimonial').addEventListener('click', function(e) {
                        e.preventDefault();
                        modalQuote.textContent = originalText;
                        modalAuthor.innerHTML = '';
                        if (authorEl) {
                            const clonedAuthor = authorEl.cloneNode(true);
                            clonedAuthor.style.borderTop = 'none';
                            clonedAuthor.style.paddingTop = '0';
                            clonedAuthor.style.marginTop = '0';
                            modalAuthor.appendChild(clonedAuthor);
                        }
                        modal.style.display = 'flex';
                    });
                }
            }
        });

        // Configurar el cierre del modal
        const closeElements = modal.querySelectorAll('.close-modal, .close-modal-btn');
        closeElements.forEach(btn => {
            btn.addEventListener('click', function() {
                modal.style.display = 'none';
            });
        });
        
        window.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
    }

    // 2. Inicializar Owl Carousel
    $(".testimonials-carousel").owlCarousel({
        autoplay: true,
        autoplayTimeout: 6000,
        smartSpeed: 1000,
        loop: true,
        dots: true,
        nav: false,
        responsive: {
            0: {
                items: 1,
                margin: 15
            },
            768: {
                items: 2,
                margin: 20
            }
        }
    });
}
