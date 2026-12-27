<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AiInsufficientBalanceException;
use App\Http\Controllers\Controller;
use App\Services\GeminiService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductAiController extends Controller
{
    public function extract(Request $request, GeminiService $gemini): JsonResponse
    {
        if (!$gemini->isEnabled()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'La Inteligencia Artificial está desactivada o falta configurar la API Key.',
            ], 403);
        }

        $validated = $request->validate([
            'notes'     => 'nullable|string|max:4000',
            'datasheet' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:8192',
        ]);

        if (empty(trim((string) ($validated['notes'] ?? ''))) && !$request->hasFile('datasheet')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Escribe algunas características del producto o sube una ficha técnica (PDF/imagen).',
            ], 422);
        }

        $extraParts = [];
        if ($request->hasFile('datasheet')) {
            $file     = $request->file('datasheet');
            $mimeType = $file->getMimeType() ?: 'application/pdf';
            $base64   = base64_encode(file_get_contents($file->getRealPath()));

            $extraParts[] = [
                'inlineData' => [
                    'mimeType' => $mimeType,
                    'data'     => $base64,
                ],
            ];
        }

        $notes = trim((string) ($validated['notes'] ?? ''));

        $prompt = <<<EOT
Eres un especialista en catálogos comerciales y copywriting SEO en español.
Analiza la información de texto y/o el archivo adjunto (ficha técnica PDF o imagen) de un producto o servicio.

NOTAS DEL USUARIO:
{$notes}

REGLAS ESTRICTAS:
1. Extrae únicamente datos reales presentes en las notas o en el documento. No inventes precios ni especificaciones que no aparezcan.
2. Genera `short_description` persuasivo (máximo 2 líneas).
3. Genera `description` en HTML limpio (párrafos cortos y lista de beneficios, sin etiquetas html/body/head).
4. En `specifications`, coloca pares `{ "label": "...", "value": "..." }` con las especificaciones técnicas encontradas.
5. En `variant_groups`, agrega grupos SOLO si el producto tiene tallas, tamaños, colores, capacidades, materiales o presentaciones distintas; si no aplica, devuelve `[]`.
   - Para cada opción dentro de `values`, define `price_type`:
     * `"none"` si no cambia el precio base.
     * `"fixed"` si esa opción tiene su propio precio exacto (ej. Chico $450, Grande $690) y pon el número en `price`.
     * `"delta"` si esa opción suma o resta un cargo extra sobre el precio base (ej. Acabado dorado +$80 -> `price: 80`).
     * `"quote"` si esa opción se indica como "a cotizar".
6. Si no se indica precio base numérico, devuelve `suggested_price` en `null`.
EOT;

        $schema = [
            'type'       => 'OBJECT',
            'properties' => [
                'name'              => ['type' => 'STRING'],
                'sku'               => ['type' => 'STRING'],
                'suggested_price'   => ['type' => 'NUMBER', 'nullable' => true],
                'short_description' => ['type' => 'STRING'],
                'description'       => ['type' => 'STRING'],
                'meta_title'        => ['type' => 'STRING'],
                'meta_description'  => ['type' => 'STRING'],
                'specifications'    => [
                    'type'  => 'ARRAY',
                    'items' => [
                        'type'       => 'OBJECT',
                        'properties' => [
                            'label' => ['type' => 'STRING'],
                            'value' => ['type' => 'STRING'],
                        ],
                        'required' => ['label', 'value'],
                    ],
                ],
                'variant_groups' => [
                    'type'  => 'ARRAY',
                    'items' => [
                        'type'       => 'OBJECT',
                        'properties' => [
                            'name'     => ['type' => 'STRING'],
                            'required' => ['type' => 'BOOLEAN'],
                            'values'   => [
                                'type'  => 'ARRAY',
                                'items' => [
                                    'type'       => 'OBJECT',
                                    'properties' => [
                                        'label'      => ['type' => 'STRING'],
                                        'price_type' => ['type' => 'STRING'],
                                        'price'      => ['type' => 'NUMBER', 'nullable' => true],
                                        'sku'        => ['type' => 'STRING', 'nullable' => true],
                                    ],
                                    'required' => ['label', 'price_type'],
                                ],
                            ],
                        ],
                        'required' => ['name', 'values'],
                    ],
                ],
            ],
            'required' => ['name', 'short_description', 'description', 'specifications', 'variant_groups'],
        ];

        try {
            $data = $gemini->generate(
                $prompt,
                'catalog',
                'gemini-3.8-flash',
                $schema,
                0.3,
                $extraParts
            );

            return response()->json([
                'status' => 'success',
                'data'   => $data,
            ]);
        } catch (AiInsufficientBalanceException $e) {
            return response()->json([
                'status'       => 'error',
                'wallet_empty' => true,
                'wallet_url'   => route('admin.ai-wallet.index'),
                'message'      => $e->getMessage(),
            ], 402);
        } catch (Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}