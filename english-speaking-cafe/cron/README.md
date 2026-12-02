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
