# Brancher Google Meet (présence automatique des classes en direct)

Durée : environ 30 minutes. À faire une seule fois, par la personne qui administre le compte Google de l'école.

À la fin, vous aurez trois valeurs à coller dans **Admin > Classes en direct > Configuration** : l'identifiant client, le secret client et le jeton d'actualisation.

> Les libellés de la console Google changent souvent. Si un intitulé diffère légèrement, cherchez le mot-clé en gras.

---

## 0. Avant de commencer

- **Compte organisateur** : toutes les réunions seront créées dans l'agenda de ce compte. Prenez un compte **dédié** de l'école (par exemple `classes@votre-domaine`), pas la boîte personnelle d'une personne. Si cette personne quitte l'école, les réunions s'arrêtent.
- **Google Workspace** recommandé. Les enregistrements exigent une édition Workspace qui permet d'enregistrer (Business Standard ou supérieure). Le relevé de présence est prévu pour fonctionner aussi avec un compte gratuit, à vérifier lors de l'essai (étape 6).
- **Planificateur Laravel actif sur le serveur** : le relevé de présence est lancé toutes les 10 minutes par `php artisan schedule:run` (ou `schedule:work`). Sans cela, rien n'est relevé.

---

> **Deux projets Google Cloud distincts.** Ce guide concerne les **classes en direct** (compte organisateur, application **Interne**). La connexion des apprenants avec Google est décrite dans `GOOGLE-CONNEXION.md` : elle exige une application **Externe**. Les deux choix sont incompatibles dans un même projet. Créez donc deux projets : `Prime Rise Academy - Classes en direct` (ce guide) et `Prime Rise Academy - Connexion`.

## 1. Créer le projet Google Cloud

1. Connectez-vous à <https://console.cloud.google.com> **avec le compte organisateur**.
2. En haut, cliquez sur le sélecteur de projet, puis **Nouveau projet**.
3. Nom : `Prime Rise Academy - Classes en direct`. Organisation : celle de l'école si elle existe. **Créer**.
4. Vérifiez que ce projet est bien sélectionné en haut de la page.

## 2. Activer les deux interfaces (API)

Menu **API et services > Bibliothèque**, puis pour chacune : chercher, ouvrir, **Activer**.

1. **Google Calendar API** (création des réunions).
2. **Google Meet REST API** (présence et enregistrements).

## 3. Configurer l'écran de consentement

Menu **API et services > Écran de consentement OAuth**. Selon la version de la console, la page s'appelle **Google Auth Platform** et propose les onglets *Branding, Audience, Accès aux données, Clients* : les mêmes réglages s'y trouvent. Au premier passage, cliquez **Commencer**.

1. **Type d'utilisateur** :
   - Compte Workspace : choisissez **Interne**. C'est le meilleur choix : pas de vérification par Google, et le jeton n'expire pas au bout de 7 jours.
   - Compte gratuit : **Externe**. Attention, tant que l'application reste en mode « Test », le jeton d'actualisation **expire au bout de 7 jours**. Il faut alors cliquer **Publier l'application** (passage en production). Google peut demander une vérification pour les autorisations sensibles ; pour un usage interne avec un seul compte, vous pouvez rester « non vérifié » et accepter l'avertissement à l'étape 5.
2. Nom de l'application : `Prime Rise Academy`. E-mail d'assistance : celui de l'école.
3. **Champs d'application (scopes)**, onglet **Accès aux données** > **Ajouter ou supprimer des champs** : ajoutez ces deux-là, et rien de plus. Si la liste ne les propose pas, collez-les dans le champ « Ajouter manuellement des champs d'application » (c'est ce qui se produit quand l'API Meet vient d'être activée).
   - `https://www.googleapis.com/auth/calendar.events`
   - `https://www.googleapis.com/auth/meetings.space.readonly`
4. Si vous êtes en **Externe** : onglet **Audience**, ajoutez le compte organisateur dans **Utilisateurs test**.
5. Enregistrez.

## 4. Créer l'identifiant client

Menu **Clients > Créer un client** (ou **API et services > Identifiants > Créer des identifiants > ID client OAuth**).

1. Type d'application : **Application Web**.
2. Nom : `Prime Rise Academy - classes en direct`.
3. **URI de redirection autorisés** : ajoutez exactement
   `https://developers.google.com/oauthplayground`
4. **Créer**. Google affiche l'**ID client** et le **code secret du client**.
   - Copiez-les dans un gestionnaire de mots de passe. Google peut ne montrer le secret qu'à cet instant : téléchargez aussi le fichier JSON proposé. Ne les envoyez ni par e-mail ni dans une conversation.

## 5. Obtenir le jeton d'actualisation (OAuth Playground)

C'est l'outil officiel de Google, hébergé par Google : le jeton ne passe par aucun service tiers.

1. Ouvrez <https://developers.google.com/oauthplayground> **avec le compte organisateur**.
2. Cliquez sur la roue dentée en haut à droite :
   - cochez **Use your own OAuth credentials** ;
   - collez l'ID client et le secret de l'étape 4 ;
   - vérifiez que **Access type** est sur **Offline**.
3. **Étape 1** (colonne de gauche) : dans le champ « Input your own scopes » en bas, collez, séparés par un espace :
   `https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/meetings.space.readonly`
   puis **Authorize APIs**.
4. Choisissez le compte organisateur, acceptez les autorisations. Si Google affiche « application non vérifiée » : **Avancé > Accéder à Prime Rise Academy** (c'est votre propre application).
5. **Étape 2** : **Exchange authorization code for tokens**.
6. Copiez la valeur **Refresh token** (commence en général par `1//`). Rangez-la dans le gestionnaire de mots de passe.

> Le jeton d'actualisation donne accès à l'agenda et aux réunions du compte. Traitez-le comme un mot de passe. S'il fuit : <https://myaccount.google.com/permissions>, retirez l'application, puis recommencez cette étape.

## 6. Saisir les valeurs dans la plateforme

1. Connectez-vous en administrateur, ouvrez **Classes en direct > Configuration**.
2. **Pilote de visioconférence** : choisissez **Google Meet**.
3. Collez l'**identifiant client**, le **secret client** et le **jeton d'actualisation**.
4. Vérifiez le **seuil de présence** (70 % par défaut). **Enregistrer**.
5. Cliquez **Tester la connexion**. Un message vert confirme l'accès à Google Agenda.
   - Ce test ne vérifie **pas** la lecture de la présence : faites l'essai complet ci-dessous.

Les secrets sont chiffrés en base ; la page n'en affiche que les 4 derniers caractères.

## 7. Essai de bout en bout (obligatoire avant la première cohorte)

1. Dans un cours de test, ajoutez une **Classe en direct**, case **Créer la réunion automatiquement** cochée, début dans 5 minutes, durée 10 minutes.
2. Vérifiez que la leçon a reçu un lien `https://meet.google.com/...`.
3. Avec **un compte apprenant de test**, ouvrez la leçon, cliquez **Rejoindre**, restez au moins 8 minutes. Idéalement, faites-le **avec un compte Gmail qui n'est pas dans votre organisation** : c'est le cas réel de vos apprenants (voir « Limites »).
4. Après la fin de la séance, attendez 10 minutes (ou lancez à la main) :

   ```powershell
   php artisan liveclass:process-attendance
   ```

5. Contrôlez :
   - la leçon est validée pour l'apprenant ; ou
   - un participant apparaît « non reconnu » dans **Formateur > Classes en direct** (le nom Google ne correspondait pas) : associez-le, la leçon se valide.
6. Si vous avez activé l'enregistrement dans la réunion : l'enregistrement apparaît côté apprenant quelques dizaines de minutes après (commande `liveclass:sync-recordings`, toutes les 30 minutes).
7. Supprimez ensuite la leçon d'essai (la réunion Google est annulée automatiquement).

En cas d'échec, regardez l'onglet **Journal** de la configuration et `storage/logs/laravel.log` (messages « LiveClass : relevé de présence impossible »).

---

## Limites à connaître (honnêtement)

- **Admission des apprenants** : par défaut, une réunion Google Meet créée depuis l'agenda laisse entrer sans demande les personnes de l'organisation, mais **les personnes extérieures doivent demander à participer** et l'organisateur doit les admettre. Vos apprenants ayant probablement des comptes Gmail personnels, l'essai de l'étape 7 doit se faire avec un compte extérieur. Si l'admission manuelle est pénible, réglez l'accès de la réunion dans Google Meet (ou demandez à l'administrateur Workspace) avant de s'engager sur ce pilote. Zoom n'a pas ce défaut.
- **Noms, pas e-mails** : Google ne communique pas l'adresse e-mail des participants, seulement le nom affiché. Un apprenant qui rejoint avec un autre nom (« Papa de Awa », un pseudo) sera « non reconnu » et à associer à la main par le formateur. Demandez aux apprenants de se connecter avec leur vrai nom.
- **Délai** : la présence est relevée 10 minutes après la fin de la séance, pas en direct.
- **Enregistrements** : seulement si l'organisateur a une édition Workspace qui les permet et s'il a lancé l'enregistrement dans la réunion.
- **Un seul compte organisateur** pour tout le site.
- **Jamais testé contre le vrai Google** : le code a été validé avec des réponses simulées. L'essai de l'étape 7 est la première vraie vérification. S'il échoue, le message d'erreur du journal permet de corriger vite.
