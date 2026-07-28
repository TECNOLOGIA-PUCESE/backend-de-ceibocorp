<?php
/*
 * Trait to handle Cloudinary uploads
 */
namespace App\Traits;

use App\Models\TransferImage;
use Cloudinary\Cloudinary;

trait HasCloudinary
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

    private function uploadTransferImages($transferId, $userId, $images, $description = null)
    {
        $cloudinary = $this->getCloudinary();
        $uploaded = [];

        foreach ($images as $image) {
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
                'transfer_id' => $transferId,
                'user_id'     => $userId,
                'public_id'   => $result['public_id'],
                'url'         => $result['secure_url'],
                'description' => $description,
            ]);

            $uploaded[] = $transferImage;
        }

        return $uploaded;
    }
}
