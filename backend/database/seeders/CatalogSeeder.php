<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Enums\ProductUnit;
use App\Models\AddonOption;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Katalog: kategorie, wyroby, warianty, dodatki, zdjecia.
 *
 * Czesc wyrobow jest wpisana z nazwy, bo lista wygenerowana w calosci
 * przez fakera wyglada na demonstracji jak przypadkowe slowa i nie da sie
 * na niej pokazac ani filtrow, ani sensownej karty produktu. Reszta jest
 * dogenerowana, zeby katalog mial objetosc potrzebna do stronicowania.
 */
class CatalogSeeder extends Seeder
{
    /** Ile wyrobow ma miec katalog lacznie. */
    private const TARGET_PRODUCTS = 400;

    public function run(): void
    {
        $categories = $this->createCategories();

        $this->createCakes($categories['torty-urodzinowe'], $categories['torty-weselne']);
        $this->createPastries($categories['ciasta']);
        $this->createDoughnuts($categories['paczki']);
        $this->createDesserts($categories['desery']);
        $this->createDrinks($categories['napoje']);
        $this->createAccessories($categories['akcesoria']);

        $this->fillUpCatalog($categories);

        $this->command?->info(sprintf(
            '  Katalog: %d kategorii, %d wyrobow, %d wariantow, %d zdjec',
            Category::query()->count(),
            Product::query()->count(),
            ProductVariant::query()->count(),
            ProductImage::query()->count(),
        ));
    }

    /**
     * Drzewo kategorii. Torty maja podkategorie, reszta jest plaska.
     *
     * @return array<string, Category>
     */
    private function createCategories(): array
    {
        $torty = $this->category('Torty', 'Na zamowienie, z wyprzedzeniem.', 1);
        $ciasta = $this->category('Ciasta i ciasteczka', 'Na kawalki i na wage.', 2);
        $paczki = $this->category('Paczki i drozdzowki', 'Wypiekane codziennie rano.', 3);
        $desery = $this->category('Desery', 'Monoporcje i deski deserowe.', 4);
        $napoje = $this->category('Napoje', 'Kawa, herbata, lemoniady.', 5);
        $akcesoria = $this->category('Akcesoria', 'Swieczki, topery, pudelka.', 6);

        return [
            'torty' => $torty,
            'torty-urodzinowe' => $this->category('Torty urodzinowe', 'Z napisem i dekoracja.', 1, $torty),
            'torty-weselne' => $this->category('Torty weselne', 'Pietrowe, na zamowienie.', 2, $torty),
            'torty-okolicznosciowe' => $this->category('Torty okolicznosciowe', 'Chrzciny, komunie, jubileusze.', 3, $torty),
            'ciasta' => $ciasta,
            'ciasta-na-wage' => $this->category('Ciasta na wage', 'Sprzedawane na kilogramy.', 1, $ciasta),
            'ciasteczka' => $this->category('Ciasteczka', 'Kruche, maslane, lukrowane.', 2, $ciasta),
            'paczki' => $paczki,
            'desery' => $desery,
            'napoje' => $napoje,
            'akcesoria' => $akcesoria,
        ];
    }

    private function category(string $name, string $description, int $position, ?Category $parent = null): Category
    {
        return Category::query()->create([
            'parent_id' => $parent?->id,
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => $description,
            'position' => $position,
            'is_active' => true,
        ]);
    }

    /**
     * Torty: wyroby wariantowe z dodatkami i dlugim czasem realizacji.
     * To na nich widac cala mechanike karty produktu.
     */
    private function createCakes(Category $birthday, Category $wedding): void
    {
        $cakes = [
            ['Tort czekoladowy z malinami', $birthday, 48, [['18 cm', 18, 8, 95.00], ['24 cm', 24, 16, 165.00], ['30 cm', 30, 24, 240.00]]],
            ['Tort smietankowy z truskawkami', $birthday, 48, [['18 cm', 18, 8, 89.00], ['24 cm', 24, 16, 155.00]]],
            ['Tort bezowy Pavlova', $birthday, 48, [['20 cm', 20, 10, 110.00], ['26 cm', 26, 18, 190.00]]],
            ['Tort tiramisu', $birthday, 48, [['18 cm', 18, 8, 99.00], ['24 cm', 24, 16, 175.00]]],
            ['Tort pietrowy klasyczny', $wedding, 72, [['2 pietra', 0, 40, 520.00], ['3 pietra', 0, 70, 840.00]]],
            ['Tort weselny z kwiatami', $wedding, 72, [['2 pietra', 0, 40, 580.00], ['3 pietra', 0, 70, 920.00]]],
        ];

        foreach ($cakes as [$name, $category, $leadTime, $variants]) {
            $product = Product::factory()->variable()->create([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'short_description' => 'Przygotowywany na zamowienie, odbior osobisty.',
                'price_net' => $variants[0][3],
                'tax_rate' => 5.00,
                'lead_time_hours' => $leadTime,
                'allergens' => ['gluten', 'mleko', 'jaja'],
                'is_featured' => true,
            ]);

            foreach ($variants as $position => [$label, $diameter, $servings, $price]) {
                ProductVariant::query()->create([
                    'product_id' => $product->id,
                    'name' => $diameter > 0 ? "Srednica {$diameter} cm / {$servings} porcji" : "{$label} / {$servings} porcji",
                    'sku' => strtoupper(Str::random(3)).'-'.($product->id * 100 + $position),
                    'price_net' => $price,
                    'weight_g' => $servings * 150,
                    'servings' => $servings,
                    'position' => $position,
                    'is_active' => true,
                ]);
            }

            $this->addCakeAddons($product);
            $this->addImages($product, 3);
        }
    }

    /** Dodatki tortu: napis, krem do wyboru, drobiazgi na checkboxach. */
    private function addCakeAddons(Product $product): void
    {
        $inscription = ProductAddon::factory()->inscription()->create(['product_id' => $product->id]);
        unset($inscription);

        $cream = ProductAddon::factory()->choice('Rodzaj kremu')->create(['product_id' => $product->id]);

        foreach ([['Krem maslany', 0.00], ['Krem smietankowy', 0.00], ['Ganache czekoladowe', 15.00]] as $i => [$label, $price]) {
            AddonOption::factory()->option($label, $price, $i)->create(['product_addon_id' => $cream->id]);
        }

        $extras = ProductAddon::factory()->extras()->create(['product_id' => $product->id]);

        foreach ([['Swieczki (6 szt.)', 6.00], ['Toper "Sto lat"', 12.00], ['Pudelko ozdobne', 9.00]] as $i => [$label, $price]) {
            AddonOption::factory()->option($label, $price, $i)->create(['product_addon_id' => $extras->id]);
        }
    }

    private function createPastries(Category $category): void
    {
        $items = [
            ['Sernik wiedenski', 12.00, 4],
            ['Szarlotka na kruchym spodzie', 11.00, 4],
            ['Makowiec tradycyjny', 10.50, 4],
            ['Brownie z orzechami', 13.00, 4],
            ['Karpatka', 11.50, 4],
            ['Jablecznik z budyniem', 10.00, 4],
            ['Ciasteczka maslane (250 g)', 18.00, 4],
            ['Pierniczki lukrowane (200 g)', 22.00, 12],
        ];

        foreach ($items as [$name, $price, $leadTime]) {
            $product = Product::factory()->create([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'price_net' => $price,
                'tax_rate' => 5.00,
                'lead_time_hours' => $leadTime,
                'type' => ProductType::Simple,
                'allergens' => ['gluten', 'mleko', 'jaja'],
            ]);

            $this->addImages($product, 2);
        }
    }

    private function createDoughnuts(Category $category): void
    {
        $items = [
            ['Paczek z roza', 4.50],
            ['Paczek z budyniem', 4.50],
            ['Paczek z adwokatem', 5.50],
            ['Drozdzowka z serem', 5.00],
            ['Drozdzowka z jagodami', 5.50],
            ['Jagodzianka', 6.00],
        ];

        foreach ($items as [$name, $price]) {
            $product = Product::factory()->create([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'price_net' => $price,
                'tax_rate' => 5.00,
                // Wypiek poranny - zamowienie do czwartej rano tego samego dnia.
                'lead_time_hours' => 4,
                'allergens' => ['gluten', 'mleko', 'jaja'],
            ]);

            $this->addImages($product, 1);
        }
    }

    private function createDesserts(Category $category): void
    {
        foreach ([['Monoporcja czekoladowa', 14.00], ['Monoporcja malinowa', 14.00], ['Panna cotta', 12.00], ['Eklerka', 9.00]] as [$name, $price]) {
            $product = Product::factory()->create([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'price_net' => $price,
                'tax_rate' => 5.00,
                'lead_time_hours' => 12,
            ]);

            $this->addImages($product, 2);
        }
    }

    private function createDrinks(Category $category): void
    {
        foreach ([['Kawa ziarnista 250 g', 32.00], ['Herbata sypana 100 g', 24.00], ['Lemoniada domowa 0,5 l', 12.00]] as [$name, $price]) {
            Product::factory()->create([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'price_net' => $price,
                // Napoje maja inna stawke niz wyroby ciastkarskie.
                'tax_rate' => 8.00,
                'lead_time_hours' => 4,
                'allergens' => [],
            ]);
        }
    }

    private function createAccessories(Category $category): void
    {
        foreach ([['Swieczki urodzinowe (24 szt.)', 9.00], ['Toper "Happy Birthday"', 15.00], ['Pudelko na tort 30 cm', 11.00]] as [$name, $price]) {
            Product::factory()->create([
                'category_id' => $category->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'price_net' => $price,
                // Akcesoria to nie zywnosc - stawka podstawowa.
                'tax_rate' => 23.00,
                'lead_time_hours' => 4,
                'allergens' => [],
            ]);
        }
    }

    /**
     * Dopelnienie katalogu do docelowej liczby wyrobow.
     *
     * @param  array<string, Category>  $categories
     */
    private function fillUpCatalog(array $categories): void
    {
        $missing = self::TARGET_PRODUCTS - Product::query()->count();

        if ($missing <= 0) {
            return;
        }

        $leafCategories = collect($categories)
            ->reject(fn (Category $category): bool => $category->children()->exists())
            ->values();

        // Tworzymy porcjami, zeby nie trzymac czterystu modeli naraz.
        collect(range(1, $missing))
            ->chunk(50)
            ->each(function ($chunk) use ($leafCategories): void {
                foreach ($chunk as $ignored) {
                    unset($ignored);

                    $product = Product::factory()->create([
                        'category_id' => $leafCategories->random()->id,
                        'unit' => fake()->boolean(15) ? ProductUnit::Kilogram : ProductUnit::Piece,
                    ]);

                    if (fake()->boolean(60)) {
                        $this->addImages($product, 1);
                    }
                }
            });
    }

    /**
     * Zdjecia produktu.
     *
     * Sciezki sa umowne - plikow nie ma na dysku, bo repozytorium nie ma
     * ich skad wziac. Wazne sa zapisane wymiary: na nich frontend buduje
     * atrybuty width i height i dlatego kafelki nie skacza przy ladowaniu.
     */
    private function addImages(Product $product, int $count): void
    {
        ProductImage::factory()->primary()->create([
            'product_id' => $product->id,
            'alt' => $product->name,
        ]);

        for ($position = 1; $position < $count; $position++) {
            ProductImage::factory()->create([
                'product_id' => $product->id,
                'alt' => $product->name.' - ujecie '.($position + 1),
                'position' => $position,
            ]);
        }
    }
}
