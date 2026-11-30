<?php
$popularPickDefinitions = [
    [
        'name' => 'Basic Bath & Blowdry',
        'category' => 'A La Carte Services (Size-Dependent)',
        'badge' => 'Popular',
        'theme' => 'blue',
        'icon' => 'bath',
        'starts_from' => true,
    ],
    [
        'name' => 'Basic Groom',
        'category' => 'Basic Groom',
        'badge' => 'Best value',
        'theme' => 'yellow',
        'icon' => 'smile',
        'starts_from' => true,
        'package' => true,
    ],
    [
        'name' => 'Premium Groom',
        'category' => 'Premium Groom',
        'badge' => 'Full pamper',
        'theme' => 'coral',
        'icon' => 'star',
        'starts_from' => true,
        'package' => true,
    ],
    [
        'name' => 'Nail Clipping',
        'category' => 'A La Carte Services (Flat Rate)',
        'badge' => 'Quick add-on',
        'theme' => 'mint',
        'icon' => 'sparkle',
        'starts_from' => false,
    ],
];

$popularPicks = [];
foreach ($popularPickDefinitions as $definition) {
    $matchingServices = array_values(array_filter(
        $groomingServices,
        static function (array $service) use ($definition): bool {
            if (
                (string) $service['species'] !== 'Dog'
                || (string) $service['category'] !== $definition['category']
            ) {
                return false;
            }

            return !empty($definition['package'])
                || (string) $service['service_name'] === $definition['name'];
        }
    ));

    if (!$matchingServices) {
        continue;
    }

    $prices = [];
    $durations = [];
    foreach ($matchingServices as $service) {
        if ($service['price'] !== null && is_numeric($service['price'])) {
            $prices[] = (float) $service['price'];
        }
        if ((int) $service['duration'] > 0) {
            $durations[] = (int) $service['duration'];
        }
    }

    $definition['price_text'] = $prices
        ? (!empty($definition['starts_from']) ? 'from ' : '')
            . '₱' . number_format(min($prices), min($prices) === floor(min($prices)) ? 0 : 2)
        : 'Price not listed';
    $definition['duration_text'] = $durations
        ? (min($durations) === max($durations)
            ? min($durations) . ' min'
            : min($durations) . '–' . max($durations) . ' min')
        : 'Duration not listed';
    $popularPicks[] = $definition;
}
?>
<section class="popular-picks section-padding" id="popular-picks">
    <span class="popular-picks-anchor" id="about" aria-hidden="true"></span>
    <div class="container">
        <div class="popular-picks-heading">
            <span class="popular-picks-eyebrow">Popular Picks</span>
            <h2>Treats for <span>their coat</span></h2>
        </div>
        <?php if ($popularPicks): ?>
            <div class="popular-picks-grid">
                <?php foreach ($popularPicks as $pick): ?>
                    <article class="popular-pick-card">
                        <div class="popular-pick-visual popular-pick-visual--<?= htmlspecialchars($pick['theme'], ENT_QUOTES, 'UTF-8') ?>">
                            <span class="popular-pick-badge"><?= htmlspecialchars($pick['badge'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="popular-pick-icon" aria-hidden="true">
                                <?php if ($pick['icon'] === 'bath'): ?>
                                    <svg viewBox="0 0 48 48"><path d="M10 21h28l-2 15H12l-2-15Z"/><path d="M15 21v-6a5 5 0 0 1 10 0v6M8 21h32M15 36l-2 4m20-4 2 4"/></svg>
                                <?php elseif ($pick['icon'] === 'smile'): ?>
                                    <svg viewBox="0 0 48 48"><circle cx="24" cy="24" r="15"/><path d="M18 28c1.5 3 3.5 4.5 6 4.5s4.5-1.5 6-4.5"/><path d="M18.5 19.5h.1m10.8 0h.1"/></svg>
                                <?php elseif ($pick['icon'] === 'star'): ?>
                                    <svg viewBox="0 0 48 48"><path d="m24 7 5.2 10.6 11.7 1.7-8.5 8.3 2 11.7L24 33.8l-10.4 5.5 2-11.7-8.5-8.3 11.7-1.7L24 7Z"/></svg>
                                <?php else: ?>
                                    <svg viewBox="0 0 48 48"><path d="m14 34 19-19m-8 0 8 8m-19 11 5-1-4-4-1 4Z"/><path d="M13 14h8m-4-4v8m17 16h7m-3.5-3.5v7"/></svg>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="popular-pick-body">
                            <h3><?= htmlspecialchars($pick['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <p class="popular-pick-duration"><?= htmlspecialchars($pick['duration_text'], ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="popular-pick-footer">
                                <p class="popular-pick-price"><?= htmlspecialchars($pick['price_text'], ENT_QUOTES, 'UTF-8') ?></p>
                                <a class="popular-pick-book" href="customer/appointments.php" aria-label="Book <?= htmlspecialchars($pick['name'], ENT_QUOTES, 'UTF-8') ?>">
                                    Book <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="popular-picks-empty" role="status">Popular services are unavailable right now.</p>
        <?php endif; ?>
    </div>
</section>
