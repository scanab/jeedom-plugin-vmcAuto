# Plugin VMC Auto

Ce plugin permet la gestion de la vitesse d'une VMC en fonction de la pression athmosphérique, de la températures et du taux d'humidité.
Le plugin calcule la concentration (en g/m3) d'eau dans l'air extérieur et la compare à celle de l'air intérieur afin de savoir si il faut déclencher la ventilation.
Le plugin fonctionne idéalement avec une VMC commandable par Jeedom, mais peut aussi servir pour déclencher des alertes demandant d'aérer.

Le strict minimum pour fonctionner est la présence d'un capteur de température est d'humidité intérieure. Les capteurs de température/humidité extérieure ainsi que celui de pression atmosphérique peuvent être remplacés par le plugin weather.

# Configuration du plugin

Après le téléchargement, il suffit d’activer le plugin : aucun réglage global n’est nécessaire.

Dans **Plugins → Gestion des plugins → VMC**, la section **Configuration** affiche le numéro de version installé, suivi de **(beta)** pour les installations bêta. Le [journal des versions](changelog.md) est commun aux deux canaux.

![vmcAuto1](../images/vmcAuto1.png)

# Configuration des équipements

La configuration des équipements vmcAuto est accessible à partir du menu plugin :

![vmcAuto2](../images/vmcAuto2.png)

Voilà à quoi ressemble la page du plugin vmcAuto (ici avec déjà 1 équipement) :

![vmcAuto3](../images/vmcAuto3.png)

Une fois que vous cliquez sur l’un d’eux, vous obtenez :

![vmcAuto4](../images/vmcAuto4.png)

Vous retrouvez ici toute la configuration de votre équipement :

-   **Nom de l’équipement** : nom de votre équipement vmcAuto,
-   **Objet parent** : indique l’objet parent auquel appartient l’équipement,
-   **Catégorie** : les catégories de l’équipement (il peut appartenir à plusieurs catégories),
-   **Activer** : permet de rendre votre équipement actif,
-   **Visible** : rend votre équipement visible sur le Dashboard,
-   **Pression Atmosphérique** : commande permettant d'obtenir la pression atmosphérique,
-   **Température extérieure** : commande permettant d'obtenir la température extérieure,
-   **Humidité extérieure** : commande permettant d'obtenir l'humidité extérieure,
-   **Température intérieure** : commande permettant d'obtenir la température intérieure,
-   **Humidité intérieure** : commande permettant d'obtenir l'humidité intérieure,
-   **Plage de confort** (optionnel - défaut : [40;70]) : la limite minimale doit être inférieure à la limite maximale ; les deux valeurs doivent être comprises entre 0 et 100 %,
-   **Seuil de déclenchement** (optionnel - défaut : 5) : écart en points d'humidité entre la mesure et l'humidité théorique accessible. Valeur comprise entre 0 et 100,
-   **Âge maximal des mesures** (optionnel, sans valeur par défaut) : laissez le champ vide pour ne pas contrôler l'âge des mesures. Les valeurs des capteurs restent vérifiées. Si une durée est renseignée, une mesure qui la dépasse est périmée ; le plugin relâche le boost qu'il a lui-même démarré et journalise l'erreur. En mode timer, le timer se termine normalement. Pour désactiver ce contrôle sur un équipement déjà configuré, effacez le seuil et sauvegardez,
-   **Auto-actualisation** : cron définissant la fréquence d'actualisation,
-   **Etat ventilation** (optionnel) : commande binaire permettant d'obtenir l'état actuel de la ventilation. À renseigner si la VMC peut aussi être allumée manuellement, afin que l'automatisme ne l'arrête pas par erreur,
-   **Ventilation ON** : comande action permettant de lancer la ventilation,
-   **Type de ventilation** : soit la ventilation est lancée et s'arrête toute seule au bout d'un temps donné, soit elle doit être arrêté via une commande,
-   **Durée du timer** (uniquement si le type d'arrêt de la ventilation est un timer) (optionnel) : la durée du timer. Uniquement informatif,
-   **Ventilation OFF** (uniquement si le type d'arrêt de la ventilation est une commande) : comande action permettant d'arrêter la ventilation.

Dans l'onglet commande, vous retrouvez la liste des commandes créées automatiquement pour votre équipement :

-   **Rafraichir** : action permettant de relancer les calcul sans attendre le cron,
-   **Activer automatisme** : action permettant d'activer l'automatisme. Permet de définir des scénarios permettant d'activer/désactiver la gestion automatique de la ventilation par exemple en cas de grand froid ou d'absence,
-   **Désctiver automatisme** : action permettant de désactiver l'automatisme. Permet de définir des scénarios permettant d'activer/désactiver la gestion automatique de la ventilation par exemple en cas de grand froid ou d'absence,
-   **Etat automatisme** : info binaire indiquant si l'automatisme est activé actuellement,
-   **Concentration H2O extérieur** : info numérique indiquant la concentration en grammmes d'eau par m3 d'air extérieur,
-   **Concentration H2O intérieur** : info numérique indiquant la concentration en grammmes d'eau par m3 d'air intérieur,
-   **Humidité intérieure théorique accessible** : info numérique estimant l'humidité relative après mise à la température intérieure de l'air extérieur, en conservant sa proportion de vapeur d'eau. La valeur est plafonnée à 100 %,
-   **Régulation en cours** : info binaire indiquant si l'equipement a déclenché la ventilation.

# FAQ

## Comment définir une alerte d'aération si je n'ai pas de VMC commandable via Jeedom ?

Si votre Jeedom n'est pas en mesure de controler votre VMC, vous pouvez utiliser ce plugin afin de définir une alerte demandant d'aérer. Il faut pour cela :

-   définir un virtuel "aération" (avec deux actions on et off mettant à jour une info binaire d'état) qui remplacera la VMC dans le plugin.
-   définir un scénario dont le déclencheur est l'état du virtuel précédement créé, et qui selon la valeur de celui-ci lance les alertes

## Comment paramétrer une VMC double vitessse ?

Il faut choisir un type de VMC avec 'commande d'extinction' puis choisir la vitesse 2 comme commande ON et la vitesse 1 comme commande OFF.

> **Note**
> 
> L'auteur de ce plugin ne garantit pas la justesse des conversions. Il n'est pas responsable d'un dommage causé par un résultat faux.
