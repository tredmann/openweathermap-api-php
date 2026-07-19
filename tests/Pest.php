<?php

declare(strict_types=1);

// Pest bootstrap file.
//
// Note: Pest ships a built-in fixture() that returns a file path, so our
// JSON loader is named loadFixture() to avoid redeclaring it.

/**
 * Load a JSON fixture from tests/Fixtures and return it as an associative array.
 *
 * @return array<string, mixed>
 */
function loadFixture(string $name): array
{
    $path = __DIR__ . '/Fixtures/' . $name;
    $contents = file_get_contents($path);

    if ($contents === false) {
        throw new RuntimeException("Fixture not found: {$path}");
    }

    /** @var array<string, mixed> $decoded */
    $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

    return $decoded;
}
