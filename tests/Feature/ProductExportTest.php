<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Read the cells of the downloaded workbook's sheet as rows of strings.
 *
 * @return array<int, array<int, string>>
 */
function exportedRows(string $path): array
{
    $zip = new ZipArchive;
    $zip->open($path);
    $xml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
    $zip->close();

    $rows = [];
    foreach ($xml->sheetData->row as $row) {
        $cells = [];
        foreach ($row->c as $cell) {
            $cells[] = isset($cell->is) ? (string) $cell->is->t : (string) $cell->v;
        }
        $rows[] = $cells;
    }

    return $rows;
}

function makeProduct(Category $category, string $title, int $qty, float $price, string $status = 'available'): Product
{
    $product = Product::create(['title' => $title, 'price' => $price, 'qty' => $qty, 'status' => $status]);
    $product->categories()->attach($category);

    return $product;
}

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('exports category, name, qty, price and value with a total row', function () {
    $toys = Category::create(['name' => 'Toys', 'slug' => 'toys']);
    $audio = Category::create(['name' => 'Audio', 'slug' => 'audio']);
    makeProduct($toys, 'Robot <Kit> & Co', 2, 150);
    makeProduct($audio, 'Speaker', 3, 1000.5);
    makeProduct($audio, 'Old Radio', 5, 400, 'sold_out');

    $response = $this->get(route('admin.products.export'))->assertOk()->assertDownload();

    expect(exportedRows($response->baseResponse->getFile()->getPathname()))->toBe([
        ['Category', 'Product name', 'Qty', 'Price', 'Qty × Price'],
        ['Audio', 'Old Radio', '0', '400', '0'],
        ['Audio', 'Speaker', '3', '1000.5', '3001.5'],
        ['Toys', 'Robot <Kit> & Co', '2', '150', '300'],
        ['Total', '', '5', '', '3301.5'],
    ]);
});

it('exports only the products matching the list filters', function () {
    $toys = Category::create(['name' => 'Toys', 'slug' => 'toys']);
    $audio = Category::create(['name' => 'Audio', 'slug' => 'audio']);
    makeProduct($toys, 'Robot', 2, 150);
    makeProduct($audio, 'Speaker', 3, 1000);

    $response = $this->get(route('admin.products.export', ['category' => $toys->id]))->assertOk();
    $rows = exportedRows($response->baseResponse->getFile()->getPathname());

    expect($rows)->toHaveCount(3)
        ->and($rows[1][1])->toBe('Robot')
        ->and($rows[2])->toBe(['Total', '', '2', '', '300']);
});

it('requires login to export', function () {
    auth()->logout();

    $this->get(route('admin.products.export'))->assertRedirect(route('login'));
});
