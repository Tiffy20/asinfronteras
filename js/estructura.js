let contact = {};
let valorCambio = '0';
let internacionales = [];
let otrosDestinos = [];
let mostrarNacionales = false;


window.addEventListener('load', ()=>{
    try {
        let dataS = localStorage.getItem('data');
        data = JSON.parse(dataS);
        contact = data.contacto;
        valorCambio = (data.datos).find(e=> e.clave == 'exchange').valor ?? '0';
        internacionales = data.internacionales;
        otrosDestinos = data.otrosDestinos;
        mostrarNacionales = data.mostrarNacionales;
        loadMenu();
        loadValorCambio();
        loadFooter();
        loadWhatsapp();
    } catch (error) {
        
    }
    getInfo();
});

async function getInfo(){
    await $.ajax({
        type: "GET", 
        url: conf.api+'getInfo',
        headers:{
            'Content-Type':'application/json',
            'x-api-key':conf.apikey
        },
        success: function(data) {
            localStorage.setItem('data', JSON.stringify(data));
            contact = data.contacto;
            valorCambio = (data.datos).find(e=> e.clave == 'exchange').valor ?? '0';
            internacionales = data.internacionales;
            otrosDestinos = data.otrosDestinos;
            mostrarNacionales = data.mostrarNacionales;
            loadMenu();
            loadValorCambio();
            loadFooter();
            loadWhatsapp();
        },
        error: function(XMLHttpRequest, textStatus, errorThrown) {
            alert("Error al obtener datos");
         }
    });

}

function loadFooter(){
    html = '<a href="/" class="navbar-brand" style="margin-bottom: 40px; text-decoration: none; display: inline-block;">'
    html += '<img src="images/logo-amigos-sin-fronteras.png" alt="Amigos sin Fronteras" style="object-fit: contain; background-color: #ffffff; border: 2px solid #F4BC33; border-radius: 15px; padding: 1px; height: 135px; width: auto; max-width: 100%;">'
    //html +=   '<h1 class="mb-3 text-white"><span class="text-primary">Amigos</span> sin Fronteras</h1>'
    html +=    '</a>'
    html +=    '<p><i class="fa fa-phone-alt mr-2"></i>'+contact.telefono+'</p>'
    html +=    '<p><i class="fa fa-envelope mr-2"></i>'+contact.correo+'</p>'
    html +=    '<p><i class="far fa-clock mr-2"></i>Lunes a Sábado de 9:00 am a 7:00 pm (CDMX)</p>'
    html +=    '<div class="d-flex justify-content-start mt-4">'
    html +=      '<a class="social" href="https://www.facebook.com/AmigosSinFronterasCYA/?locale=es_LA" target="_blank"><i class="fab fa-facebook-f"></i></a>'
    html +=      '<a class="social" href="https://www.instagram.com/amigos.sinfronteras_" target="_blank"><i class="fab fa-instagram"></i></a>'
    html +=      '<a class="social" href="https://api.whatsapp.com/send/?phone=52'+contact.whatsapp+'" target="_blank"><i class="fab fa-whatsapp"></i></a>'
    html +=    '</div>'

    document.getElementById('footer').innerHTML = html;

}

function loadWhatsapp(){
    html = '<a href="https://api.whatsapp.com/send/?phone=52'+contact.whatsapp+'" class="float" target="_blank">'
    html +=    '<i class="fab fa-whatsapp my-float"></i>'
    html += '</a>'

    document.getElementById('whatsapp').innerHTML = html;
}

function loadValorCambio(){
    let html = '<div class="d-flex align-items-center justify-content-end">';
    
    // Botón de tipo de cambio (solo visible en pantallas grandes)
    html += '<a class="btn btn-primary d-none d-lg-block mr-3"><i class="far fa-money-bill-alt mr-2"></i> '+valorCambio +' MXN</a>';
    
    html += '</div>';

    document.getElementById('cambio').innerHTML = html;
}

function loadMenu(){

    html =  '<img src="images/logo-amigos-sin-fronteras.png" class="d-inline-block align-text-top navbar-logo-img" alt="Amigos sin Fronteras" style="object-fit: contain;">'

    const logoEl = document.getElementById('logo');
    if (logoEl) logoEl.innerHTML = html;

    const logoMobileEl = document.getElementById('logo-mobile');
    if (logoMobileEl) logoMobileEl.innerHTML = html;

    if(internacionales != null && internacionales.length > 0){
        let container = document.getElementById('internacionales');
        if (container) {
            container.className = ''; // Remove dropdown classes
            container.innerHTML = '<a href="viajes-internacionales.html?destino=Todos" class="nav-item nav-link">Viajes Internacionales</a>';
        }
    }

    if(mostrarNacionales){
        html = '<a href="viajes-nacionales.html" class="nav-item nav-link">Viajes Nacionales</a>'

        document.getElementById('nacionales').innerHTML = html;

    }

    if(otrosDestinos != null && otrosDestinos.length > 0){
        html =  '<a href="#" class="nav-link dropdown-toggle" data-toggle="dropdown">Viajes Imperdibles</a>'
        html += '<div class="dropdown-menu rounded-0 m-0">'
        for (let index = 0; index < otrosDestinos.length; index++) {
            const element = otrosDestinos[index];
            html += '<a href="mas-destinos.html?destino='+element.ruta+'" class="dropdown-item">'+element.titulo+'</a>'
        }
        html += '</div>'

        document.getElementById('mas-destinos').innerHTML = html;
    }


}


