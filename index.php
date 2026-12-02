<?php
$currentYear = date('Y');
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/grooming_price_data.php';

$priceLoadError = false;
try {
    $groomingServices = grooming_get_available_services($conn);
    $groomingServicesBySpecies = grooming_group_services_by_species($groomingServices);
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome public pricelist query failed: ' . $exception->getMessage());
    $groomingServices = [];
    $groomingServicesBySpecies = ['Dog' => [], 'Cat' => [], 'Other' => []];
    $priceLoadError = true;
}

$priceServiceNames = [];
foreach ($groomingServices as $service) {
    if (!in_array((string) $service['species'], ['Dog', 'Cat'], true)) {
        continue;
    }

    $serviceCategory = (string) $service['category'];
    $serviceName = in_array($serviceCategory, ['Basic Groom', 'Premium Groom'], true)
        ? $serviceCategory
        : (string) $service['service_name'];
    if ($serviceName !== '') {
        $priceServiceNames[$serviceName] = $serviceName;
    }
}
$priceServiceNames = array_values($priceServiceNames);
sort($priceServiceNames, SORT_NATURAL | SORT_FLAG_CASE);

$selectedPriceService = $_GET['service'] ?? 'all';
if (
    !is_string($selectedPriceService)
    || ($selectedPriceService !== 'all' && !in_array($selectedPriceService, $priceServiceNames, true))
) {
    $selectedPriceService = 'all';
}

$serviceSearchQuery = $_GET['query'] ?? '';
if (!is_string($serviceSearchQuery)) {
    $serviceSearchQuery = '';
}
$serviceSearchQuery = trim($serviceSearchQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pawsome makes it easy to book your pet's grooming appointments and keep their care records in one friendly place.">
    <meta name="theme-color" content="#fbf8ff">
    <title>Pawsome | A little extra love for your pet</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/booking.css">
    <link rel="stylesheet" href="assets/css/prices.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/prices.css') ?>">
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="index.php" aria-label="Pawsome home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 40 40" focusable="false">
                        <path d="M20 31.3c-1.6 0-3.1-1.1-5.4-1.1-2.1 0-3.6 1-5.3.2-2.4-1.2-2.1-4.7.6-7.5 2.4-2.5 6-4.4 10.1-4.4s7.7 1.9 10.1 4.4c2.7 2.8 3 6.3.6 7.5-1.7.8-3.2-.2-5.3-.2-2.3 0-3.8 1.1-5.4 1.1Z" fill="currentColor"/>
                        <ellipse cx="9.8" cy="15.3" rx="3.3" ry="4.3" transform="rotate(-27 9.8 15.3)" fill="currentColor"/>
                        <ellipse cx="17.1" cy="10.6" rx="3.2" ry="4.2" transform="rotate(-10 17.1 10.6)" fill="currentColor"/>
                        <ellipse cx="24.9" cy="10.6" rx="3.2" ry="4.2" transform="rotate(10 24.9 10.6)" fill="currentColor"/>
                        <ellipse cx="32.2" cy="15.3" rx="3.3" ry="4.3" transform="rotate(27 32.2 15.3)" fill="currentColor"/>
                    </svg>
                </span>
                <span class="brand-name">Paw<span>some</span></span>
            </a>

            <nav class="main-nav" aria-label="Main navigation">
                <a class="nav-link active" href="index.php#home" aria-current="page" data-nav-target="home">Home</a>
                <a class="nav-link" href="#services" data-nav-target="services">About Us</a>
                <a class="nav-link" href="#popular-picks" data-nav-target="popular-picks">Services</a>
                <a class="nav-link" href="#booking" data-nav-target="booking">Booking</a>
                <a class="nav-link" href="#prices" data-nav-target="prices">Prices</a>
                <a class="nav-link nav-login" href="customer/login.php">Log In</a>
                <a class="button button-small button-primary nav-register" href="customer/register.php">Register</a>
                <span class="nav-indicator" aria-hidden="true"></span>
            </nav>
        </div>
    </header>

    <main id="main-content">
        <section class="hero section-shell" id="home">
            <div class="container hero-container">
                <form class="hero-search" id="service-search-form" method="get" action="index.php#prices" role="search">
                    <div class="hero-search-field">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
                        <label class="sr-only" for="service-search-input">Search grooming services</label>
                        <input id="service-search-input" type="search" name="query" value="<?= htmlspecialchars($serviceSearchQuery, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search for pet grooming services..." autocomplete="off">
                    </div>
                    <label class="sr-only" for="price-service">Pricelist service</label>
                    <select class="hero-search-category" id="price-service" name="service">
                        <option value="all"<?= $selectedPriceService === 'all' ? ' selected' : '' ?>>All Services</option>
                        <?php foreach ($priceServiceNames as $serviceName): ?>
                            <option value="<?= htmlspecialchars($serviceName, ENT_QUOTES, 'UTF-8') ?>"<?= $selectedPriceService === $serviceName ? ' selected' : '' ?>>
                                <?= htmlspecialchars($serviceName, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="hero-search-submit" type="submit" aria-label="Search services">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
                    </button>
                </form>

                <span class="hero-handling-badge" aria-hidden="true">Gentle<br>handling</span>
                <span class="hero-heart-chip" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M20.8 8.8c0 5.1-8.8 10-8.8 10s-8.8-4.9-8.8-10A4.8 4.8 0 0 1 12 6.1a4.8 4.8 0 0 1 8.8 2.7Z"/></svg>
                </span>
                <span class="hero-paw-print hero-paw-print-one" aria-hidden="true">
                    <svg viewBox="0 0 32 32"><ellipse cx="9" cy="8" rx="3" ry="4"/><ellipse cx="16" cy="6" rx="3" ry="4"/><ellipse cx="23" cy="8" rx="3" ry="4"/><ellipse cx="27" cy="14" rx="2.5" ry="3.5"/><path d="M16 13c-4.7 0-9 4.1-9 8.2 0 3 2.4 4.8 5.2 3.2 2.2-1.3 5.4-1.3 7.6 0 2.8 1.6 5.2-.2 5.2-3.2 0-4.1-4.3-8.2-9-8.2Z"/></svg>
                </span>
                <span class="hero-paw-print hero-paw-print-two" aria-hidden="true">
                    <svg viewBox="0 0 32 32"><ellipse cx="9" cy="8" rx="3" ry="4"/><ellipse cx="16" cy="6" rx="3" ry="4"/><ellipse cx="23" cy="8" rx="3" ry="4"/><ellipse cx="27" cy="14" rx="2.5" ry="3.5"/><path d="M16 13c-4.7 0-9 4.1-9 8.2 0 3 2.4 4.8 5.2 3.2 2.2-1.3 5.4-1.3 7.6 0 2.8 1.6 5.2-.2 5.2-3.2 0-4.1-4.3-8.2-9-8.2Z"/></svg>
                </span>
                <span class="hero-paw-print hero-paw-print-three" aria-hidden="true">
                    <svg viewBox="0 0 32 32"><ellipse cx="9" cy="8" rx="3" ry="4"/><ellipse cx="16" cy="6" rx="3" ry="4"/><ellipse cx="23" cy="8" rx="3" ry="4"/><ellipse cx="27" cy="14" rx="2.5" ry="3.5"/><path d="M16 13c-4.7 0-9 4.1-9 8.2 0 3 2.4 4.8 5.2 3.2 2.2-1.3 5.4-1.3 7.6 0 2.8 1.6 5.2-.2 5.2-3.2 0-4.1-4.3-8.2-9-8.2Z"/></svg>
                </span>
                <span class="hero-paw-print hero-paw-print-four" aria-hidden="true">
                    <svg viewBox="0 0 32 32"><ellipse cx="9" cy="8" rx="3" ry="4"/><ellipse cx="16" cy="6" rx="3" ry="4"/><ellipse cx="23" cy="8" rx="3" ry="4"/><ellipse cx="27" cy="14" rx="2.5" ry="3.5"/><path d="M16 13c-4.7 0-9 4.1-9 8.2 0 3 2.4 4.8 5.2 3.2 2.2-1.3 5.4-1.3 7.6 0 2.8 1.6 5.2-.2 5.2-3.2 0-4.1-4.3-8.2-9-8.2Z"/></svg>
                </span>
                <div class="hero-grid">
                    <figure class="hero-pet hero-pet-cat">
                        <img src="assets/images/cat-happy.png" alt="A friendly black-and-white cat resting its paws on a ledge">
                        <figcaption>Cat-friendly care</figcaption>
                        <span class="hero-pet-ribbon">Tails wagging!</span>
                    </figure>

                    <div class="hero-copy">
                        <span class="eyebrow"><span class="eyebrow-dot"></span> A happier grooming day starts here</span>
                        <h1>Fresh coats.<br><span>Happy hearts.</span></h1>
                        <p class="hero-description">A little less planning for you, a lot more pampering for them. Find thoughtful grooming care for every kind of coat.</p>
                        <div class="hero-actions">
                            <a class="button button-primary" href="customer/appointments.php">Book an Appointment <span aria-hidden="true">→</span></a>
                            <a class="text-link" href="#services">Explore services <span aria-hidden="true">↓</span></a>
                        </div>
                    </div>

                    <figure class="hero-pet hero-pet-dog">
                        <img src="assets/images/dog-happy.png" alt="A gentle golden retriever enjoying a sunny day">
                        <figcaption>Good-dog grooming</figcaption>
                        <span class="hero-rating">
                            <span class="hero-rating-stars" aria-label="5 stars">★★★★★</span>
                            <span>Pet-parent approved</span>
                        </span>
                    </figure>
                </div>
            </div>
            <div class="hero-ticker" aria-hidden="true">
                <div class="hero-ticker-track">
                    <span>Brush</span><span class="hero-ticker-paw"></span>
                    <span>Trim</span><span class="hero-ticker-paw"></span>
                    <span>Nails</span><span class="hero-ticker-paw"></span>
                    <span>Ears</span><span class="hero-ticker-paw"></span>
                    <span>Teeth</span><span class="hero-ticker-paw"></span>
                    <span>Bath</span><span class="hero-ticker-paw"></span>
                    <span>Brush</span><span class="hero-ticker-paw"></span>
                    <span>Trim</span><span class="hero-ticker-paw"></span>
                    <span>Nails</span><span class="hero-ticker-paw"></span>
                    <span>Ears</span><span class="hero-ticker-paw"></span>
                    <span>Teeth</span><span class="hero-ticker-paw"></span>
                    <span>Bath</span>
                </div>
            </div>
        </section>

        <section class="services section-padding" id="services">
            <div class="container">
                <div class="section-heading">
                    <span class="eyebrow">A little something for every pet</span>
                    <h2>Care that fits <span>their style</span></h2>
                    <p>From a quick freshen-up to a full fluff-and-polish, choose the care that feels right for your best friend.</p>
                </div>
                <div class="service-grid">
                    <article class="service-card" data-category="bath">
                        <div class="service-icon icon-lilac" aria-hidden="true">
                            <svg viewBox="0 0 48 48"><path d="M15 10h18l-2 7H17l-2-7Z"/><path d="M12 21h24l-3 19H15l-3-19Z"/><path d="M20 26v8m8-8v8"/><path d="M10 15h28"/></svg>
                        </div>
                        <h3>Basic Bath</h3>
                        <p>A warm bath, gentle shampoo, and a fluffy towel-dry for a fresh, happy coat.</p>
                        <span class="service-detail">A lovely little refresh</span>
                    </article>
                    <article class="service-card" data-category="full">
                        <div class="service-icon icon-peach" aria-hidden="true">
                            <svg viewBox="0 0 48 48"><path d="M14 12c-3 3-4 8-3 13 1 8 6 13 13 13s12-5 13-13c1-5 0-10-3-13"/><path d="M16 12c2 4 5 6 8 6s6-2 8-6"/><path d="M18 28h.1m11.8 0h.1M21 33c2 2 4 2 6 0"/><path d="M19 11c1-3 3-4 5-4s4 1 5 4"/></svg>
                        </div>
                        <h3>Full Grooming</h3>
                        <p>Bath, brush, tidy-up, and all the finishing touches for head-to-paw care.</p>
                        <span class="service-detail">Our feel-good full treatment</span>
                    </article>
                    <article class="service-card" data-category="haircut">
                        <div class="service-icon icon-yellow" aria-hidden="true">
                            <svg viewBox="0 0 48 48"><path d="M17 11c0 8-4 12-8 17l7 7c5-4 9-8 17-8"/><path d="m18 31 13-13m-8 16 13-13"/><circle cx="13" cy="17" r="4"/><circle cx="34" cy="38" r="4"/></svg>
                        </div>
                        <h3>Haircut &amp; Styling</h3>
                        <p>A neat, comfortable trim shaped around your pet's coat and personality.</p>
                        <span class="service-detail">Their coat, their kind of cute</span>
                    </article>
                    <article class="service-card" data-category="nails">
                        <div class="service-icon icon-mint" aria-hidden="true">
                            <svg viewBox="0 0 48 48"><path d="m12 35 20-20 5 5-20 20-5-5Z"/><path d="m28 18 5 5"/><path d="m13 34-3 7 7-3"/><path d="M13 14h10m-5-5v10"/><path d="M33 31h7m-3.5-3.5v7"/></svg>
                        </div>
                        <h3>Nail Trimming</h3>
                        <p>A careful clip to help keep those little paws comfy, tidy, and ready to roam.</p>
                        <span class="service-detail">Small detail, big comfort</span>
                    </article>
                </div>
                <p class="service-search-empty" id="service-search-empty" role="status" hidden>No matching services found. Try another search.</p>
                <p class="service-note">Our listed services are examples. Details and availability can be confirmed when booking.</p>
            </div>
        </section>

        <?php require __DIR__ . '/includes/popular-picks.php'; ?>
        <?php require __DIR__ . '/includes/booking.php'; ?>
        <?php require __DIR__ . '/includes/prices.php'; ?>

        <section class="benefits section-padding">
            <div class="container">
                <div class="section-heading">
                    <span class="eyebrow">Made for you and your best friend</span>
                    <h2>One happy place for <span>pet care</span></h2>
                </div>
                <div class="benefit-grid">
                    <article class="benefit-item">
                        <div class="benefit-icon" aria-hidden="true">
                            <svg viewBox="0 0 48 48"><rect x="10" y="13" width="28" height="27" rx="5"/><path d="M16 9v8m16-8v8M10 21h28m-21 7 4 4 8-8"/></svg>
                        </div>
                        <h3>Convenient booking</h3>
                        <p>Request a grooming appointment without the back-and-forth.</p>
                    </article>
                    <article class="benefit-item">
                        <div class="benefit-icon" aria-hidden="true">
                            <svg viewBox="0 0 48 48"><path d="M15 9h18a3 3 0 0 1 3 3v27H12V12a3 3 0 0 1 3-3Z"/><path d="M18 9V7h12v2m-11 9h10m-10 6h12m-12 6h8"/></svg>
                        </div>
                        <h3>Organized pet records</h3>
                        <p>Keep the important details of your pet's grooming care together.</p>
                    </article>
                    <article class="benefit-item">
                        <div class="benefit-icon" aria-hidden="true">
                            <svg viewBox="0 0 48 48"><circle cx="24" cy="25" r="15"/><path d="M24 16v10l7 4M18 7h12"/></svg>
                        </div>
                        <h3>Easy appointment tracking</h3>
                        <p>Check in on your appointment details and keep plans clear.</p>
                    </article>
                    <article class="benefit-item">
                        <div class="benefit-icon" aria-hidden="true">
                            <svg viewBox="0 0 48 48"><path d="M24 39s-15-9.4-15-21.6A8.3 8.3 0 0 1 24 11a8.3 8.3 0 0 1 15 6.4C39 29.6 24 39 24 39Z"/><path d="M15 24h5l2-4 4 9 2-5h5"/></svg>
                        </div>
                        <h3>Pet-focused care</h3>
                        <p>Thoughtful grooming that puts your pet's comfort first.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="contact-section" id="contact">
            <div class="container">
                <div class="contact-heading">
                    <span class="contact-eyebrow">Visit the shop</span>
                    <h2>Come say <span>hello</span></h2>
                </div>
                <div class="contact-grid">
                    <article class="contact-card contact-card--blue">
                        <span class="contact-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><path d="M19 10.1c0 5-7 10.4-7 10.4S5 15.1 5 10.1a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.2"/></svg>
                        </span>
                        <div class="contact-copy">
                            <h3>Find us</h3>
                            <address>108 Dumaguete Road, Diliman, Quezon City</address>
                        </div>
                    </article>
                    <article class="contact-card contact-card--yellow">
                        <span class="contact-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3.5 2"/></svg>
                        </span>
                        <div class="contact-copy">
                            <h3>Opening hours</h3>
                            <p>Monday - Saturday:<br>9:00 AM - 5:00 PM</p>
                        </div>
                    </article>
                    <article class="contact-card contact-card--mint">
                        <span class="contact-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24"><rect x="4.5" y="6" width="15" height="12" rx="1"/><path d="m5 7 7 6 7-6"/></svg>
                        </span>
                        <div class="contact-copy">
                            <h3>For Inquiries</h3>
                            <a href="tel:+639266836736">Phone: 0926 683 6736</a>
                            <a href="mailto:pawsomecare@gmail.com">Email: pawsomecare@gmail.com</a>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="cta-section" aria-labelledby="goodbye-title">
            <div class="container">
                <div class="cta-card">
                    <span class="cta-paw cta-paw--blue cta-paw--top-left" aria-hidden="true">
                        <svg viewBox="0 0 32 32"><ellipse cx="7" cy="8" rx="3" ry="4"/><ellipse cx="14" cy="5" rx="3" ry="4"/><ellipse cx="21" cy="7" rx="3" ry="4"/><ellipse cx="27" cy="12" rx="2.5" ry="3.5"/><path d="M16 13c-4.7 0-9 4.1-9 8.2 0 3 2.4 4.8 5.2 3.2 2.2-1.3 5.4-1.3 7.6 0 2.8 1.6 5.2-.2 5.2-3.2 0-4.1-4.3-8.2-9-8.2Z"/></svg>
                    </span>
                    <span class="cta-paw cta-paw--mint cta-paw--top-right" aria-hidden="true">
                        <svg viewBox="0 0 32 32"><ellipse cx="7" cy="8" rx="3" ry="4"/><ellipse cx="14" cy="5" rx="3" ry="4"/><ellipse cx="21" cy="7" rx="3" ry="4"/><ellipse cx="27" cy="12" rx="2.5" ry="3.5"/><path d="M16 13c-4.7 0-9 4.1-9 8.2 0 3 2.4 4.8 5.2 3.2 2.2-1.3 5.4-1.3 7.6 0 2.8 1.6 5.2-.2 5.2-3.2 0-4.1-4.3-8.2-9-8.2Z"/></svg>
                    </span>
                    <span class="cta-paw cta-paw--yellow cta-paw--bottom-left" aria-hidden="true">
                        <svg viewBox="0 0 32 32"><ellipse cx="7" cy="8" rx="3" ry="4"/><ellipse cx="14" cy="5" rx="3" ry="4"/><ellipse cx="21" cy="7" rx="3" ry="4"/><ellipse cx="27" cy="12" rx="2.5" ry="3.5"/><path d="M16 13c-4.7 0-9 4.1-9 8.2 0 3 2.4 4.8 5.2 3.2 2.2-1.3 5.4-1.3 7.6 0 2.8 1.6 5.2-.2 5.2-3.2 0-4.1-4.3-8.2-9-8.2Z"/></svg>
                    </span>
                    <span class="cta-paw cta-paw--yellow cta-paw--bottom-right" aria-hidden="true">
                        <svg viewBox="0 0 32 32"><ellipse cx="7" cy="8" rx="3" ry="4"/><ellipse cx="14" cy="5" rx="3" ry="4"/><ellipse cx="21" cy="7" rx="3" ry="4"/><ellipse cx="27" cy="12" rx="2.5" ry="3.5"/><path d="M16 13c-4.7 0-9 4.1-9 8.2 0 3 2.4 4.8 5.2 3.2 2.2-1.3 5.4-1.3 7.6 0 2.8 1.6 5.2-.2 5.2-3.2 0-4.1-4.3-8.2-9-8.2Z"/></svg>
                    </span>
                    <div class="cta-copy">
                        <span class="contact-eyebrow">See you soon</span>
                        <h2 id="goodbye-title">Thanks for <span>stopping<br>by!</span></h2>
                        <p>Every pet gets patient hands, gentle care, and a little extra love.<br>We can't wait to meet yours.</p>
                        <div class="cta-actions">
                            <a class="button button-accent" href="customer/register.php">Join Pawsome <span aria-hidden="true">→</span></a>
                            <a class="cta-login-link" href="customer/login.php">Already have an account? Log in</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer-main">
            <div class="footer-brand-block">
                <a class="brand footer-brand" href="index.php" aria-label="Pawsome home">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 40 40" focusable="false">
                            <path d="M20 31.3c-1.6 0-3.1-1.1-5.4-1.1-2.1 0-3.6 1-5.3.2-2.4-1.2-2.1-4.7.6-7.5 2.4-2.5 6-4.4 10.1-4.4s7.7 1.9 10.1 4.4c2.7 2.8 3 6.3.6 7.5-1.7.8-3.2-.2-5.3-.2-2.3 0-3.8 1.1-5.4 1.1Z" fill="currentColor"/>
                            <ellipse cx="9.8" cy="15.3" rx="3.3" ry="4.3" transform="rotate(-27 9.8 15.3)" fill="currentColor"/>
                            <ellipse cx="17.1" cy="10.6" rx="3.2" ry="4.2" transform="rotate(-10 17.1 10.6)" fill="currentColor"/>
                            <ellipse cx="24.9" cy="10.6" rx="3.2" ry="4.2" transform="rotate(10 24.9 10.6)" fill="currentColor"/>
                            <ellipse cx="32.2" cy="15.3" rx="3.3" ry="4.3" transform="rotate(27 32.2 15.3)" fill="currentColor"/>
                        </svg>
                    </span>
                    <span class="brand-name">Paw<span>some</span></span>
                </a>
                <p>A little extra love for your pet, and a little more ease for you.</p>
            </div>
            <div class="footer-links">
                <h2>Explore</h2>
                <a href="index.php#home">Home</a>
                <a href="#services">About Us</a>
                <a href="#popular-picks">Services</a>
                <a href="#prices">Prices</a>
            </div>
            <div class="footer-links">
                <h2>Your Pawsome</h2>
                <a href="customer/login.php">Log In</a>
                <a href="customer/register.php">Register</a>
                <a href="#booking">Booking</a>
            </div>
        </div>
        <div class="container footer-bottom">
            <p>&copy; <?= htmlspecialchars($currentYear, ENT_QUOTES, 'UTF-8') ?> Pawsome. Made with care for pets and their people.</p>
            <span class="footer-paw" aria-hidden="true">♥</span>
        </div>
    </footer>
    <script>
        const mainNav = document.querySelector('.main-nav');
        if (mainNav) {
            const navItems = Array.from(mainNav.querySelectorAll('.nav-link, .nav-register'));
            const navIndicator = mainNav.querySelector('.nav-indicator');

            const setActiveNavItem = (activeItem) => {
                if (!activeItem) {
                    return;
                }

                navItems.forEach((item) => {
                    const isActive = item === activeItem;
                    item.classList.toggle('active', isActive);
                    if (isActive) {
                        item.setAttribute('aria-current', item.dataset.navTarget && item.dataset.navTarget !== 'home' ? 'location' : 'page');
                    } else {
                        item.removeAttribute('aria-current');
                    }
                });

                const navBounds = mainNav.getBoundingClientRect();
                const itemBounds = activeItem.getBoundingClientRect();
                navIndicator.style.width = `${itemBounds.width}px`;
                navIndicator.style.transform = `translate(${itemBounds.left - navBounds.left}px, ${itemBounds.bottom - navBounds.top - 6}px)`;
            };

            const navItemForTarget = (target) => navItems.find((item) => item.dataset.navTarget === target)
                || (target === 'about' ? navItems.find((item) => item.dataset.navTarget === 'popular-picks') : null);
            const activeFromHash = navItemForTarget(window.location.hash.slice(1));
            const homeNavItem = navItemForTarget('home');
            let activeNavItem = activeFromHash || homeNavItem;

            setActiveNavItem(activeNavItem);
            navItems.forEach((item) => {
                item.addEventListener('click', () => {
                    activeNavItem = item;
                    setActiveNavItem(activeNavItem);
                });
            });

            window.addEventListener('hashchange', () => {
                const hashNavItem = navItemForTarget(window.location.hash.slice(1));
                if (hashNavItem) {
                    activeNavItem = hashNavItem;
                    setActiveNavItem(activeNavItem);
                }
            });

            const navSections = navItems
                .map((item) => ({
                    item,
                    section: item.dataset.navTarget ? document.getElementById(item.dataset.navTarget) : null,
                }))
                .filter(({ section }) => section);
            const updateActiveNavFromScroll = () => {
                const activationPoint = window.scrollY + Math.min(window.innerHeight * .35, 260);
                navSections.forEach(({ item, section }) => {
                    if (section.getBoundingClientRect().top + window.scrollY <= activationPoint) {
                        activeNavItem = item;
                    }
                });
                setActiveNavItem(activeNavItem);
            };
            let scrollUpdatePending = false;
            window.addEventListener('scroll', () => {
                if (!scrollUpdatePending) {
                    scrollUpdatePending = true;
                    window.requestAnimationFrame(() => {
                        scrollUpdatePending = false;
                        updateActiveNavFromScroll();
                    });
                }
            }, { passive: true });
            window.addEventListener('resize', () => {
                setActiveNavItem(activeNavItem);
                updateActiveNavFromScroll();
            });
        }

        const serviceSearchForm = document.querySelector('#service-search-form');
        const serviceSearchInput = document.querySelector('#service-search-input');
        const priceServiceSelect = document.querySelector('#price-service');
        const serviceCards = document.querySelectorAll('.service-card');
        const serviceSearchEmpty = document.querySelector('#service-search-empty');

        const applyServiceSearch = (query) => {
            let visibleCount = 0;

            serviceCards.forEach((card) => {
                const matchesQuery = card.textContent.toLowerCase().includes(query);
                card.hidden = !matchesQuery;
                visibleCount += card.hidden ? 0 : 1;
            });

            serviceSearchEmpty.hidden = visibleCount > 0;
        };

        const initialQuery = serviceSearchInput.value.trim().toLowerCase();
        if (initialQuery !== '') {
            applyServiceSearch(initialQuery);
        }

        serviceSearchForm.addEventListener('submit', () => {
            const query = serviceSearchInput.value.trim();
            serviceSearchForm.action = query !== '' && priceServiceSelect.value === 'all'
                ? 'index.php#services'
                : 'index.php#prices';
        });
    </script>
</body>
</html>
