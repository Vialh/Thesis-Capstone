<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class DecodableProductImage implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('Choose a valid JPG, PNG or WebP image.');

            return;
        }

        $bytes = $value->get();
        $size = @getimagesizefromstring($bytes);
        if (! $size || ! in_array($size['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $fail('Choose a valid JPG, PNG or WebP image.');

            return;
        }

        // Bound decoded memory before passing compressed input to GD.
        if ($size[0] > 8192 || $size[1] > 8192 || $size[0] * $size[1] > 16000000) {
            $fail('Choose an image no larger than 16 megapixels and 8,192 pixels on either side.');

            return;
        }

        if (! function_exists('imagecreatefromstring')) {
            $fail('Image uploads are temporarily unavailable. Contact the shop administrator.');

            return;
        }

        // Header inspection alone also accepts truncated images. Decode the actual pixels.
        $warning = false;
        set_error_handler(static function () use (&$warning): bool {
            $warning = true;

            return true;
        }, E_WARNING);
        try {
            $image = imagecreatefromstring($bytes);
        } finally {
            restore_error_handler();
        }
        if ($image === false || $warning) {
            $fail('This image is incomplete or damaged. Choose another JPG, PNG or WebP image.');
        }
        unset($image);
    }
}
