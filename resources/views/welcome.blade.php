<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Nadine Apartment Rentals | Find a place that feels like home</title>
    <meta name="description"
        content="Comfortable rooms and apartments for rent at Nadine Apartment Rentals. See the building and send us an inquiry.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="image" href="{{ asset('images/nadine/building-corner.jpg') }}">
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/css/loading-overlay.css', 'resources/css/theme.css', 'resources/js/landing.js'])
</head>

<body class="n">
    @include('components.flash-alerts')
    @include('components.loading-screen')

    <header class="n-header">
        <div class="n-wrap n-header-row">
            <a class="n-brand" href="#home">
                <img class="n-brand-logo" src="{{ asset('nadine-logo.svg') }}" alt="Nadine Apartment Rentals">
            </a>

            <nav class="n-nav" id="n-nav" aria-label="Main">
                <a href="#apartments">The building</a>
                <a href="#services">Who it’s for</a>
                <a href="#location">Location</a>
                <a href="#inquiry">Contact</a>
                <a class="n-nav-extra" href="{{ route('login') }}">Login</a>
            </nav>

            <div class="n-header-actions">
                <button class="n-icon-btn" type="button" data-theme-toggle aria-pressed="false"
                    aria-label="Switch to dark mode">
                    <svg class="n-ico-moon" viewBox="0 0 24 24" width="20" height="20" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" />
                    </svg>
                    <svg class="n-ico-sun" viewBox="0 0 24 24" width="20" height="20" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path
                            d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
                    </svg>
                </button>
                <a class="n-btn n-btn-line n-hide-sm" href="{{ route('login') }}">Login</a>
                <a class="n-btn n-btn-solid n-hide-sm" href="#inquiry">Send an inquiry</a>
                <button class="n-icon-btn n-menu-btn" type="button" aria-expanded="false" aria-controls="n-nav"
                    aria-label="Menu">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor"
                        stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <main>
        {{-- Hero --}}
        <section id="home" class="n-hero"
            style="--n-hero-image: url('{{ asset('images/nadine/building-corner.jpg') }}')">
            <div class="n-wrap n-hero-grid">
                <div class="n-hero-copy">
                    <h1>Find a place that feels like home.</h1>
                    <p class="n-lead">
                        Nadine Apartment Rentals has comfortable rooms and apartments in
                        {{ $business->city ?? 'your neighborhood' }}. Come and see the building, then send us your
                        questions.
                    </p>
                    <div class="n-actions">
                        <a class="n-btn n-btn-solid n-btn-lg" href="#inquiry">Send an inquiry</a>
                        <a class="n-btn n-btn-line n-btn-lg" href="#apartments">See the building</a>
                    </div>
                </div>
            </div>
            <span class="n-sign">Now accepting inquiries</span>
        </section>

        {{-- Photos --}}
        <section id="apartments" class="n-section">
            <div class="n-wrap">
                <div class="n-heading">
                    <h2>See the building before you visit</h2>
                    <p>A look at the entrance and the street side of Nadine Apartment Rentals. Tap a photo to enlarge it.
                    </p>
                </div>

                <div class="n-gallery">
                    <figure class="n-shot-fig">
                        <button class="n-shot" type="button" data-lightbox
                            data-caption="The front gate and ground-floor entrance, with the balcony above.">
                            <img src="{{ asset('images/nadine/front-gate.jpg') }}" width="640" height="1138"
                                loading="lazy"
                                alt="Black front gate of the building with the green balcony above and a for-rent sign on the fence">
                        </button>
                        <figcaption>Front gate and ground-floor entrance</figcaption>
                    </figure>

                    <figure class="n-shot-fig">
                        <button class="n-shot" type="button" data-lightbox
                            data-caption="The tiled side wall and green-trimmed fence, seen from the street.">
                            <img src="{{ asset('images/nadine/tile-wall.jpg') }}" width="640" height="1138"
                                loading="lazy"
                                alt="Side of the building with a brown patterned tile wall and a green-trimmed fence">
                        </button>
                        <figcaption>Tiled side wall from the street</figcaption>
                    </figure>

                    <div class="n-visit">
                        <h3>Come and see it in person</h3>
                        <p>Photos only show so much. Tell us when you’d like to visit and we’ll arrange a time to show
                            you around.</p>
                        <a class="n-btn n-btn-solid" href="#inquiry">Ask for a visit</a>
                    </div>
                </div>
            </div>
        </section>

        {{-- Who it's for --}}
        <section id="services" class="n-section n-section-alt">
            <div class="n-wrap">
                <div class="n-heading">
                    <h2>A home that fits your life</h2>
                    <p>Whether you’re living on your own, studying, working, or raising a family, there’s a space here
                        for you.</p>
                </div>

                <div class="n-who">
                    <div class="n-who-item">
                        <h3>Singles</h3>
                        <p>A comfortable, practical space for independent living, privacy, and everyday convenience.</p>
                    </div>
                    <div class="n-who-item">
                        <h3>Students</h3>
                        <p>A simple, comfortable place to study, rest, and focus.</p>
                    </div>
                    <div class="n-who-item">
                        <h3>Workers</h3>
                        <p>Come home to a comfortable space after a busy day, with the convenience you need.</p>
                    </div>
                    <div class="n-who-item">
                        <h3>Families</h3>
                        <p>A welcoming space where families can settle in, make memories, and call a place home.</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Location --}}
        <section id="location" class="n-section">
            <div class="n-wrap n-location">
                <div class="n-location-copy">
                    <h2>Your new home is closer than you think</h2>
                    <p>
                        We’re in {{ $business->city ?? 'your neighborhood' }}, with easy access to the places that
                        matter in everyday life.
                    </p>

                    <div class="n-points">
                        <div>
                            <h3>A convenient location</h3>
                            <p>Nearby shops, restaurants, transportation, schools, hospitals, and everyday essentials.
                            </p>
                        </div>
                        <div>
                            <h3>A place that feels like home</h3>
                            <p>A comfortable, welcoming apartment in a neighborhood you can enjoy.</p>
                        </div>
                        <div>
                            <h3>Visit us</h3>
                            <p>Explore the apartments in person and see if Nadine Apartment Rentals is your next home.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="n-map">
                    <iframe
                        src="https://www.google.com/maps?q=14.068145,120.627297&amp;hl=en&amp;z=16&amp;output=embed"
                        title="Nadine Apartment Rentals location on Google Maps" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            </div>
        </section>

        {{-- Inquiry --}}
        <section id="inquiry" class="n-section n-section-alt">
            <div class="n-wrap">
                <div class="n-inquiry row g-4 justify-content-center">
                    <div class="n-inquiry-copy col-12 text-center">
                        <h2>Tell us how we can help</h2>
                        <p class="mx-auto">Interested in a room, or have a question? Send an inquiry and we’ll get back to you.</p>

                        @if (!empty($business->phone))
                            <p class="n-contact-line mx-auto">
                                Prefer to call?
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $business->phone) }}">{{ $business->phone }}</a>
                            </p>
                        @endif
                    </div>

                    <form class="n-form col-12 col-lg-8 mx-auto" method="POST" action="{{ route('inquiries.store') }}"
                        data-inquiry-form>
                        @csrf
                        <div class="n-field n-span-2">
                            <label for="inquiry_name">Full name</label>
                            <input id="inquiry_name" name="name" type="text" maxlength="100" autocomplete="name"
                                required placeholder="Juan Dela Cruz">
                        </div>
                        <div class="n-field">
                            <label for="inquiry_email">Email address</label>
                            <input id="inquiry_email" name="email" type="email" maxlength="255" autocomplete="email"
                                required placeholder="example@gmail.com">
                        </div>
                        <div class="n-field">
                            <label for="inquiry_phone">Phone number <span>(optional)</span></label>
                            <input id="inquiry_phone" name="phone" type="tel" maxlength="30" autocomplete="tel"
                                placeholder="e.g., 0912-345-6789">
                        </div>
                        <div class="n-field n-span-2">
                            <label for="inquiry_subject">Subject <span>(optional)</span></label>
                            <input id="inquiry_subject" name="subject" type="text" maxlength="150"
                                placeholder="e.g., Question about a room">
                        </div>
                        <div class="n-field n-span-2">
                            <label for="inquiry_message">Message</label>
                            <textarea id="inquiry_message" name="message" rows="5" maxlength="5000" required
                                placeholder="Which room are you interested in, and when would you like to visit?"></textarea>
                        </div>

                        {{-- Honeypot: leave empty --}}
                        <div class="n-hp" aria-hidden="true">
                            <label for="inquiry_website">Website</label>
                            <input id="inquiry_website" name="website" type="text" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="n-span-2 d-flex justify-content-center">
                            <button class="n-btn n-btn-solid n-btn-lg" type="submit" data-inquiry-submit>Send
                                inquiry</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>

    <footer class="n-footer">
        <div class="n-wrap n-footer-row justify-content-center text-center">
            <div>
                <a class="n-brand justify-content-center" href="#home">
                    <img class="n-brand-logo" src="{{ asset('nadine-logo.svg') }}" alt="Nadine Apartment Rentals">
                </a>
                <p class="n-footer-note mx-auto">Comfortable homes, and a landlord who answers your questions.</p>
            </div>
        </div>
        <div class="n-wrap n-copy text-center">&copy; {{ date('Y') }} Nadine Apartment Rentals. All rights reserved.</div>
    </footer>

    {{-- Photo viewer --}}
    <dialog class="n-lightbox" id="n-lightbox" aria-label="Photo viewer">
        <figure>
            <img src="" alt="">
            <figcaption></figcaption>
        </figure>
        <button class="n-lightbox-close" type="button" data-close aria-label="Close photo">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6L6 18" />
            </svg>
        </button>
    </dialog>

    <script>
        (function() {
            var btn = document.querySelector('.n-menu-btn');
            var nav = document.getElementById('n-nav');
            if (btn && nav) {
                btn.addEventListener('click', function() {
                    var open = nav.classList.toggle('is-open');
                    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
                nav.addEventListener('click', function(e) {
                    if (e.target.closest('a')) {
                        nav.classList.remove('is-open');
                        btn.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            var dlg = document.getElementById('n-lightbox');
            if (dlg && typeof dlg.showModal === 'function') {
                var img = dlg.querySelector('img');
                var cap = dlg.querySelector('figcaption');
                document.querySelectorAll('[data-lightbox]').forEach(function(b) {
                    b.addEventListener('click', function() {
                        var src = b.querySelector('img');
                        img.src = src.currentSrc || src.src;
                        img.alt = src.alt;
                        cap.textContent = b.getAttribute('data-caption') || '';
                        dlg.showModal();
                    });
                });
                dlg.addEventListener('click', function(e) {
                    if (e.target === dlg || e.target.closest('[data-close]')) dlg.close();
                });
            }
        })();
    </script>
</body>

</html>