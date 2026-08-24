=== Bloomin Stats ===
Contributors: bloomin
Tags: statistics, analytics, privacy, gdpr, stats
Requires at least: 5.8
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Des statistiques de visites simples, rapides et respectueuses de la vie privée — sans cookie, sans adresse IP stockée, sans bannière RGPD.

== Description ==

**Bloomin Stats** est une alternative simple et moderne aux plugins comme WP Statistics ou Independent Analytics.

Il a été pensé pour répondre à un seul objectif : donner à tout propriétaire de site WordPress des statistiques claires et fiables, sans compromettre la vie privée de ses visiteurs et sans complexité de configuration.

= Pourquoi Bloomin Stats ? =

* **100 % auto-hébergé** — toutes les données restent dans votre base de données WordPress, jamais envoyées à un tiers.
* **Aucun cookie déposé** — pas de bannière de consentement RGPD nécessaire pour la mesure d'audience.
* **Aucune adresse IP stockée** — chaque visite est identifiée par une empreinte anonyme à usage quotidien, calculée à partir d'un secret propre à votre site. Impossible de reconstituer l'IP ou de suivre un visiteur d'un jour à l'autre.
* **Léger** — un script de suivi de moins d'1 Ko, aucune librairie JavaScript tierce (les graphiques sont générés nativement en SVG).
* **Tableau de bord clair** — pages vues, visiteurs uniques, pages par visite, taux de rebond, pages les plus vues, provenance du trafic, appareils, navigateurs, systèmes, pays (si votre hébergeur/CDN transmet l'information), et un compteur de visiteurs en temps réel.
* **Export CSV** en un clic.
* **Réglages simples** : rôles exclus du suivi, respect du « Do Not Track », durée de conservation des données avec purge automatique.

= Fonctionnement technique =

Un petit script JS envoie un signal anonyme à chaque page vue vers votre propre site (via `admin-ajax.php`, compatible avec la mise en cache complète des pages). Le serveur calcule une empreinte de visite à partir de l'adresse IP, du user-agent et de la date du jour, combinés à un secret aléatoire unique à votre installation — puis oublie immédiatement l'IP. Seule cette empreinte, non réversible et qui change chaque jour, est enregistrée.

== Installation ==

1. Téléversez le dossier `bloomin-stats` dans `/wp-content/plugins/`.
2. Activez le plugin depuis le menu **Extensions** de WordPress.
3. Rendez-vous dans **Bloomin Stats** dans le menu d'administration pour consulter vos statistiques.
4. Ajustez les réglages dans **Bloomin Stats → Réglages** si besoin (rôles exclus, rétention des données...).

== Frequently Asked Questions ==

= Ai-je besoin d'une bannière de cookies pour utiliser ce plugin ? =

Non. Bloomin Stats ne dépose aucun cookie et ne stocke aucune donnée personnelle persistante (aucune IP, aucun identifiant durable), ce qui en fait un outil de mesure d'audience exempté de consentement au sens de la réglementation RGPD/ePrivacy.

= Les statistiques sont-elles précises à 100 % ? =

Comme tout outil de mesure respectueux de la vie privée (à la manière de Plausible ou Fathom), l'identifiant de visite est recalculé chaque jour : un même visiteur revenant deux jours de suite sera compté comme deux visiteurs uniques journaliers distincts. C'est un compromis assumé en faveur de la confidentialité.

= Où sont stockées les données ? =

Exclusivement dans votre base de données WordPress, dans une table dédiée créée par le plugin. Rien n'est envoyé à un service externe.

= Comment supprimer toutes les données ? =

Cochez l'option « Supprimer définitivement toutes les statistiques et réglages » dans les réglages avant de désinstaller le plugin.

== Changelog ==

= 1.0.0 =
* Version initiale.
