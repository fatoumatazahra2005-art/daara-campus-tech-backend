<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @yield('rafraichir')

    <title>Simulateur opérateur — Dara Campus Tech</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #E9EDF3;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            color: #1B1F2A;
            padding: 15px;
        }

        /* =====================================================
           Samsung Galaxy A15
           Écran 6,5" Super AMOLED, 1080 × 2340 (19,5:9)
           Viewport CSS : 384 × 832 px
           ===================================================== */

        /* Boîtier */
        .telephone {
            position: relative;
            flex-shrink: 0;
            width: 404px;               /* 384 + 2 × 10 */
            height: 862px;              /* 832 + 14 haut + 16 bas */
            padding: 14px 10px 16px;

            background: #1c1d22;        /* dos et tranche : bleu nuit */
            border-radius: 46px;
            box-shadow:
                inset 0 0 0 2px #34363d,
                0 25px 55px rgba(0, 0, 0, .28);
        }

        /* Bouton d'alimentation (côté droit) */
        .telephone::before {
            content: "";
            position: absolute;
            right: -4px;
            top: 210px;
            width: 4px;
            height: 64px;
            background: #34363d;
            border-radius: 0 3px 3px 0;
        }

        /* Touches de volume (côté droit, au-dessus de l'alimentation) */
        .telephone::after {
            content: "";
            position: absolute;
            right: -4px;
            top: 118px;
            width: 4px;
            height: 76px;
            background: #34363d;
            border-radius: 0 3px 3px 0;
        }

        /* Écran */
        .ecran {
            position: relative;
            width: 384px;
            height: 832px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: #fff;
            border-radius: 34px;
        }

        /* Encoche en goutte (Infinity-U) avec la caméra frontale */
        .goutte {
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 30px;
            height: 22px;
            background: #0d0d10;
            border-radius: 0 0 16px 16px;
            z-index: 10;
        }

        .goutte::after {
            content: "";
            position: absolute;
            top: 5px;
            left: 50%;
            transform: translateX(-50%);
            width: 9px;
            height: 9px;
            background: radial-gradient(circle at 35% 35%, #3b4a7a 0, #12142a 60%, #05060d 100%);
            border-radius: 50%;
        }

        /* Barre d'état Android (heure à gauche, icônes à droite) */
        .barre {
            display: flex;
            justify-content: space-between;
            align-items: center;
            min-height: 34px;
            padding: 8px 22px 4px 24px;
            font-size: 13px;
            font-weight: 600;
            background: #fff;
            color: #1B1F2A;
        }

        .icones-etat {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 700;
        }

        .signal {
            display: inline-flex;
            align-items: flex-end;
            gap: 1.5px;
            height: 11px;
        }

        .signal i {
            display: block;
            width: 3px;
            background: #1B1F2A;
            border-radius: 1px;
        }

        .signal i:nth-child(1) { height: 4px; }
        .signal i:nth-child(2) { height: 6px; }
        .signal i:nth-child(3) { height: 8px; }
        .signal i:nth-child(4) { height: 11px; }

        .batterie {
            position: relative;
            width: 20px;
            height: 10px;
            border: 1.5px solid #1B1F2A;
            border-radius: 3px;
        }

        .batterie::before {
            content: "";
            position: absolute;
            inset: 1px;
            right: 4px;
            background: #1B1F2A;
            border-radius: 1px;
        }

        .batterie::after {
            content: "";
            position: absolute;
            right: -4px;
            top: 2px;
            width: 2px;
            height: 4px;
            background: #1B1F2A;
            border-radius: 0 1px 1px 0;
        }

        /* En-tête de l'application */
        .entete {
            padding: 18px 22px 22px;
            color: #fff;
        }

        .entete h1 {
            margin: 0;
            font-size: 20px;
        }

        .entete p {
            margin: 4px 0 0;
            opacity: .85;
            font-size: 13px;
        }

        /* Zone principale de l'écran */
        .contenu {
            flex: 1;
            padding: 18px 18px 24px;
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        .contenu::-webkit-scrollbar {
            width: 4px;
        }

        .contenu::-webkit-scrollbar-thumb {
            background: #CBD2DD;
            border-radius: 10px;
        }

        /* Cartes */
        .carte {
            border: 1px solid #E3E7EE;
            border-radius: 18px;
            padding: 14px;
            margin-bottom: 12px;
            display: block;
            text-decoration: none;
            color: inherit;
        }

        .carte:hover {
            border-color: #9AA4B5;
        }

        /* Pastilles */
        .pastille {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 99px;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
        }

        /* Montants */
        .montant {
            font-size: 26px;
            font-weight: 900;
            margin: 6px 0 2px;
        }

        .gris {
            color: #6B7385;
            font-size: 13px;
        }

        /* Formulaires */
        label {
            display: block;
            font-weight: 700;
            font-size: 13px;
            margin-bottom: 6px;
        }

        input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #CBD2DD;
            border-radius: 14px;
            font-size: 16px;
            outline: none;
        }

        button,
        input {
            font-family: inherit;
        }

        input:focus {
            border-color: #7B61A8;
            box-shadow: 0 0 0 3px rgba(123, 97, 168, .12);
        }

        /* Code de confirmation */
        .code {
            letter-spacing: 12px;
            text-align: center;
            font-size: 24px;
            font-weight: 800;
        }

        /* Boutons */
        .btn {
            width: 100%;
            padding: 13px;
            border: 0;
            border-radius: 14px;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            margin-top: 10px;
        }

        .btn-principal {
            color: #fff;
        }

        .btn-secondaire {
            background: #F1F3F7;
            color: #C62828;
        }

        /* Liens */
        .lien {
            background: none;
            border: 0;
            color: #6B7385;
            text-decoration: underline;
            cursor: pointer;
            font-size: 13px;
            padding: 0;
        }

        /* Messages */
        .message {
            background: #E8F7EF;
            color: #146C43;
            border-radius: 14px;
            padding: 10px 12px;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 14px;
        }

        .erreur {
            color: #C62828;
            font-size: 13px;
            font-weight: 700;
            margin-top: 6px;
        }

        /* État vide */
        .vide {
            text-align: center;
            color: #6B7385;
            padding: 40px 10px;
        }

        /* Pied de l'écran */
        .note {
            text-align: center;
            font-size: 11px;
            color: #8A93A5;
            padding: 0 18px 8px;
            margin: 0;
            background: #fff;
        }

        /* Barre de navigation Samsung à 3 boutons : récents, accueil, retour */
        .navigation {
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 64px;
            background: #fff;
        }

        .nav-recents {
            display: flex;
            gap: 3px;
        }

        .nav-recents i {
            display: block;
            width: 3px;
            height: 14px;
            background: #1B1F2A;
            border-radius: 2px;
        }

        .nav-accueil {
            width: 14px;
            height: 14px;
            border: 2.5px solid #1B1F2A;
            border-radius: 50%;
        }

        .nav-retour {
            width: 10px;
            height: 10px;
            border-left: 2.5px solid #1B1F2A;
            border-bottom: 2.5px solid #1B1F2A;
            transform: rotate(45deg);
            border-radius: 1px;
        }

        /* Sur un vrai téléphone : plein écran, sans le cadre */
        @media (max-width: 420px) {
            body {
                padding: 0;
                min-height: 100dvh;
            }

            .telephone {
                width: 100%;
                height: 100dvh;
                padding: 0;
                border-radius: 0;
                background: #fff;
                box-shadow: none;
                zoom: 1 !important;
            }

            .telephone::before,
            .telephone::after,
            .goutte {
                display: none;
            }

            .ecran {
                width: 100%;
                height: 100%;
                border-radius: 0;
            }
        }
    </style>
</head>

<body>

<div class="telephone" id="telephone">
    <div class="ecran">

        <!-- Encoche en goutte -->
        <div class="goutte"></div>

        <!-- Barre d'état -->
        <div class="barre">
            <span>{{ now()->format('H:i') }}</span>
            <span class="icones-etat">
                4G
                <span class="signal"><i></i><i></i><i></i><i></i></span>
                <span class="batterie"></span>
            </span>
        </div>

        <!-- Contenu de la page -->
        @yield('contenu')

        <!-- Pied de page -->
        <p class="note">
            Simulateur d’opérateur — environnement de démonstration
        </p>

        <!-- Navigation Samsung à 3 boutons -->
        <div class="navigation">
            <span class="nav-recents"><i></i><i></i><i></i></span>
            <span class="nav-accueil"></span>
            <span class="nav-retour"></span>
        </div>

    </div>
</div>

<script>
    // Réduit le téléphone pour qu'il tienne en entier dans la fenêtre du navigateur (bureau uniquement).
    (function () {
        var tel = document.getElementById('telephone');

        function ajuster() {
            if (window.innerWidth <= 420) {
                tel.style.zoom = 1;
                return;
            }

            var echelle = Math.min(
                1,
                (window.innerHeight - 30) / tel.offsetHeight,
                (window.innerWidth - 30) / tel.offsetWidth
            );

            tel.style.zoom = echelle;
        }

        window.addEventListener('resize', ajuster);
        ajuster();
    })();
</script>

</body>
</html>
