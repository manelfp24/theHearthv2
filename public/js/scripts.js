// Funciones visuales auxiliares para la navegación de la web (carruseles de la Home y botón Scroll to Top)

// Desplaza horizontalmente los carruseles de Signature Cuts y Crafted Spirits en la Home
function scrollCuts(direction, trackId) {
    const track = document.getElementById(trackId);
    if (!track) return;

    // Calculamos el ancho de una tarjeta más el gap (30px) para avanzar de 1 en 1
    const firstCard = track.querySelector('.cut-card');
    const step = firstCard ? firstCard.offsetWidth + 30 : 350;

    track.scrollBy({
        left: direction === 'left' ? -step : step,
        behavior: 'smooth',
    });
}

document.addEventListener('DOMContentLoaded', () => {

    document.querySelectorAll('.nav-arrow-btn[data-scroll-target]').forEach((btn) => {
        btn.addEventListener('click', () => {
            scrollCuts(btn.dataset.scrollDir, btn.dataset.scrollTarget);
        });
    });
    
    const scrollTopBtn = document.getElementById('scrollTopBtn');
    if (scrollTopBtn) {
        // Mostramos el botón al bajar más de 300px y lo ocultamos al volver arriba
        window.addEventListener('scroll', () => {
            scrollTopBtn.classList.toggle('show', window.scrollY > 300);
        });

        // Al pulsar el botón subimos suavemente hasta arriba del todo
        scrollTopBtn.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth',
            });
        });
    }
});