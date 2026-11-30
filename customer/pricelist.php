<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_customer();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/grooming_price_data.php';

$pageTitle = 'Pricelist';
$activeCustomerPage = 'pricelist';
$services = [];
$servicesBySpecies = ['Dog' => [], 'Cat' => [], 'Other' => []];
$loadError = false;

try {
    $services = grooming_get_available_services($conn);
    $servicesBySpecies = grooming_group_services_by_species($services);
    $servicesBySpecies = grooming_apply_cat_catalog($servicesBySpecies);
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome customer pricelist query failed: ' . $exception->getMessage());
    $loadError = true;
}

$renderCustomerPriceTable = static function (array $services, bool $showSizeOnly = false): void {
    ?>
    <div class="prices-table-wrap">
        <table class="prices-table">
            <thead>
                <tr>
                    <th scope="col">Service</th>
                    <th scope="col">Duration</th>
                    <th scope="col">Price</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td>
                            <?php if ($showSizeOnly && $service['pet_size'] !== 'Any'): ?>
                                <?= auth_escape((string) $service['pet_size']) ?>
                            <?php else: ?>
                                <?= auth_escape((string) $service['service_name']) ?>
                                <?= $service['pet_size'] !== 'Any' ? ' (' . auth_escape((string) $service['pet_size']) . ')' : '' ?>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $service['duration'] ?> min</td>
                        <td><?= auth_escape(grooming_format_service_price($service)) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
};

require __DIR__ . '/../includes/customer_header.php';
?>
<section class="customer-page-heading">
    <span class="eyebrow">A little something for every pet</span>
    <h1>Grooming <span>Pricelist</span></h1>
    <p>Browse Pawsome's grooming categories and current service listings.</p>
</section>

<?php if ($loadError): ?>
    <p class="customer-alert" role="alert">We couldn't load the pricelist right now. Please try again later.</p>
<?php endif; ?>

<div class="prices-tabs" role="tablist" aria-label="Grooming price categories">
    <?php $tabIndex = 0; ?>
    <?php foreach ($servicesBySpecies as $species => $categories): ?>
        <?php if ($species === 'Other'): ?>
            <?php continue; ?>
        <?php endif; ?>
        <?php
        $speciesKey = strtolower($species);
        $isActive = $tabIndex === 0;
        ?>
        <button
            class="prices-tab<?= $isActive ? ' is-active' : '' ?>"
            id="<?= auth_escape($speciesKey) ?>-prices-tab"
            type="button"
            role="tab"
            aria-selected="<?= $isActive ? 'true' : 'false' ?>"
            aria-controls="<?= auth_escape($speciesKey) ?>-prices-panel"
            tabindex="<?= $isActive ? '0' : '-1' ?>"
        ><?= auth_escape($species) ?> Grooming Prices</button>
        <?php $tabIndex++; ?>
    <?php endforeach; ?>
</div>

<?php $panelIndex = 0; ?>
<?php foreach ($servicesBySpecies as $species => $categories): ?>
    <?php if ($species === 'Other'): ?>
        <?php continue; ?>
    <?php endif; ?>
    <?php
    $speciesKey = strtolower($species);
    $isActive = $panelIndex === 0;
    ?>
    <div
        class="prices-panel"
        id="<?= auth_escape($speciesKey) ?>-prices-panel"
        role="tabpanel"
        aria-labelledby="<?= auth_escape($speciesKey) ?>-prices-tab"
        tabindex="0"
        <?= $isActive ? '' : 'hidden' ?>
    >
        <?php if (!$categories && !$loadError): ?>
            <p class="prices-note" role="status">No available <?= auth_escape(strtolower($species)) ?> grooming services are listed right now.</p>
        <?php endif; ?>
        <div class="prices-panel-grid">
            <?php foreach ($categories as $categoryName => $categoryServices): ?>
                <?php
                $isFlatRate = stripos($categoryName, 'flat rate') !== false;
                $isSizeDependent = stripos($categoryName, 'size-dependent') !== false;
                $isGroomCategory = preg_match('/^(basic|premium)\s+groom$/i', (string) $categoryName) === 1;
                $categoryClass = 'prices-category-table';
                if ($isFlatRate) {
                    $categoryClass .= ' prices-category-table--flat-rate';
                } elseif ($isSizeDependent) {
                    $categoryClass .= ' prices-category-table--size-dependent';
                } elseif ($isGroomCategory) {
                    $categoryClass .= ' prices-category-table--groom';
                    $categoryClass .= stripos($categoryName, 'basic') !== false
                        ? ' prices-category-table--basic-groom'
                        : ' prices-category-table--premium-groom';
                }
                ?>
                <section class="<?= auth_escape($categoryClass) ?>" aria-label="<?= auth_escape($species . ' ' . $categoryName) ?>">
                    <h3><?= auth_escape($categoryName) ?></h3>
                    <div class="prices-category-card">
                        <?php if ($isFlatRate): ?>
                            <?php $columnSize = max(1, (int) ceil(count($categoryServices) / 2)); ?>
                            <div class="prices-flat-rate-grid">
                                <?php foreach (array_chunk($categoryServices, $columnSize) as $serviceColumn): ?>
                                    <?php $renderCustomerPriceTable($serviceColumn); ?>
                                <?php endforeach; ?>
                            </div>
                        <?php elseif ($isSizeDependent): ?>
                            <?php
                            $servicesByName = [];
                            foreach ($categoryServices as $service) {
                                $servicesByName[(string) $service['service_name']][] = $service;
                            }
                            ?>
                            <div class="prices-size-grid">
                                <?php foreach ($servicesByName as $serviceName => $serviceGroup): ?>
                                    <section class="prices-size-card" aria-label="<?= auth_escape((string) $serviceName) ?>">
                                        <h4><?= auth_escape((string) $serviceName) ?></h4>
                                        <?php $renderCustomerPriceTable($serviceGroup, true); ?>
                                    </section>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <section class="prices-groom-size-card" aria-label="<?= auth_escape($species . ' sizes') ?>">
                                <h4><?= auth_escape($species) ?> sizes</h4>
                                <?php $renderCustomerPriceTable($categoryServices); ?>
                            </section>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
    <?php $panelIndex++; ?>
<?php endforeach; ?>

<p class="customer-muted customer-price-note">Prices and service details are read from Pawsome's available service records.</p>
<script>
    (() => {
        const tabs = Array.from(document.querySelectorAll('.customer-main [role="tab"]'));

        const activateTab = (selectedTab, focusTab = false) => {
            tabs.forEach((tab) => {
                const isSelected = tab === selectedTab;
                tab.setAttribute('aria-selected', String(isSelected));
                tab.tabIndex = isSelected ? 0 : -1;
                tab.classList.toggle('is-active', isSelected);
                document.getElementById(tab.getAttribute('aria-controls')).hidden = !isSelected;
            });

            if (focusTab) {
                selectedTab.focus();
            }
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => activateTab(tab));
            tab.addEventListener('keydown', (event) => {
                let nextIndex;

                if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
                    nextIndex = (index + 1) % tabs.length;
                } else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
                    nextIndex = (index - 1 + tabs.length) % tabs.length;
                } else if (event.key === 'Home') {
                    nextIndex = 0;
                } else if (event.key === 'End') {
                    nextIndex = tabs.length - 1;
                }

                if (nextIndex !== undefined) {
                    event.preventDefault();
                    activateTab(tabs[nextIndex], true);
                }
            });
        });
    })();
</script>
<?php require __DIR__ . '/../includes/customer_footer.php'; ?>
