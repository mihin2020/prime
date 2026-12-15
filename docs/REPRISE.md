# Reprise du projet PRIME RISE ACADEMY

État au 14/12/2026. Première cohorte : 11/01/2027. Rien n'est commité depuis `dd1b401`.

## Démarrer

```powershell
pwsh scripts/serve.ps1          # site sur http://localhost:8000 + envoi des e-mails en attente
npx vue-tsc --noEmit            # vérification des types
npm run build                   # construction du site (obligatoire pour voir un changement d'écran)
vendor/bin/pest                 # tests (environ 12 minutes)
vendor/bin/pint --dirty         # mise en forme PHP
```

Pile : Laravel 13, Inertia 3, Vue 3.5 + TypeScript, Tailwind 4, MySQL. Un module par dossier dans `app/Modules`.
Cahier des charges : `docs/cdc-v1.1.txt`. Maquettes : `docs/maquettes/`.

## Règles demandées

- Tout en français simple ; identité bleu marine et or.
- Aucun mouvement automatique (carrousels, vagues) ; les effets au survol sont gardés ; images affichées en entier.
- Administration simple, sans superflu.
- « Nom » et « Prénom » toujours séparés.
- Tout le site modifiable comme avec Elementor Pro : pages existantes, en-tête, pied de page et nouvelles pages.

## Terminé

- Accueil Académie figé ; modules en cartes ; coupons, support, missions et prospects retirés (copie des écrans dans `storage/app/retrait/`).
- Devis de bout en bout ; logo modifiable dans les paramètres (`app/Core/Settings/Branding.php`).
- E-mails par SMTP (`.env`), compte avec mot de passe provisoire (`app/Notifications/AccountCreated.php`), première connexion (`FirstPasswordController`), mot de passe oublié en français.
- Menu « Formateurs », profil sans sessions actives, double authentification facultative.
- Connexion et inscription refaites ; pays par drapeau (`CountrySelect.vue`, `PhoneInput.vue`, `resources/js/lib/countries.ts`).
- Choix FR/EN mémorisé (`LocaleController`, `SetLocale`, `LanguageSwitch.vue`) ; textes traduits (voir plus bas).
- Paiement : téléphone avec drapeau ; pied de page : menu réglable dans l'administration.

## Constructeur de pages (terminé)

- Serveur : `app/Modules/Constructeur/` ; `catalog.json` = source unique des 55 widgets (champs, valeurs par défaut, style).
- Écran : `resources/js/components/constructeur/` (canevas, `BlockRenderer.vue`, `blocks.ts`, `style.ts`, `BuilderRegion.vue`, `DomText.ts`) et pages `Admin/Constructeur/{Index,Edit}.vue`. Toutes les pages du site sont modifiables en entier ; on peut créer une page avec tous les widgets.
- `?constructeur=body|header|footer` : canevas d'édition (seul cas où le site accepte l'affichage en cadre).
- Menus « principal » et « pied de page » : `Menu` / `MenuStore`, affichés par `SiteHeader.vue` et `SiteFooter.vue`.

## Quiz, médias et protection (terminé)

- **Médias** : un lien YouTube/Vimeo collé dans le contenu devient une vidéo ; « Ajouter un média » (`MediaDialog.vue`, `lib/video.ts`, `RichText.vue`).
- **Réglages du quiz** (en français, comme Tutor LMS) : périmètre, ordre des questions (défini, aléatoire, croissant, décroissant), note de passage 80 % par défaut, durée, disposition « Question unique » ou « Page entière », masquer « Précédent », masquer le numéro. Migration `2026_12_14_000400`.
- **14 types de questions** : Vrai/Faux, Choix unique, Choix multiple, Réponse courte, Rédaction (corrigée à la main), Remplir les espaces, Correspondance, Réponse en image, Mise en ordre (« Commander »), Marquage d'image, Curseur (Range), Épingle (Pin), Graphique, Puzzle. Code : `Enums/QuestionType.php`, `Services/QuestionKinds.php`, `components/quiz/*`. Migration `2026_12_14_000500` (colonne `review` des tentatives). Correction des rédactions : `GradingController::reviewQuiz`, page `Corrections.vue`.
- **Protection en mode apprenant** : `lib/contentGuard.ts` + classes `.guarded` / `.watermark` de `app.css` (copier, couper, clic droit, glisser, impression, raccourcis, PrintScreen, flou quand la fenêtre perd le focus, filigrane nom + e-mail). **Limite** : aucun site ne peut empêcher une capture d'écran faite par le système ou un autre appareil ; les pièces jointes restent téléchargeables.
- Tests : `QuizReglagesTest`, `QuestionTypesTest` (11 réussis).

## Traduction anglaise (faite, à compléter au fil de l'eau)

- `lib/en.ts` (dictionnaire), `lib/en-content.ts` (contenu de démonstration), `lib/translate-patterns.ts` (dates, compteurs, « Question X sur Y »), `lib/translate.ts` (moteur ; textes manquants consignés dans `localStorage` clé `i18n-missing`).
- Écran « Traductions » (`/admin/traductions`) pour les textes saisis en base.
- Pages publiques contrôlées en anglais. **Non contrôlés** : espace apprenant et administration.
- E-mails et documents officiels restent en français.

## Suivi de toutes les demandes

| Demande | État |
|---|---|
| Première section d'accueil refaite, image entière, sans mouvement | Fait pour Institutionnel et Académie ; autres accueils à traiter |
| Modules en cartes, 3 par ligne au moins | Fait, à contrôler à l'écran |
| Supprimer coupons, support, missions, prospects | Fait |
| Devis fonctionnel | Fait, tests réussis ; à essayer à l'écran |
| Logo modifiable | Fait ; à contrôler dans l'en-tête, les PDF et l'icône d'onglet |
| E-mail configuré dans le code | Fait ; connexion vérifiée, aucun e-mail réel envoyé |
| Plusieurs formateurs, e-mail avec mot de passe | Fait, tests réussis ; à essayer avec une vraie adresse |
| Mot de passe oublié | Fait ; à essayer avec une vraie adresse |
| Sessions actives retirées, 2FA facultative | Fait |
| Nom et prénom séparés | Fait |
| Connexion et inscription refaites, pays par drapeau | Fait sur ordinateur ; mobile à contrôler |
| Français / anglais | Fait pour le site public ; apprenant et admin à contrôler |
| Constructeur façon Elementor Pro | Fait |
| Toutes les pages modifiables en entier | Fait |
| Vidéo YouTube collée, « Ajouter un média » | Fait |
| Réglages du quiz et 14 types de questions | Fait |
| Pas de copie ni de capture en mode apprenant | Fait (capture système impossible à bloquer) |

## Autres tâches restantes

### Mouvements automatiques
Figés : `HeroDigital.vue` (mot fixe), `TestimonialsCarousel.vue` (liste à faire glisser, sans défilement), `ApproachSteps.vue` (affichage fixe). `FeaturedCohort.vue` n'a qu'un compte à rebours : rien à figer.

### Petits compléments
- **Classe en direct** = type de leçon dans les cours (bouton « + Classe en direct » du programme) : lien de visioconférence (Zoom, Meet, Teams…), début + durée, replay YouTube/Vimeo ajouté après coup (colonne `video_url`). Le lien ne part jamais au navigateur : bouton « Rejoindre » (route `apprenant.courses.lessons.join`) actif de 15 min avant à la fin, qui enregistre la présence (leçon terminée) puis redirige. Après la séance : replay et « Marquer comme terminée ». 
  - **Réunion automatique** (case dans l'éditeur du programme, `Cours/Services/LessonMeetings`) : `MeetingService::createForLesson/rescheduleLesson/cancelLesson` crée la réunion chez le pilote actif (Zoom, **Google Meet**, simulateur), pose le lien sur la leçon et rattache `live_meetings.course_lesson_id`. La présence est alors **relevée automatiquement** (`AttendanceProcessor::processLesson` : minutes ≥ seuil % de la durée, 70 % par défaut → leçon validée) ; le clic « Rejoindre » ne valide plus. Avec un lien collé à la main, la présence reste celle du clic.
  - Relevé : webhook Zoom (`meeting.ended`) **ou** commande `liveclass:process-attendance` (toutes les 10 min, `AttendancePoller`, nécessaire pour Google Meet qui n'a pas de webhook). Enregistrements : `liveclass:sync-recordings` (pose `course_lessons.live_recording_url`, affiché à l'apprenant).
  - **Google Meet** (`GoogleMeetProvider`) : événement Google Agenda avec `conferenceData` ; présence via l'API Meet v2 (`conferenceRecords`, `participants`, `participantSessions`). Réglages `google_client_id`, `google_client_secret`, `google_refresh_token` (secrets chiffrés) dans Admin > Classes en direct > Configuration. **Non testé contre le vrai Google** (tests avec `Http::fake`). Google ne donne pas l'e-mail des participants : rapprochement par nom puis à la main (page formateur « Classes en direct », route `formateur.live.resolve`). Présence et enregistrements demandent un compte Google Workspace et la portée `meetings.space.readonly`.
  - Tests : `ClasseEnDirectTest`, `LiveClass/ClasseEnDirectAutoTest`.
- Page formateur « Classes en direct » (`LiveClass/InstructorController`) : séances des cohortes + classes en direct de ses cours, avec rapprochement des participants non reconnus. La page Coaching du formateur a été retirée (décision du 2026-12-15) ; le module « Services métier » reste désactivé tant qu'aucun coaching n'est vendu.
- Renommer « Cours en ligne » en « Cours en ligne » pour éviter la confusion avec les programmes (à valider).
- `.env.example` : mettre les vraies valeurs attendues (MySQL, français, SMTP sans mot de passe).

### Avant la mise en ligne du 11/01/2027
- **Paiement** : seuls existent le virement, les espèces et un mobile money **simulé**. Brancher un vrai prestataire (nouvelle classe dans `app/Modules/Commerce/Gateways/`) et désactiver la simulation.
- **Zoom / Google Meet** : `ZoomProvider` et `GoogleMeetProvider` existent ; renseigner les identifiants réels (Admin > Classes en direct > Configuration) et choisir le pilote à la place du mode simulé.
- **Assistant IA** : en mode simulé ; le configurer ou le désactiver.
- Remplacer les témoignages et données de démonstration ; changer les comptes de démonstration.
- Sécurité : ajouter la politique CSP (`SecurityHeaders.php`), `APP_DEBUG=false`.
- Serveur : `php artisan queue:work` en permanence (e-mails) et `php artisan schedule:run` chaque minute (rappels, relances, abonnements, import des devis).
- Changer le mot de passe de la messagerie (il a été partagé dans une conversation) ; envisager une adresse d'expédition au nom de PRIME RISE.
- Synchroniser les rôles et permissions en base après les retraits de modules.

### Vérifications à faire
- À l'écran, en 1440 px et 375 px : accueil, inscription, choix du mot de passe, modules, paramètres, formateurs, profil, devis, éditeur.
- Suite de tests complète : elle n'a pas été relancée en entier depuis les derniers changements.
- Nouveaux tests : pages du site, aperçu privé, modèles enregistrés, CSS refusé, duplication, langue, inscription avec pays.

## Pièges connus

- Un `<dialog>` natif ouvert avec `showModal()` passe au-dessus de tout z-index : toute fenêtre ouverte depuis un tel dialogue doit être placée à l'intérieur (voir `MediaDialog.vue`, cible du Teleport).
- Ne pas écrire `'{{'` dans une expression de gabarit Vue.
- Le chargement différé des relations Eloquent est interdit : utiliser `with()`.
- Ne pas modifier de PHP pendant que les tests tournent.
- `.env` contient des secrets : il est ignoré par git, ne pas le copier ailleurs.
- Pest : le premier test d'un fichier peut mettre 30 à 70 s à démarrer (ce n'est pas un blocage) ; ne jamais lancer deux Pest en même temps sur `prime_test`.
- `data` est un nom réservé par `useForm` d'Inertia : ne pas l'utiliser comme champ de formulaire.

## Connexion et inscription par Google (SEC-AUTH-09, 2026-12-20)

- Apprenants uniquement. Flux OAuth 2.0 + PKCE écrit à la main (pas de Socialite) : `app/Core/Auth/GoogleLogin.php` (URL, échange du code, profil) et `app/Http/Controllers/Auth/GoogleController.php` (`/auth/google`, `/auth/google/callback`, 404 tant que le réglage est inactif).
- Réglages : Admin > Paramètres > « Connexion avec Google » (`google_login_enabled`, `google_login_client_id`, `google_login_client_secret` chiffré). Colonne `users.google_id`.
- Règles : e-mail Google vérifié obligatoire ; comptes personnel, formateur et organisation refusés (mot de passe + 2FA) ; compte jamais vérifié lié → mot de passe supprimé ; 2FA de l'apprenant respectée (`login.id` Fortify) ; inscription = rôle `student`, e-mail vérifié, pays BF, sans mot de passe.
- Boutons : `components/ui/GoogleButton.vue` sur `Auth/Login.vue` et `Auth/Register.vue`. Tests : `tests/Feature/Auth/ConnexionGoogleTest.php` (réponses Google simulées). **Jamais essayé contre le vrai Google.**
- Guides : `docs/GOOGLE-CONNEXION.md` (projet Google « Externe ») et `docs/GOOGLE-MEET.md` (projet « Interne ») : deux projets Google Cloud distincts.
