    (() => {
        const spotlight = document.getElementById('homeSpotlight');
        if (!spotlight) return;

        const track = document.getElementById('homeSpotlightTrack');
        const slides = Array.from(spotlight.querySelectorAll('.home-spotlight__slide'));
        const dots = Array.from(spotlight.querySelectorAll('.home-spotlight__dot'));
        const title = document.getElementById('homeSpotlightTitle');
        const prev = spotlight.querySelector('[data-spotlight-dir="prev"]');
        const next = spotlight.querySelector('[data-spotlight-dir="next"]');
        const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        let current = 0;
        let timer = null;
        let touchStartX = 0;
        let touchDeltaX = 0;

        if (!track || !slides.length) return;

        function render(index) {
            current = (index + slides.length) % slides.length;
            track.style.transform = `translate3d(-${current * 100}%, 0, 0)`;

            slides.forEach((slide, slideIndex) => {
                slide.classList.toggle('is-active', slideIndex === current);
                slide.setAttribute('aria-hidden', slideIndex === current ? 'false' : 'true');
            });

            dots.forEach((dot, dotIndex) => {
                dot.classList.toggle('is-active', dotIndex === current);
                dot.setAttribute('aria-current', dotIndex === current ? 'true' : 'false');
            });

            if (title) title.textContent = slides[current]?.dataset.title || '';
        }

        function startAutoPlay() {
            if (reduceMotion) return;
            stopAutoPlay();
            timer = window.setInterval(() => render(current + 1), 3000);
        }

        function stopAutoPlay() {
            if (!timer) return;
            window.clearInterval(timer);
            timer = null;
        }

        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                render(Number(dot.dataset.spotlightTo || 0));
                startAutoPlay();
            });
        });

        prev?.addEventListener('click', () => {
            render(current - 1);
            startAutoPlay();
        });

        next?.addEventListener('click', () => {
            render(current + 1);
            startAutoPlay();
        });

        track.addEventListener('touchstart', (event) => {
            touchStartX = event.touches[0]?.clientX || 0;
            touchDeltaX = 0;
            stopAutoPlay();
        }, { passive: true });

        track.addEventListener('touchmove', (event) => {
            touchDeltaX = (event.touches[0]?.clientX || 0) - touchStartX;
        }, { passive: true });

        track.addEventListener('touchend', () => {
            if (Math.abs(touchDeltaX) > 60) {
                render(current + (touchDeltaX < 0 ? 1 : -1));
            }
            startAutoPlay();
        });

        render(0);
        startAutoPlay();
    })();
