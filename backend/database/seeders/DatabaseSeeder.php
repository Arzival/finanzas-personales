<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Category;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Account::count() === 0) {
            foreach ([['Efectivo', 'efectivo', '#c4926a'], ['Débito', 'debito', '#49e4e5'], ['Crédito', 'credito', '#ff6b91'], ['Fondo de ahorro', 'ahorro', '#8ff0c6']] as $i => [$name, $type, $color]) {
                Account::create(['name' => $name, 'type' => $type, 'color' => $color, 'position' => $i, 'include_in_total' => true]);
            }
        }
        if (Category::count() === 0) {
            $gastos = [
                ['Comida', '🍽️', ['comida', 'tacos', 'restaurante', 'desayuno', 'cena', 'lonche', 'café', 'cafe', 'pizza', 'hamburguesa']],
                ['Súper', '🛒', ['super', 'súper', 'despensa', 'walmart', 'soriana', 'chedraui', 'oxxo']],
                ['Transporte', '🚗', ['gasolina', 'uber', 'didi', 'camión', 'camion', 'metro', 'taxi', 'estacionamiento']],
                ['Casa', '🏠', ['renta', 'luz', 'agua', 'gas', 'internet', 'mantenimiento']],
                ['Suscripciones', '📺', ['netflix', 'spotify', 'youtube', 'claude', 'chatgpt', 'openai', 'github', 'hostinger', 'icloud', 'suscripción', 'suscripcion']],
                ['Tecnología', '💻', ['teclado', 'monitor', 'cable', 'amazon', 'mercado libre', 'disco', 'ssd']],
                ['Salud', '💊', ['doctor', 'farmacia', 'medicina', 'dentista', 'gym']],
                ['Ropa', '👕', ['ropa', 'zapatos', 'tenis']],
                ['Ocio', '🎮', ['cine', 'juego', 'steam', 'salida', 'bar', 'cerveza']],
                ['Regalos', '🎁', ['regalo', 'cumple']],
                ['Educación', '📚', ['curso', 'libro', 'udemy']],
                ['Deudas', '🧾', ['deuda', 'cuota', 'abono', 'préstamo', 'prestamo']],
                ['Otros', '📦', []],
            ];
            foreach ($gastos as $i => [$name, $icon, $keywords]) {
                Category::create(['name' => $name, 'kind' => 'gasto', 'icon' => $icon, 'keywords' => $keywords, 'position' => $i]);
            }
            foreach ([['Nómina', '💼', ['nómina', 'nomina', 'sueldo', 'quincena']], ['Freelance', '🧑‍💻', ['freelance', 'proyecto', 'cliente']], ['Contenido', '🎬', ['tiktok', 'youtube', 'instagram', 'creator', 'anuncio']], ['Apps', '📱', ['qstify', 'proyectorium', 'stripe', 'compra']], ['Otros ingresos', '💰', ['regalo', 'devolución', 'devolucion']]] as $i => [$name, $icon, $keywords]) {
                Category::create(['name' => $name, 'kind' => 'ingreso', 'icon' => $icon, 'keywords' => $keywords, 'position' => $i]);
            }
        }
    }
}
