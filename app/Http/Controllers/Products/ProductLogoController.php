<?php

namespace App\Http\Controllers\Products;

use App\Http\Controllers\Controller;
use App\Models\SaasProduct;
use App\Services\ProductService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Muestra el logo de un producto desde el almacenamiento privado, solo a
 * usuarios del panel que pueden ver productos.
 */
class ProductLogoController extends Controller
{
    public function __invoke(SaasProduct $product): StreamedResponse
    {
        Gate::authorize('view', $product);

        $disk = Storage::disk(ProductService::LOGO_DISK);

        abort_unless($product->logo_path && $disk->exists($product->logo_path), 404);

        return $disk->response($product->logo_path, null, [
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
