<?php

function grooming_get_available_services(mysqli $conn): array
{
    $result = $conn->query(
        "SELECT service_id, species, pet_size, category, service_name, description,
                price, price_note, duration
         FROM services
         WHERE status = 'Available' AND duration > 0
         ORDER BY species, category, service_name, pet_size, service_id"
    );
    $services = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();

    return $services;
}

function grooming_group_services_by_species(array $services): array
{
    $grouped = ['Dog' => [], 'Cat' => [], 'Other' => []];
    foreach ($services as $service) {
        $species = (string) $service['species'];
        if (!array_key_exists($species, $grouped)) {
            $grouped[$species] = [];
        }

        $category = (string) $service['category'];
        if (!array_key_exists($category, $grouped[$species])) {
            $grouped[$species][$category] = [];
        }
        $grouped[$species][$category][] = $service;
    }

    return $grouped;
}

function grooming_service_category_description(string $category): string
{
    $descriptions = [
        'A La Carte Services (Flat Rate)' => "Individual grooming services with fixed prices, regardless of your pet's size.",
        'A La Carte Services (Size-Dependent)' => "Individual grooming services with prices that vary depending on your pet's size.",
    ];

    return $descriptions[$category] ?? '';
}

function grooming_format_service_price(array $service): string
{
    if ($service['price'] === null) {
        return 'Not provided';
    }

    $price = '₱' . number_format((float) $service['price'], 2);
    $priceNote = trim((string) ($service['price_note'] ?? ''));

    return $priceNote === '' ? $price : $price . ' (' . $priceNote . ')';
}

function grooming_apply_cat_catalog(array $grouped): array
{
    $makeService = static function (string $serviceName, string $petSize, int $duration, float $price): array {
        return [
            'service_name' => $serviceName,
            'pet_size' => $petSize,
            'duration' => $duration,
            'price' => $price,
            'price_note' => '',
        ];
    };

    $catalog = [];
    if (!empty($grouped['Cat']['A La Carte Services (Flat Rate)'])) {
        $catalog['A La Carte Services (Flat Rate)'] =
            $grouped['Cat']['A La Carte Services (Flat Rate)'];
    }
    $sizeDependent = [
        'Basic Bath & Blowdry' => [
            ['Extra Large', 60, 400.00],
            ['Large', 45, 350.00],
            ['Medium', 40, 300.00],
            ['Small', 30, 250.00],
        ],
        'Haircut / Trim' => [
            ['Extra Large', 60, 450.00],
            ['Large', 45, 400.00],
            ['Medium', 40, 350.00],
            ['Small', 30, 300.00],
        ],
        'Sanitary Trim (Paws, Rear, Privates)' => [
            ['Extra Large', 25, 210.00],
            ['Large', 20, 190.00],
            ['Medium', 20, 170.00],
            ['Small', 15, 150.00],
        ],
    ];

    $catalogKey = 'A La Carte Services (Size-Dependent)';
    $catalog[$catalogKey] = [];
    foreach ($sizeDependent as $serviceName => $priceRows) {
        foreach ($priceRows as $priceRow) {
            $petSize = $priceRow[0];
            $duration = $priceRow[1];
            $price = $priceRow[2];
            $catalog[$catalogKey][] =
                $makeService($serviceName, $petSize, $duration, $price);
        }
    }

    $packagePrices = [
        'Basic Groom' => [
            ['Extra Large Cat', 'Extra Large', 120, 900.00],
            ['Large Cat', 'Large', 90, 800.00],
            ['Medium Cat', 'Medium', 75, 700.00],
            ['Small Cat', 'Small', 60, 600.00],
        ],
        'Premium Groom' => [
            ['Extra Large Cat', 'Extra Large', 150, 1050.00],
            ['Large Cat', 'Large', 120, 950.00],
            ['Medium Cat', 'Medium', 105, 850.00],
            ['Small Cat', 'Small', 90, 750.00],
        ],
    ];

    foreach ($packagePrices as $categoryName => $priceRows) {
        $catalog[$categoryName] = [];
        foreach ($priceRows as $priceRow) {
            $serviceName = $priceRow[0];
            $petSize = $priceRow[1];
            $duration = $priceRow[2];
            $price = $priceRow[3];
            $catalog[$categoryName][] =
                $makeService($serviceName, $petSize, $duration, $price);
        }
    }

    $grouped['Cat'] = $catalog;
    return $grouped;
}
