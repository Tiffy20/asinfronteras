
window.addEventListener('load', ()=>{
    const queryString = window.location.search;
    const urlParams = new URLSearchParams(queryString);
    const id = urlParams.get('tour');
    
    let srcUrl = "https://iframe.nefertaritravel.com.mx/";
    if (id) {
        srcUrl = "https://iframe.nefertaritravel.com.mx/viaje/" + id + "/";
    }

    const html = '<iframe src="' + srcUrl + '" width="100%" height="900px" frameborder="0" allowfullscreen="allowfullscreen" style="border: none; width: 100%; height: 900px;" loading="lazy"></iframe>';

    document.getElementById('iframe').innerHTML = html;
});



