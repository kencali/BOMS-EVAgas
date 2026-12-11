<?php
// Shared delivery-location validation. Frontend coordinates are never trusted.

require_once __DIR__ . '/../config/env.php';

function bomsValidCoordinates(mixed $latitude, mixed $longitude): bool {
    return is_numeric($latitude) && is_numeric($longitude)
        && (float)$latitude >= -90 && (float)$latitude <= 90
        && (float)$longitude >= -180 && (float)$longitude <= 180;
}

function bomsIsMalilipot(array $place): bool {
    $address = $place['address'] ?? [];
    $text = strtolower(implode(' ', array_filter([
        $address['town'] ?? '', $address['city'] ?? '', $address['municipality'] ?? '',
        $address['county'] ?? '', $place['display_name'] ?? '',
    ])));
    return str_contains($text, 'malilipot') && str_contains($text, 'albay');
}

function bomsBranchServiceAreaLabel(int $branchId): string {
    return $branchId === 2
        ? 'Malilipot and the Bacacay border area, Albay'
        : 'Malilipot, Albay';
}

function bomsIsBranchServiceLocation(array $place, int $branchId): bool {
    $address = $place['address'] ?? [];
    $text = strtolower(implode(' ', array_filter([
        $address['town'] ?? '', $address['city'] ?? '', $address['municipality'] ?? '',
        $address['county'] ?? '', $place['display_name'] ?? '',
    ])));
    if (!str_contains($text, 'albay')) return false;
    return $branchId === 2
        ? str_contains($text, 'malilipot') || str_contains($text, 'bacacay')
        : str_contains($text, 'malilipot');
}

function bomsGeocodeRequest(string $path): array {
    $base = rtrim(bomsEnvValue('BOMS_GEOCODER_BASE_URL') ?? 'https://nominatim.openstreetmap.org', '/');
    $curl = curl_init($base . $path);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'User-Agent: BOMS-EVAgas/1.0 (delivery location validation)'],
    ]);
    $raw = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if ($status !== 200 || !is_array($data)) {
        throw new RuntimeException('Location validation service is unavailable. Please try again later.');
    }
    return $data;
}

function bomsValidateMalilipotCoordinates(float $latitude, float $longitude): array {
    return bomsValidateBranchServiceCoordinates($latitude, $longitude, 1);
}

function bomsValidateBranchServiceCoordinates(float $latitude, float $longitude, int $branchId): array {
    if (!bomsValidCoordinates($latitude, $longitude)) {
        throw new RuntimeException('A valid delivery location is required.');
    }
    $place = bomsGeocodeRequest('/reverse?format=jsonv2&addressdetails=1&lat=' . rawurlencode((string)$latitude) . '&lon=' . rawurlencode((string)$longitude));
    if (!bomsIsBranchServiceLocation($place, $branchId)) {
        throw new RuntimeException('Selected location is outside ' . bomsBranchServiceAreaLabel($branchId) . ' and cannot be accepted.');
    }
    return $place;
}
