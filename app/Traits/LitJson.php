<?php

namespace App\Traits;

use Illuminate\Contracts\Filesystem\FileNotFoundException;
use Illuminate\Support\Facades\File;
use JsonException;

trait LitJson
{
    protected function litJson(string $json): object
    {
        try {
            $data = json_decode(File::get(storage_path("app/public/json/{$json}.json")), flags: JSON_THROW_ON_ERROR);
            if (! is_object($data)) {
                throw new JsonException("Format inattendu pour {$json}.json");
            }

            return $data;
        } catch (FileNotFoundException|JsonException $error) {
            report($error);
            abort(503, 'Le contenu de cette rubrique est momentanément indisponible.');
        }
    }
}
