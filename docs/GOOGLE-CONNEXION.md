# Brancher « Se connecter avec Google » (apprenants)

Durée : environ 20 minutes, une seule fois. Le code est prêt ; il manque les identifiants Google.

À la fin, la page de connexion et la page d'inscription affichent le bouton **Continuer avec Google**. Un visiteur peut s'inscrire ou se connecter en un clic.

> **Important : utilisez un projet Google Cloud différent de celui des classes en direct** (voir `GOOGLE-MEET.md`).
> Ici, l'application doit être **Externe** (les apprenants ont des comptes Gmail personnels). Pour Google Meet, l'application est **Interne** (réservée à l'organisation). Les deux ne peuvent pas cohabiter dans un seul projet.

---

## 1. Créer le projet

1. Ouvrez <https://console.cloud.google.com> avec un compte de l'école (idéalement le même compte dédié que pour Meet).
2. Sélecteur de projet en haut > **Nouveau projet**.
3. Nom : `Prime Rise Academy - Connexion`. **Créer**, puis vérifiez qu'il est bien sélectionné.

Aucune API à activer : la connexion Google n'en a pas besoin.

## 2. Configurer « Google Auth Platform »

Menu de gauche : **API et services > Écran de consentement OAuth**. Selon la version de la console, la page s'appelle aussi **Google Auth Platform**, avec les onglets *Vue d'ensemble, Branding, Audience, Clients, Accès aux données*. Au premier passage, cliquez **Commencer**.

1. **Informations sur l'application**
   - Nom : `PRIME RISE ACADEMY` (c'est ce que verra l'apprenant sur l'écran Google).
   - E-mail d'assistance : l'adresse de contact de l'école.
2. **Audience** : choisissez **Externe**.
3. **Coordonnées** : une adresse e-mail pour les avis de Google.
4. Acceptez la politique de Google, **Créer**.
5. Onglet **Branding** (recommandé) :
   - logo de l'école ;
   - **Domaine de l'application** : adresse de la page d'accueil, de la politique de confidentialité et des conditions générales (pages du site) ;
   - **Domaines autorisés** : le domaine de production (par exemple `primerise.academy`, sans `https://`).
6. Onglet **Accès aux données** (anciennement « Champs d'application ») > **Ajouter ou supprimer des champs** : cochez **uniquement** ces trois, ce sont les seuls demandés par la plateforme :
   - `openid`
   - `.../auth/userinfo.email`
   - `.../auth/userinfo.profile`
   
   Enregistrez. Ce sont des accès de base, **non sensibles** : aucune vérification de l'application par Google n'est nécessaire.
7. Onglet **Audience** > **État de la publication** :
   - pendant les essais : laissez **Test** et ajoutez vos adresses Gmail dans **Utilisateurs test** (100 maximum). Seules ces personnes pourront se connecter ;
   - **avant l'ouverture au public : cliquez « Publier l'application »** (passage « En production »). Sans cela, vos apprenants verront « Accès bloqué : l'application n'a pas terminé la procédure de validation de Google ».

## 3. Créer l'identifiant (le « client »)

Menu **Clients** (ou **Identifiants > Créer des identifiants > ID client OAuth**) > **Créer un client**.

1. Type d'application : **Application Web**.
2. Nom : `PRIME RISE - site web`.
3. **URI de redirection autorisés** > **Ajouter un URI**. Ajoutez, un par ligne, l'adresse exacte de retour (sans espace, sans `/` final) :
   - production : `https://VOTRE-DOMAINE/auth/google/callback`
   - essai sur votre poste : `http://localhost:8000/auth/google/callback`

   Cette adresse est aussi affichée, déjà prête à copier, dans **Admin > Paramètres > Connexion avec Google**.
   - Elle doit correspondre **au caractère près** : `http` ou `https`, avec ou sans `www.`, numéro de port. Une différence donne l'erreur `redirect_uri_mismatch`.
   - `http` n'est accepté que pour `localhost`.
4. **Créer**. Google affiche l'**ID client** et le **code secret du client**.
   - Copiez-les dans votre gestionnaire de mots de passe. Google peut ne montrer le secret **qu'à cet instant** : téléchargez aussi le fichier JSON proposé.
   - Ne les envoyez ni par e-mail ni dans une conversation.

## 4. Les saisir dans la plateforme

1. Connectez-vous en administrateur > **Paramètres** > onglet **Connexion avec Google**.
2. Cochez **Permettre aux apprenants de se connecter et de s'inscrire avec Google**.
3. Collez l'**identifiant client** et le **secret client**. **Enregistrer les paramètres**.

Le secret est chiffré en base et n'est jamais réaffiché (champ vide = conserver). Tant que la case n'est pas cochée ou qu'un des deux champs est vide, le bouton n'apparaît pas.

## 5. Vérifier

Déconnectez-vous, ouvrez la page de connexion, cliquez **Continuer avec Google** et essayez ces quatre cas :

| Cas | Résultat attendu |
| --- | --- |
| Un Gmail qui n'a jamais servi sur la plateforme | Le compte apprenant est créé et vous arrivez dans l'espace apprenant. L'e-mail est déjà vérifié. |
| Un Gmail identique à celui d'un apprenant existant | Connexion à ce compte (les deux sont liés). |
| L'adresse d'un formateur, d'une organisation ou du personnel | Refus avec le message « Ce compte professionnel se connecte avec son adresse e-mail et son mot de passe. » |
| Un apprenant qui a activé la double authentification | Il passe d'abord par le code à 6 chiffres. |

---

## Règles appliquées par la plateforme

- **Apprenants uniquement.** Le personnel, les formateurs et les organisations gardent leur mot de passe et leur double authentification obligatoire.
- **Données reprises de Google** : identifiant du compte Google, nom, prénom et adresse e-mail, copiés dans le compte de l'apprenant. Pas d'accès à Gmail, au Drive ni à l'agenda.
- **Adresse Google non vérifiée = refus.**
- **Compte existant jamais vérifié** (créé avec cette adresse mais jamais confirmé) : à la première connexion Google, son mot de passe est supprimé. Cela empêche une personne qui aurait pré-créé un compte avec l'adresse d'autrui d'y garder un accès.
- **Inscription par Google** : pas de mot de passe défini. L'apprenant peut s'en créer un avec « Mot de passe oublié ». Pays par défaut Burkina Faso, téléphone vide : modifiables dans son profil.
- **Conditions générales** : l'acceptation est indiquée sous le bouton (« En continuant avec Google, vous acceptez les conditions générales »).
- Protection contre la falsification : paramètre `state` vérifié, PKCE (S256), 20 essais par minute et par adresse IP.

## Problèmes fréquents

| Message de Google ou de la plateforme | Cause et remède |
| --- | --- |
| `Erreur 400 : redirect_uri_mismatch` | L'adresse de retour déclarée à l'étape 3 diffère de celle du site (http/https, www, port). Corrigez-la dans la console. La prise en compte peut prendre quelques minutes. |
| `Accès bloqué : l'application n'a pas terminé la procédure de validation` | L'application est en mode **Test** et la personne n'est pas dans les utilisateurs test, ou vous n'avez pas encore **publié** l'application. |
| `Erreur 401 : invalid_client` | Identifiant ou secret mal copié dans les Paramètres, ou secret réinitialisé dans la console. |
| « Google n'a pas pu confirmer votre identité » | Secret erroné, adresse de retour différente, ou serveur sans accès à internet. Voir `storage/logs/laravel.log`. |
| Le bouton n'apparaît pas | Case décochée, ou identifiant/secret vides dans **Paramètres > Connexion avec Google**. |

## Changer le secret ou couper la connexion Google

- **Couper** : décochez la case dans les Paramètres. Les comptes existants gardent leur e-mail ; ceux créés par Google n'ont pas de mot de passe et doivent passer par « Mot de passe oublié ».
- **Changer le secret** : console Google > Clients > votre client > **Ajouter un secret**, saisissez-le dans les Paramètres, puis désactivez l'ancien.

## À savoir avant la mise en production

- Remplacez l'adresse `localhost` par le vrai domaine en `https`.
- Publiez l'application (étape 2.7).
- Faites au moins un essai avec un Gmail extérieur à l'équipe, une fois publiée.
- Jamais testé contre le vrai Google : le code est validé avec des réponses simulées. Le premier vrai essai est l'étape 5.
