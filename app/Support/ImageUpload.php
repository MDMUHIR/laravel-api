<?php

namespace App\Support;

/**
 * One set of rules for every image upload (categories, banners, blogs), so the admin panel
 * behaves the same everywhere and errors say exactly what is wrong.
 */
class ImageUpload
{
    /** Allowed file types (checked from the file content, not just the name). */
    public const TYPES = 'jpg,jpeg,png,gif,webp,avif';

    /** Max size in kilobytes (10 MB). PHP's own upload limit on the server is higher. */
    public const MAX_KB = 10240;

    public static function rules(bool $required): array
    {
        return [$required ? 'required' : 'nullable', 'file', 'mimes:'.self::TYPES, 'max:'.self::MAX_KB];
    }

    /** Friendly messages for a field, e.g. messages('image') or messages('images.*'). */
    public static function messages(string $field): array
    {
        $mb = self::MAX_KB / 1024;

        return [
            "$field.required" => 'Please choose an image.',
            "$field.file" => 'The image did not upload. Please try again.',
            "$field.uploaded" => "The image failed to upload. Use a file smaller than {$mb} MB.",
            "$field.mimes" => 'The image must be a JPG, PNG, GIF, WEBP or AVIF file (iPhone HEIC photos are not supported, export them as JPG).',
            "$field.max" => "The image is too large. Maximum size is {$mb} MB.",
        ];
    }
}
