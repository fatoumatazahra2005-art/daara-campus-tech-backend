<?php

namespace App\Http\Resources;

use App\Http\Resources\Apprenant\Presenteur;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AbonnementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'statut' => $this->whenLoaded('statut', function () {
                return [
                    'id' => $this->statut->id,
                    'value' => $this->statut->value,
                    'description' => $this->statut->description,
                ];
            }),

            'credits_hors_ligne' => $this->credits_hors_ligne,
            'date_resiliation' => $this->date_resiliation?->format('Y-m-d'),

            'apprenant' => $this->whenLoaded('apprenant', function () {
                return [
                    'id' => $this->apprenant->id,

                    'utilisateur' => $this->apprenant->relationLoaded('utilisateur')
                        ? [
                            'id' => $this->apprenant->utilisateur->id,
                            'nom' => $this->apprenant->utilisateur->nom,
                            'prenom' => $this->apprenant->utilisateur->prenom,
                            'email' => $this->apprenant->utilisateur->email,
                            'telephone' => $this->apprenant->utilisateur->telephone,
                        ]
                        : null,
                ];
            }),

            // Formule prévue pour la prochaine période payante.
            'formule' => $this->whenLoaded('formule', function () {
                return $this->formule
                    ? Presenteur::formule($this->formule)
                    : null;
            }),

            'formule_prochaine_periode' => $this->whenLoaded('formule', function () {
                return $this->formule
                    ? Presenteur::formule($this->formule)
                    : null;
            }),

            // Période actuellement en cours, avec sa formule réelle.
            'periode_en_cours' => Presenteur::abonnement($this->resource)['periode_en_cours'],

            // Historique des périodes avec leur formule respective.
            'periodes' => $this->whenLoaded('periodes', function () {
                return $this->periodes
                    ->map(fn ($periode) => Presenteur::periode($periode))
                    ->values()
                    ->all();
            }),

            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
