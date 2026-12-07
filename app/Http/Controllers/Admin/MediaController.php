<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;

class MediaController extends Controller
{
    /**
     * Carpeta aislada en storage/app/public/tenants/{tenant_id}/media
     */
    private function folder(): string
    {
        return 'tenants/' . TenantContext::id() . '/media';
    }

    public function index()
    {
        $files = Storage::disk('public')->files($this->folder());

        $media = array_map(function ($file) {
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp']);

            return [
                'path'      => $file,
                'url'       => asset('storage/' . $file),
                'name'      => basename($file),
                'extension' => $extension,
                'is_image'  => $isImage,
                'size'      => round(Storage::disk('public')->size($file) / 1024, 2) . ' KB',
            ];
        }, $files);

        $media = array_reverse($media);

        return view('admin.media.index', compact('media'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'files'   => 'required|array',
            'files.*' => 'required|file|mimes:jpeg,png,jpg,gif,svg,webp,pdf,mp3,mp4,xlsx,xls,doc,docx,zip|max:20480',
        ]);

        if ($request->hasFile('files')) {
            $manager = ImageManager::usingDriver(Driver::class);
            $folder = $this->folder();

            foreach ($request->file('files') as $file) {
                $extension = strtolower($file->getClientOriginalExtension());
                $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif']);

                if ($isImage) {
                    $filename = time() . '_' . uniqid() . '.webp';
                    $image = $manager->decode($file);
                    $encoded = $image->encodeUsingFormat(Format::WEBP, quality: 80);

                    Storage::disk('public')->put($folder . '/' . $filename, (string) $encoded);
                } else {
                    $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_.]/', '', $file->getClientOriginalName());
                    $file->storeAs($folder, $filename, 'public');
                }
            }
        }

        return back()->with('success', '¡Archivos subidos y optimizados correctamente!');
    }

    public function destroy(Request $request)
    {
        $filename = basename((string) $request->input('filename'));
        $path = $this->folder() . '/' . $filename;

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);

            return response()->json([
                'success' => true,
                'message' => 'Archivo eliminado correctamente.',
            ]);
        }

        return response()->json([
            'success'                 => false,
            'error'                   => 'Archivo no encontrado en el servidor.',
            'debug_filename_recibido' => $request->input('filename'),
            'debug_ruta_buscada'      => $path,
        ], 404);
    }

    public function apiIndex()
    {
        $files = Storage::disk('public')->files($this->folder());

        $media = array_map(function ($file) {
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            return [
                'url'       => asset('storage/' . $file),
                'name'      => basename($file),
                'is_image'  => in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp']),
                'extension' => $extension,
            ];
        }, $files);

        return response()->json(array_reverse($media));
    }
}