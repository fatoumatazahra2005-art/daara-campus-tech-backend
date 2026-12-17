<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Table abonnements. */
class Abonnement extends Model
{
    protected $table = 'abonnements';

    protected $fillable = [
        'statut_id',
        'credits_hors_ligne',
        'date_resiliation',
        'apprenant_id',
        'formule_id',
    ];

    protected $casts = [
        'date_resiliation' => 'date',
    ];

    public function statut(): BelongsTo
    {
        return $this->belongsTo(CodeList::class, 'statut_id');
    }

    public function aStatut(string ...$statuts): bool
    {
        return in_array($this->statut?->value, $statuts, true);
    }

    public function apprenant(): BelongsTo
    {
        return $this->belongsTo(Apprenant::class, 'apprenant_id');
    }

    public function formule(): BelongsTo
    {
        return $this->belongsTo(FormuleAbonnement::class, 'formule_id');
    }

    public function periodes(): HasMany
    {
        return $this->hasMany(PeriodeAbonnement::class, 'abonnement_id')->orderBy('numero');
    }

    public function telechargements(): HasMany
    {
        return $this->hasMany(Telechargement::class, 'abonnement_id');
    }

    public function dernierePeriode(): HasOne
    {
        return $this->hasOne(PeriodeAbonnement::class, 'abonnement_id')->latestOfMany('numero');
    }
    /** Période qui contient aujourd'hui (null si aucune). */
    public function periodeEnCours(): ?PeriodeAbonnement
    {
        return $this->periodes
            ->first(fn ($p) => $p->date_debut->lte(today()) && $p->date_fin->gte(today()));
    }

    /** Statut fiable même si le cron n'est pas encore passé. */
    public function getStatutEffectifAttribute(): ?string
    {
        $statut = $this->statut?->value;

        if (in_array($statut, ['ACTIF', 'RESILIE'], true)) {
            $derniere = $this->periodes->last();

            if ($derniere && $derniere->date_fin->lt(today())) {
                return 'EXPIRE';
            }
        }

        return $statut;
    }
}
