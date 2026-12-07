# Changelog plugin vmcAuto

>**IMPORTANT**
>
>S'il n'y a pas d'information sur la mise à jour, c'est que celle-ci concerne uniquement de la mise à jour de documentation, de traduction ou de texte.

# Version à venir

- Ajout d'une limite configurable sur l'âge des capteurs (30 minutes par défaut) ; en cas de mesure invalide ou périmée, le plugin relâche le boost qu'il contrôle, ou laisse le timer se terminer.
- L'automatisme ne prend plus en charge une ventilation déjà allumée manuellement et ne l'arrête plus à tort ; il conserve également un état distinct indiquant s'il a lui-même démarré la ventilation.
- Correction du calcul de l'humidité intérieure théorique accessible : le calcul conserve désormais la pression partielle de vapeur d'eau de l'air extérieur lors de son réchauffement ou refroidissement.
- Correction d'une erreur de calcul lorsque la température intérieure ou extérieure vaut exactement 0 °C.

# 01/11/2022

- Version initiale
