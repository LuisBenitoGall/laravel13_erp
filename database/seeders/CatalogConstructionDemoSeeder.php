<?php

namespace Database\Seeders;

use App\Domains\Admin\Models\Company;
use App\Domains\Catalog\Enums\CategoryStatus;
use App\Domains\Catalog\Enums\FamilyStatus;
use App\Domains\Catalog\Enums\ProductStatus;
use App\Domains\Catalog\Enums\ProductType;
use App\Domains\Catalog\Enums\TagStatus;
use App\Domains\Catalog\Models\Category;
use App\Domains\Catalog\Models\Family;
use App\Domains\Catalog\Models\Product;
use App\Domains\Catalog\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Datos demo del sector construcción para probar filtros Index Products.
 *
 * Uso: php artisan db:seed --class=CatalogConstructionDemoSeeder
 * Company: id=1 por defecto, o CATALOG_DEMO_COMPANY_ID.
 */
class CatalogConstructionDemoSeeder extends Seeder
{
    public function run(): void
    {
        $companyId = (int) (env('CATALOG_DEMO_COMPANY_ID') ?: 1);
        $company = Company::query()->find($companyId);

        if ($company === null) {
            throw new \RuntimeException(
                "CatalogConstructionDemoSeeder requiere company_id={$companyId}.",
            );
        }

        $families = $this->seedFamilies($companyId);
        $categories = $this->seedCategories($companyId);
        $tags = $this->seedTags($companyId);
        $this->seedProducts($companyId, $families, $categories, $tags);

        $this->command?->info(sprintf(
            'Catalog construcción: %d familias, %d categorías, %d tags, %d productos (company %d).',
            count($families),
            count($categories),
            count($tags),
            50,
            $companyId,
        ));
    }

    /**
     * @return list<Family>
     */
    private function seedFamilies(int $companyId): array
    {
        $names = [
            'Cementos y conglomerantes',
            'Áridos y morteros',
            'Aceros y ferralla',
            'Madera y encofrados',
            'Aislamientos térmicos',
            'Fontanería y saneamiento',
            'Electricidad de obra',
            'Herramientas manuales',
            'Maquinaria ligera',
            'Acabados y revestimientos',
        ];

        $out = [];
        foreach ($names as $name) {
            $out[] = Family::query()->updateOrCreate(
                [
                    'company_id' => $companyId,
                    'slug' => Str::slug($name),
                ],
                [
                    'name' => $name,
                    'status' => FamilyStatus::Active,
                ],
            );
        }

        return $out;
    }

    /**
     * @return list<Category>
     */
    private function seedCategories(int $companyId): array
    {
        $roots = [
            'Estructura' => ['Hormigón', 'Ferralla', 'Encofrado'],
            'Cerramientos' => ['Fachada', 'Cubierta', 'Carpintería'],
            'Instalaciones' => ['Fontanería', 'Electricidad', 'Climatización'],
            'Acabados' => ['Pintura', 'Solados', 'Yeso'],
        ];

        $out = [];
        foreach ($roots as $rootName => $children) {
            $root = Category::query()->updateOrCreate(
                [
                    'company_id' => $companyId,
                    'slug' => Str::slug($rootName),
                ],
                [
                    'name' => $rootName,
                    'parent_id' => null,
                    'status' => CategoryStatus::Active,
                ],
            );
            $out[] = $root;

            foreach ($children as $childName) {
                $out[] = Category::query()->updateOrCreate(
                    [
                        'company_id' => $companyId,
                        'slug' => Str::slug($rootName.'-'.$childName),
                    ],
                    [
                        'name' => $childName,
                        'parent_id' => $root->id,
                        'status' => CategoryStatus::Active,
                    ],
                );
            }
        }

        // 4 raíces + 12 hijas = 16; recortar a 15 dejando fuera la última hija.
        return array_slice($out, 0, 15);
    }

    /**
     * @return list<Tag>
     */
    private function seedTags(int $companyId): array
    {
        $names = [
            'Exterior',
            'Interior',
            'Impermeable',
            'Ignífugo',
            'Antihumedad',
            'Alta resistencia',
            'Bajo consumo',
            'Aislante térmico',
            'Aislante acústico',
            'Autonivelante',
            'Rápido fraguado',
            'Flexible',
            'Anticorrosivo',
            'Galvanizado',
            'Inoxidable',
            'Certificado CE',
            'Obra nueva',
            'Rehabilitación',
            'Uso profesional',
            'Alquiler',
            'Consumible',
            'Stock local',
            'Importación',
            'Ecológico',
            'Sin disolventes',
            'Antideslizante',
            'UV resistente',
            'Carga pesada',
            'Fácil instalación',
            'Mantenimiento bajo',
        ];

        $out = [];
        foreach ($names as $name) {
            $out[] = Tag::query()->updateOrCreate(
                [
                    'company_id' => $companyId,
                    'slug' => Str::slug($name),
                ],
                [
                    'name' => $name,
                    'status' => TagStatus::Active,
                ],
            );
        }

        return $out;
    }

    /**
     * @param  list<Family>  $families
     * @param  list<Category>  $categories
     * @param  list<Tag>  $tags
     */
    private function seedProducts(int $companyId, array $families, array $categories, array $tags): void
    {
        $catalog = [
            ['Cemento Portland CEM I 42,5 R', ProductType::Physical, 0, [1, 0], [0, 2, 10]],
            ['Cemento blanco CEM II', ProductType::Physical, 0, [1], [1, 16]],
            ['Hormigón preparado C25/30', ProductType::Physical, 0, [1], [10, 27]],
            ['Arena de río lavada', ProductType::Physical, 1, [0], [7, 21]],
            ['Grava 12/20 mm', ProductType::Physical, 1, [0], [21, 27]],
            ['Mortero M5 saco 25 kg', ProductType::Physical, 1, [1, 11], [10, 20]],
            ['Acero corrugado B500S Ø12', ProductType::Physical, 2, [2], [5, 15]],
            ['Malla electrosoldada 15×15', ProductType::Physical, 2, [2], [5, 17]],
            ['Alambre de atar negro', ProductType::Physical, 2, [2], [20, 21]],
            ['Tablero encofrado fenólico', ProductType::Physical, 3, [3], [5, 17]],
            ['Puntal metálico 3,5 m', ProductType::Physical, 3, [3], [18, 27]],
            ['Viga H20 madera', ProductType::Physical, 3, [3], [17, 21]],
            ['Lana de roca 60 mm', ProductType::Physical, 4, [4, 7], [7, 8, 3]],
            ['XPS 50 mm placa', ProductType::Physical, 4, [4], [7, 0, 23]],
            ['Lámina impermeabilizante EPDM', ProductType::Physical, 4, [5], [2, 0, 4]],
            ['Tubo PVC saneamiento Ø110', ProductType::Physical, 5, [7], [2, 18]],
            ['Codo PVC 90° Ø40', ProductType::Physical, 5, [7], [20, 21]],
            ['Grifo temporal de obra', ProductType::Physical, 5, [7], [18, 19]],
            ['Cable manguera 3×2,5 mm²', ProductType::Physical, 6, [8], [15, 18]],
            ['Cuadro eléctrico provisional', ProductType::Physical, 6, [8], [18, 5]],
            ['Foco LED obra 50 W', ProductType::Physical, 6, [8], [6, 0]],
            ['Martillo de carpintero 500 g', ProductType::Physical, 7, [], [18, 20]],
            ['Nivel láser rotativo', ProductType::Physical, 7, [], [18, 28]],
            ['Llave inglesa 12"', ProductType::Physical, 7, [], [18, 29]],
            ['Taladro percutor 850 W', ProductType::Physical, 8, [], [18, 28]],
            ['Radial 230 mm', ProductType::Physical, 8, [], [18, 5]],
            ['Hormigonera 160 L', ProductType::Physical, 8, [1], [19, 27]],
            ['Pintura plástica blanca 15 L', ProductType::Physical, 9, [10], [1, 24]],
            ['Esmalte antioxidante rojo', ProductType::Physical, 9, [10], [12, 0]],
            ['Baldosa gres 60×60', ProductType::Physical, 9, [11], [1, 25]],
            ['Yeso proyectado saco', ProductType::Physical, 9, [12], [1, 10]],
            ['Imprimación fachada', ProductType::Physical, 9, [4, 10], [0, 26]],
            ['Perfil montante 48 mm', ProductType::Physical, 2, [4], [1, 28]],
            ['Placa yeso laminado 13 mm', ProductType::Physical, 4, [4, 12], [1, 8]],
            ['Silicona neutra transparente', ProductType::Physical, 5, [5], [2, 20]],
            ['Espuma de poliuretano', ProductType::Physical, 4, [4], [7, 20]],
            ['Tornillería autotaladrante caja', ProductType::Physical, 7, [], [20, 21]],
            ['Guantes anticorte talla L', ProductType::Physical, 7, [], [18, 20]],
            ['Casco de seguridad blanco', ProductType::Physical, 7, [], [18, 15]],
            ['Cinta de balizamiento', ProductType::Physical, 7, [], [20, 0]],
            // Servicios
            ['Alquiler andamio europeo', ProductType::Service, 8, [3], [19, 17]],
            ['Alquiler plataforma elevadora', ProductType::Service, 8, [], [19, 0]],
            ['Transporte áridos a obra', ProductType::Service, 1, [0], [19, 21]],
            ['Corte y doblado de ferralla', ProductType::Service, 2, [2], [19, 17]],
            ['Proyección de yeso', ProductType::Service, 9, [12], [19, 1]],
            ['Impermeabilización de cubierta', ProductType::Service, 4, [5], [19, 2, 16]],
            ['Instalación cuadro provisional', ProductType::Service, 6, [8], [19, 18]],
            ['Mantenimiento hormigonera', ProductType::Service, 8, [], [19, 29]],
            ['Asesoría técnica de materiales', ProductType::Service, null, [], [18, 16]],
            ['Retirada de escombros', ProductType::Service, null, [0], [19, 23]],
        ];

        // Algunos Inactive para filtrar por estado (índices 5, 14, 22, 35, 48).
        $inactiveIndexes = [5, 14, 22, 35, 48];

        foreach ($catalog as $index => $row) {
            [$name, $type, $familyIndex, $categoryIndexes, $tagIndexes] = $row;

            $familyId = $familyIndex === null ? null : $families[$familyIndex]->id;

            $product = Product::query()->updateOrCreate(
                [
                    'company_id' => $companyId,
                    'name' => $name,
                ],
                [
                    'type' => $type,
                    'status' => in_array($index, $inactiveIndexes, true)
                        ? ProductStatus::Inactive
                        : ProductStatus::Active,
                    'family_id' => $familyId,
                ],
            );

            $categoryIds = [];
            foreach ($categoryIndexes as $ci) {
                if (isset($categories[$ci])) {
                    $categoryIds[] = $categories[$ci]->id;
                }
            }
            $product->categories()->sync($categoryIds);

            $tagIds = [];
            foreach ($tagIndexes as $ti) {
                if (isset($tags[$ti])) {
                    $tagIds[] = $tags[$ti]->id;
                }
            }
            $product->tags()->sync($tagIds);
        }
    }
}
