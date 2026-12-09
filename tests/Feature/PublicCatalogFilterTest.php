<?php

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('public catalog filters by category code and numeric category id', function () {
    $laptops = Category::create(['name' => 'Laptops', 'code' => 'LAP']);
    $projectors = Category::create(['name' => 'Proyectores', 'code' => 'PROY']);

    Equipment::create([
        'category_id' => $laptops->id,
        'inventory_code' => 'LAP-TEST-001',
        'serial_number' => 'LAP-SERIAL-001',
        'name' => 'Equipo portátil de prueba',
        'brand' => 'Marca',
        'model' => 'Modelo',
        'specifications' => 'Intel Core i7, 16GB RAM, SSD 512GB. Incluye cargador original.',
    ]);

    Equipment::create([
        'category_id' => $projectors->id,
        'inventory_code' => 'PROY-TEST-001',
        'serial_number' => 'PROY-SERIAL-001',
        'name' => 'Proyector de prueba',
        'brand' => 'Marca',
        'model' => 'Modelo',
    ]);

    $this->get(route('public.catalog', ['category' => $laptops->code]))
        ->assertOk()
        ->assertSee('Laptop Marca')
        ->assertDontSee('Proyector Marca')
        ->assertSee('Ver más características')
        ->assertSee('Qué incluye el préstamo')
        ->assertSee('Intel Core i7')
        ->assertSee('cargador original');

    $this->get(route('public.catalog', ['category' => $projectors->id]))
        ->assertOk()
        ->assertSee('Proyector Marca')
        ->assertDontSee('Laptop Marca');
});

test('catalog titles use familiar equipment types and brands across categories', function () {
    $cases = [
        ['LAP', 'Computadora de escritorio OptiPlex', 'Dell', 'Computadora Dell'],
        ['PROY', 'Monitor de 24 pulgadas', 'Samsung', 'Pantalla Samsung'],
        ['AUD', 'Micrófono inalámbrico', 'Shure', 'Micrófono Shure'],
        ['AUD', 'Altavoz portátil', 'JBL', 'Bocina JBL'],
        ['RED', 'Router inalámbrico', 'Cisco', 'Router Cisco'],
        ['PER', 'Teclado inalámbrico', 'Logitech', 'Teclado Logitech'],
        ['PER', 'Adaptador HDMI', 'Ugreen', 'Adaptador Ugreen'],
    ];

    foreach ($cases as $index => [$categoryCode, $name, $brand, $expectedTitle]) {
        $category = Category::firstOrCreate(
            ['code' => $categoryCode],
            ['name' => $categoryCode]
        );
        $equipment = Equipment::create([
            'category_id' => $category->id,
            'inventory_code' => 'TITLE-'.$index,
            'serial_number' => 'TITLE-SERIAL-'.$index,
            'name' => $name,
            'brand' => $brand,
            'model' => 'Modelo de prueba',
        ])->load('category');

        expect($equipment->catalogTitle())->toBe($expectedTitle);
    }
});

test('public catalog only lists available equipment and counts available items by category', function () {
    $laptops = Category::create(['name' => 'Laptops', 'code' => 'LAP']);

    Equipment::create([
        'category_id' => $laptops->id,
        'inventory_code' => 'LAP-AVAILABLE-001',
        'serial_number' => 'LAP-SERIAL-AVAILABLE',
        'name' => 'Laptop disponible',
        'brand' => 'Marca',
        'model' => 'Modelo',
        'status' => 'disponible',
    ]);

    Equipment::create([
        'category_id' => $laptops->id,
        'inventory_code' => 'LAP-LOANED-001',
        'serial_number' => 'LAP-SERIAL-LOANED',
        'name' => 'Laptop prestada',
        'brand' => 'Marca',
        'model' => 'Modelo',
        'status' => 'prestado',
    ]);

    $this->get(route('public.catalog', ['category' => $laptops->code]))
        ->assertOk()
        ->assertSee('Laptop Marca')
        ->assertDontSee('LAP-LOANED-001')
        ->assertSee('Catálogo institucional')
        ->assertSee('1 resultado');
});

test('public catalog suggestions match category names and tolerate transposed letters', function () {
    $category = Category::create(['name' => 'Computadoras portátiles', 'code' => 'LAP']);

    Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => 'LAP-SUGGEST-001',
        'serial_number' => 'LAP-SUGGEST-SERIAL',
        'name' => 'Laptop ThinkPad',
        'brand' => 'Lenovo',
        'model' => 'T14',
    ]);

    $this->getJson(route('public.catalog.suggestions', ['q' => 'computadoras']))
        ->assertOk()
        ->assertJsonPath('0.name', 'Laptop ThinkPad')
        ->assertJsonPath('0.is_similar', false);

    $this->getJson(route('public.catalog.suggestions', ['q' => 'laptpo']))
        ->assertOk()
        ->assertJsonPath('0.name', 'Laptop ThinkPad')
        ->assertJsonPath('0.is_similar', true);
});

test('public catalog displays nearby results when the search has a typo', function () {
    $category = Category::create(['name' => 'Computadoras', 'code' => 'LAP']);

    Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => 'LAP-FUZZY-001',
        'serial_number' => 'LAP-FUZZY-SERIAL',
        'name' => 'Laptop ThinkPad',
        'brand' => 'Lenovo',
        'model' => 'T14',
    ]);

    $this->get(route('public.catalog', ['q' => 'laptpo']))
        ->assertOk()
        ->assertSee('Laptop Lenovo')
        ->assertSee('mostramos equipos similares');
});
