<?php

namespace App\Http\Requests\Cours;

use Illuminate\Foundation\Http\FormRequest;

class ProjetGuideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $requis = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'titre' => [$requis, 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'image_resultat' => ['nullable', 'string', 'max:500'],
            'etapes' => [
                $this->isMethod('POST') ? 'required' : 'sometimes',
                'array',
                'min:1',
            ],

            'etapes.*.consigne' => ['required', 'string'],
            'etapes.*.code_depart' => ['nullable', 'string'],
            'etapes.*.tests_attendus' => ['nullable', 'string'],
            'etapes.*.chapitre_id' => [
                'required',
                'integer',
                'exists:chapitres,id',
            ],
        ];
    }
}
