<?php

declare(strict_types=1);

namespace App\Http\Requests\Catalogs;

use App\Domain\Catalogs\Models\Face;
use App\Domain\Catalogs\Models\Site;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

/**
 * Alta o edición de un frente dentro de un sitio (CAT-01).
 * Editar un frente es editar su sitio, así que usa los permisos de sitios.
 */
final class FaceRequest extends CatalogRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('update', $this->site());
    }

    protected function editing(): ?Model
    {
        $face = $this->route('face');

        return $face instanceof Face ? $face : null;
    }

    protected function modelClass(): string
    {
        return Site::class;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $unique = (new Unique('faces', 'name'))->where('site_id', $this->site()->id);
        $face = $this->editing();

        return [
            'face_name' => ['required', 'string', 'max:160', $face === null ? $unique : $unique->ignore($face->getKey())],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['face_name' => 'el nombre del frente'];
    }

    /**
     * Datos para SaveFace. El campo se llama face_name en el formulario para
     * no chocar con el nombre del sitio que está en la misma pantalla.
     *
     * @return array{name: string, is_active: bool}
     */
    public function faceData(): array
    {
        return [
            'name' => $this->string('face_name')->toString(),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /**
     * Sitio del frente: el de la ruta al crear o el del frente al editar.
     */
    public function site(): Site
    {
        $face = $this->editing();

        if ($face instanceof Face) {
            return $face->site;
        }

        $site = $this->route('site');
        abort_unless($site instanceof Site, 404);

        return $site;
    }
}
