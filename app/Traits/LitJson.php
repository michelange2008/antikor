<?php

namespace App\Traits;

use Illuminate\Support\Facades\File;

trait LitJson
{
    public function litJson(string $json): mixed
    {
        $path = storage_path("app/public/json/{$json}.json");

        return json_decode(File::get($path), flags: JSON_THROW_ON_ERROR);
    }
}
