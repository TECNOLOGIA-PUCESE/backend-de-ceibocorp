<?php

namespace App\Http\Controllers;

use App\Models\Transfer;
use App\Models\TransferImage;
use Illuminate\Http\Request;
use Cloudinary\Cloudinary;
use Illuminate\Support\Facades\Log;

class TransferImageController extends Controller
{
    private function getCloudinary(): Cloudinary
    {
        return new Cloudinary([
            'cloud' => [
                'cloud_name' => config('services.cloudinary.cloud_name', env('CLOUDINARY_CLOUD_NAME')),
                'api_key'    => config('services.cloudinary.api_key', env('CLOUDINARY_API_KEY')),
                'api_secret' => config('services.cloudinary.api_secret', env('CLOUDINARY_API_SECRET')),
            ],
            'url' => [
                'secure' => true,
            ],
            'api' => [
                'verify_ssl' => false,
            ],
        ]);
    }

    public function index($transferId)
    {
        Transfer::findOrFail($transferId);

        return response()->json(
            TransferImage::with('user:id,name')
                ->where('transfer_id', $transferId)
                ->get()
        );
    }

    public function store(Request $request, $transferId)
    {
        $auth     = auth()->user();
        $transfer = Transfer::findOrFail($transferId);

        if (
            !$auth->isSuperAdmin() &&
            $auth->headquarter_id !== $transfer->from_headquarter_id &&
            $auth->headquarter_id !== $transfer->to_headquarter_id
        ) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $estadosPermitidos = ['approved', 'in_transport', 'completed'];
        if (!in_array($transfer->status, $estadosPermitidos)) {
            return response()->json([
                'message' => "No se pueden subir imágenes en estado '{$transfer->status}'"
            ], 422);
        }

        $request->validate([
            'images'      => 'required|array|min:1|max:5',
            'images.*'    => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'description' => 'nullable|string|max:255',
        ]);

        $uploaded = [];

        try {
            $cloudinary = $this->getCloudinary();

            foreach ($request->file('images') as $image) {
                $result = $cloudinary->uploadApi()->upload(
                    $image->getRealPath(),
                    [
                        'folder'         => "plant-inventory/transfers/{$transferId}",
                        'transformation' => [
                            ['quality' => 'auto', 'fetch_format' => 'auto'],
                        ],
                    ]
                );

                $transferImage = TransferImage::create([
                    'transfer_id' => $transfer->id,
                    'user_id'     => $auth->id,
                    'public_id'   => $result['public_id'],
                    'url'         => $result['secure_url'],
                    'description' => $request->input('description'),
                ]);

                $uploaded[] = $transferImage->load('user:id,name');
            }
        } catch (\Exception $e) {
            Log::error('TransferImageController@store failed', [
                'transfer_id' => $transferId,
                'user_id'     => $auth->id,
                'message'     => $e->getMessage(),
                'trace'       => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Error al subir imágenes: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'message' => count($uploaded) . ' imagen(es) subida(s) correctamente',
            'images'  => $uploaded,
        ], 201);
    }

    public function destroy($transferId, $imageId)
    {
        $auth  = auth()->user();
        $image = TransferImage::where('transfer_id', $transferId)
            ->findOrFail($imageId);

        if (!$auth->isSuperAdmin() && $image->user_id !== $auth->id) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $cloudinary = $this->getCloudinary();
        $cloudinary->uploadApi()->destroy($image->public_id);

        $image->delete();

        return response()->noContent();
    }
}
