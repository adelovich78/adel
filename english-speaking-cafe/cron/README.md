# Tâches cron (cPanel)

## Rappel de fin de séance + proposition de prolongation

cPanel → **Tâches cron** → ajouter une tâche **toutes les 5 minutes** :

    */5 * * * * /usr/local/bin/php /home/xya1e2emynet/public_html/cron/reminders.php >/dev/null 2>&1

Le script envoie un e-mail aux élèves dont la séance **en ligne confirmée** se termine
dans les minutes qui viennent (réglage « Extension reminder » dans l'admin, 10 min par
défaut). L'e-mail contient le lien personnel du cours, depuis lequel l'élève peut
demander une prolongation.

Réglages dans l'admin (Contenu → Réglages) :

| Réglage | Rôle |
|---|---|
| `online_duration_min` / `online_duration_to` | durée affichée des cours en ligne (45–50 min) |
| `extension_notice_min` | minutes avant la fin pour le rappel ; `0` désactive l'envoi |

Les demandes de prolongation apparaissent dans **Réservations**, colonne « Extension ».
Filtrer sur `requested` pour voir celles à traiter, puis passer le champ
« Extension request » à **Confirmed** ou **Not possible**. Le supplément est facturé
directement par l'académie : il n'y a aucun paiement en ligne sur le site.

## Opération de fin d'année : code de réduction + fenêtre d'accueil

Tout est en place, **désactivé**, en attendant la validation du taux et de la date.

1. **Le code** — Admin → *Discount codes* → `YENIYIL2027` : ajuster la valeur
   (20 %), la date de fin (31/01/2027) et le nombre maximum d'utilisations
   (`0` = illimité), puis passer **Active** à *Yes*.
2. **La fenêtre d'accueil** — Admin → *Settings* : les textes TR/EN sont déjà
   remplis (*Welcome popup: …*). Mettre **Welcome popup: show it** à `1`.
   Elle s'affiche uniquement sur la page d'accueil, une fois par visiteur,
   et réapparaît si le texte ou le code change.
3. **Côté élève** — un champ *İndirim kodu* apparaît dans la dernière étape de
   la demande de cours. Un code expiré ou inconnu est refusé avec un message ;
   un code valide est enregistré avec la demande, affiché dans l'e-mail et dans
   la fiche de la réservation (Admin → *Bookings* → *Discount code used*).
   La remise est appliquée à la facturation : il n'y a pas de paiement en ligne.

## Soirée nouvel an à Bahçeşehir (RSVP)

Admin → *Events* → **New event** :

- **Type** : networking (ou other), **Title** : p. ex. « Yeni Yıl Konuşma Buluşması »
- **Starts** : la date retenue
- **Location** : `Bahçeşehir — mekân katılım sayısına göre duyurulacak`
  (le lieu peut rester à confirmer, mais le champ ne doit pas être vide,
  sinon l'événement n'apparaît pas sur le site)
- **Capacity** : la jauge maximale envisagée
- **Price** : `0` pour une soirée offerte
- **Published** : coché

Les inscriptions arrivent dans Admin → *Event guests*, avec nom, e-mail et
téléphone : c'est le RSVP qui permet de choisir le lieu. Les invités n'ont pas
besoin de compte.
