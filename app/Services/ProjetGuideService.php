<?php

namespace App\Services;

use App\Exceptions\RegleMetierException;
use App\Models\Chapitre;
use App\Models\Cours;
use App\Models\EtapeProjetGuide;
use App\Models\ProjetGuide;

use Illuminate\Support\Facades\DB;

/**
 * Projet guidé (fil rouge) porté par un cours, avec ses étapes. Il fait partie de la création du cours.
 * Règle 3 : tant que le cours n'a jamais été publié, le projet et ses étapes se suppriment réellement ;
 * une fois le cours publié, supprimer() les désactive (actif = false) : les progressions des apprenants
 * sont conservées. activer() / desactiver() passent par ActivationContenuService (mêmes contrôles).
 */
class ProjetGuideService
{
    public function __construct(
        private readonly CoursService $cours,
        private readonly ActivationContenuService $activation,
    ) {
    }

    public function creer(Cours $cours, array $donnees): ProjetGuide
    {
        return DB::transaction(function () use ($cours, $donnees) {

            // 1. Récupérer les étapes envoyées avec le projet.
            $etapes = $donnees['etapes'];

            // 2. Créer le projet guidé.
            $projet = ProjetGuide::create([
                'titre' => $donnees['titre'],
                'description' => $donnees['description'] ?? null,
                'image_resultat' => $donnees['image_resultat'] ?? null,
                'cours_id' => $cours->id,
            ]);

            // 3. Créer chaque étape.
            foreach ($etapes as $index => $donneesEtape) {

                // Vérifier que le chapitre appartient bien au cours.
                $this->exigerChapitreDuCours(
                    $cours,
                    (int) $donneesEtape['chapitre_id']
                );

                EtapeProjetGuide::create([
                    'consigne' => $donneesEtape['consigne'],
                    'code_depart' => $donneesEtape['code_depart'] ?? null,
                    'tests_attendus' => $donneesEtape['tests_attendus'] ?? null,
                    'ordre' => $index + 1,
                    'projet_guide_id' => $projet->id,
                    'chapitre_id' => $donneesEtape['chapitre_id'],
                ]);
            }

            // 4. Marquer le cours comme modifié.
            $this->cours->marquerModifie($cours);

            // 5. Retourner le projet avec ses étapes.
            return $projet->refresh()->load('etapes');
        });
    }

    public function modifier(ProjetGuide $projet, array $donnees): ProjetGuide
    {
        return DB::transaction(function () use ($projet, $donnees) {
            $projet->update(array_intersect_key($donnees, array_flip(['titre', 'description', 'image_resultat'])));

            // Mêmes données renvoyées : pas de modification, pas de revalidation.
            if ($projet->wasChanged()) {
                $this->cours->marquerModifie($projet->cours);
            }

            return $projet->refresh();
        });
    }

    /**
     * ProjetGuide.supprimer() : suppression réelle si le cours n'a jamais été publié ;
     * sinon, équivaut à desactiver().
     *
     * @return string « supprime » ou « desactive »
     */
    public function supprimer(ProjetGuide $projet): string
    {
        $cours = $projet->cours;

        if ($cours->date_publication !== null) {
            $this->activation->desactiver($projet);

            return 'desactive';
        }

        DB::transaction(function () use ($projet, $cours) {
            $projet->delete();
            $this->cours->marquerModifie($cours);
        });

        return 'supprime';
    }

    public function activer(ProjetGuide $projet): ProjetGuide
    {
        return $this->activation->activer($projet)->load('etapes');
    }

    public function desactiver(ProjetGuide $projet): ProjetGuide
    {
        return $this->activation->desactiver($projet)->load('etapes');
    }

    public function ajouterEtape(ProjetGuide $projet, array $donnees): EtapeProjetGuide
    {
        return DB::transaction(function () use ($projet, $donnees) {
            $this->exigerChapitreDuCours($projet->cours, (int) $donnees['chapitre_id']);

            $etape = EtapeProjetGuide::create([
                'consigne' => $donnees['consigne'],
                'code_depart' => $donnees['code_depart'] ?? null,
                'tests_attendus' => $donnees['tests_attendus'] ?? null,
                'ordre' => (int) EtapeProjetGuide::where('projet_guide_id', $projet->id)->max('ordre') + 1,
                'projet_guide_id' => $projet->id,
                'chapitre_id' => $donnees['chapitre_id'],
            ]);

            $this->cours->marquerModifie($projet->cours);

            return $etape->refresh();
        });
    }

    public function modifierEtape(EtapeProjetGuide $etape, array $donnees): EtapeProjetGuide
    {
        return DB::transaction(function () use ($etape, $donnees) {
            $cours = $etape->projetGuide->cours;

            if (isset($donnees['chapitre_id'])) {
                $this->exigerChapitreDuCours($cours, (int) $donnees['chapitre_id']);
            }

            $etape->update(array_intersect_key($donnees, array_flip(['consigne', 'code_depart', 'tests_attendus', 'chapitre_id'])));

            // Mêmes données renvoyées : pas de modification, pas de revalidation.
            if ($etape->wasChanged()) {
                $this->cours->marquerModifie($cours);
            }

            return $etape->refresh();
        });
    }

    /**
     * EtapeProjetGuide.supprimer() : suppression réelle si le cours n'a jamais été publié ;
     * sinon, équivaut à desactiver().
     *
     * @return string « supprime » ou « desactive »
     */
    public function retirerEtape(EtapeProjetGuide $etape): string
    {
        $cours = $etape->projetGuide->cours;

        if ($cours->date_publication !== null) {
            $this->activation->desactiver($etape);

            return 'desactive';
        }

        DB::transaction(function () use ($etape, $cours) {
            $etape->delete();
            $this->cours->marquerModifie($cours);
        });

        return 'supprime';
    }

    public function activerEtape(EtapeProjetGuide $etape): EtapeProjetGuide
    {
        return $this->activation->activer($etape);
    }

    public function desactiverEtape(EtapeProjetGuide $etape): EtapeProjetGuide
    {
        return $this->activation->desactiver($etape);
    }

    /** Le chapitre lié à une étape doit appartenir au cours qui porte le projet guidé. */
    private function exigerChapitreDuCours(Cours $cours, int $chapitreId): void
    {
        $appartient = Chapitre::query()
            ->whereKey($chapitreId)
            ->whereHas('module', fn ($q) => $q->where('cours_id', $cours->id))
            ->exists();

        if (! $appartient) {
            throw new RegleMetierException('Le chapitre choisi n\'appartient pas à ce cours.');
        }
    }
    /**
     * Réorganiser toutes les étapes d'un projet guidé.
     *
     * Les étapes actives et inactives sont conservées.
     * Seul leur ordre est modifié.
     *
     * @param array<int, array{id: int, ordre: int}> $donnees
     */
    public function reordonnerEtapes(
        ProjetGuide $projet,
        array $donnees
    ): void {
        DB::transaction(function () use ($projet, $donnees) {

            // Verrouiller le projet pendant la réorganisation.
            $projetVerrouille = ProjetGuide::query()
                ->whereKey($projet->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Récupérer toutes les étapes, actives et inactives.
            $etapesExistantes = EtapeProjetGuide::query()
                ->where('projet_guide_id', $projetVerrouille->id)
                ->lockForUpdate()
                ->get();

            $nombreEtapes = $etapesExistantes->count();

            // Toutes les étapes doivent être envoyées.
            if (count($donnees) !== $nombreEtapes) {
                throw new RegleMetierException(
                    'La réorganisation doit contenir toutes les étapes du projet.'
                );
            }

            $idsEnvoyes = array_map(
                fn ($item) => (int) $item['id'],
                $donnees
            );

            $idsExistants = $etapesExistantes
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            sort($idsEnvoyes);
            sort($idsExistants);

            // Vérifier que toutes les étapes appartiennent à ce projet.
            if ($idsEnvoyes !== $idsExistants) {
                throw new RegleMetierException(
                    'Certaines étapes sont inconnues ou n’appartiennent pas à ce projet.'
                );
            }

            $ordres = array_map(
                fn ($item) => (int) $item['ordre'],
                $donnees
            );

            sort($ordres);

            // Les ordres doivent être exactement 1, 2, 3... N.
            if ($ordres !== range(1, $nombreEtapes)) {
                throw new RegleMetierException(
                    'Les ordres doivent être uniques et consécutifs, de 1 à '
                    . $nombreEtapes . '.'
                );
            }

            // Vérifier si un changement est réellement nécessaire.
            $ordreActuel = $etapesExistantes
                ->pluck('ordre', 'id')
                ->map(fn ($ordre) => (int) $ordre)
                ->all();

            $modifie = false;

            foreach ($donnees as $item) {
                if (
                    ($ordreActuel[(int) $item['id']] ?? null)
                    !== (int) $item['ordre']
                ) {
                    $modifie = true;
                    break;
                }
            }

            if (! $modifie) {
                return;
            }

            /*
             * Utiliser temporairement des ordres supérieurs
             * pour éviter les collisions si une contrainte
             * d'unicité existe sur projet_guide_id + ordre.
             */
            $decalage = max(
                    (int) $etapesExistantes->max('ordre'),
                    $nombreEtapes
                ) + $nombreEtapes + 1;

            foreach ($etapesExistantes as $index => $etape) {
                $etape->update([
                    'ordre' => $decalage + $index,
                ]);
            }

            // Appliquer les nouveaux ordres.
            foreach ($donnees as $item) {
                EtapeProjetGuide::query()
                    ->where('projet_guide_id', $projetVerrouille->id)
                    ->whereKey((int) $item['id'])
                    ->update([
                        'ordre' => (int) $item['ordre'],
                    ]);
            }

            // Le cours doit repasser en validation si nécessaire.
            $this->cours->marquerModifie($projetVerrouille->cours);
        });
    }
}
