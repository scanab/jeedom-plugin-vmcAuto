# Changelog plugin vmcAuto

>**IMPORTANT**
>
>S'il n'y a pas d'information sur la mise à jour, c'est que celle-ci concerne uniquement de la mise à jour de documentation, de traduction ou de texte.

# Version à venir

- Le script de configuration fonctionne désormais sans jQuery ; les sélecteurs de commande n’ouvrent plus plusieurs modales, y compris après avoir quitté puis rouvert la page.
- Rejet explicite des pressions de saturation non positives ou non finies calculées à basse température.
- Validation des limites d’humidité (0–100 %, minimum inférieur au maximum) et du seuil de déclenchement (0–100) ; les calculs acceptent désormais les faibles pressions de vapeur et les erreurs indiquent correctement la cause.
- Ajout d'une limite facultative sur l'âge des mesures, sans valeur par défaut. Un champ vide désactive le contrôle d'âge ; en cas de mesure invalide ou périmée, le plugin relâche le boost qu'il contrôle, ou laisse le timer se terminer.
- L'automatisme ne prend plus en charge une ventilation déjà allumée manuellement et ne l'arrête plus à tort ; il conserve également un état distinct indiquant s'il a lui-même démarré la ventilation.
- Correction du calcul de l'humidité intérieure théorique accessible : le calcul conserve désormais la pression partielle de vapeur d'eau de l'air extérieur lors de son réchauffement ou refroidissement.
- Correction d'une erreur de calcul lorsque la température intérieure ou extérieure vaut exactement 0 °C.

# 01/11/2022

- Version initiale
