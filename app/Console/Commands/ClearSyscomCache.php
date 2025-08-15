<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearSyscomCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'syscom:clear-cache {--type=all : Tipo de cache a limpiar (categorias, marcas, all)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Limpiar cache de Syscom API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->option('type');

        switch ($type) {
            case 'categorias':
                $this->clearCategoriasCache();
                break;
            case 'marcas':
                $this->clearMarcasCache();
                break;
            case 'all':
            default:
                $this->clearAllCache();
                break;
        }

        $this->info('Cache limpiado exitosamente.');
    }

    private function clearCategoriasCache()
    {
        Cache::forget('syscom_categorias');

        // Limpiar cache de categorías individuales
        $keys = Cache::get('syscom_categoria_keys', []);
        foreach ($keys as $key) {
            Cache::forget($key);
        }

        $this->info('Cache de categorías limpiado.');
    }

    private function clearMarcasCache()
    {
        Cache::forget('syscom_marcas');

        // Limpiar cache de marcas individuales
        $keys = Cache::get('syscom_marca_keys', []);
        foreach ($keys as $key) {
            Cache::forget($key);
        }

        $this->info('Cache de marcas limpiado.');
    }

    private function clearAllCache()
    {
        $this->clearCategoriasCache();
        $this->clearMarcasCache();
        $this->clearProductosCache();
        Cache::forget('syscom_token');
        $this->info('Todo el cache de Syscom limpiado.');
    }

    private function clearProductosCache()
    {
        // Limpiar cache de productos por marca
        $keys = Cache::get('syscom_productos_marca_keys', []);
        foreach ($keys as $key) {
            Cache::forget($key);
        }

        // Limpiar cache de productos individuales
        $keys = Cache::get('syscom_producto_keys', []);
        foreach ($keys as $key) {
            Cache::forget($key);
        }

        // Limpiar cache de búsquedas de productos
        $keys = Cache::get('syscom_productos_search_keys', []);
        foreach ($keys as $key) {
            Cache::forget($key);
        }

        $this->info('Cache de productos limpiado.');
    }
}
