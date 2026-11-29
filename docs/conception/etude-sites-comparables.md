# Étude de sites comparables : statut et pistes

## Statut : étude NON réalisée sur pièces

**Toujours vrai à la fin du lot L4 (22/11/2026)** : le site public a été construit sans cette étude ; sa direction visuelle (`05-design-system.md` §7) repose sur le contexte du projet et les hypothèses ci-dessous, pas sur l'observation de sites. L'étude reste à faire dès que les domaines seront accessibles.

Les tentatives de lecture (WebFetch) ont toutes échoué : l'hôte ne se résout pas dans le réseau autorisé de la session (`getaddrinfo ENOTFOUND`). Aucune page d'accueil ni page clé n'a donc pu être lue. Sites en échec :

- https://www.nautilusint.org
- https://amosup.org
- https://www.iswan.org.uk
- https://www.seafarerstrust.org
- https://www.enim.eu
- https://www.itfseafarers.org

Non tentés : mutuelle-entrain.fr et Mutuelle des Personnels Maritimes, en application de la consigne de s'arrêter dès que plusieurs hôtes échouent de la même façon.

Aucune fiche (accueil, menu, parcours d'aide, adhésion, confiance, points pénibles) n'est donc fournie : toute fiche serait inventée. Les menus exacts et les patterns par site restent à relever après autorisation des domaines ci-dessus.

## Seul résultat obtenu (WebSearch, non vérifié sur site)

Recherche d'un syndicat ou d'une association de marins en Afrique francophone : aucun site officiel trouvé pour la Côte d'Ivoire, le Sénégal ou le Cameroun. Organisations citées dans la presse, sans URL de site confirmée :

- Sénégal : Syndicat national des gens de mer de l'offshore pétrole et gaz (SNGMS), cité par allAfrica en juin 2023.
- Cameroun : Synimac, cité par Cameroon Tribune.
- Côte d'Ivoire : aucun syndicat identifié dans les résultats (grève de marins ivoiriens et sénégalais sur thoniers en 2023, selon Blue Marine Foundation).
- Piste : la liste des affiliés sur itfglobal.org pour retrouver des sites ou contacts.

## Mise à jour du 29/11/2026 : lecture des résultats de recherche (pages toujours non ouvertes)

**Limite inchangée** : les pages elles-mêmes restent inaccessibles depuis la session (aucune connexion sortante vers ces sites). Ce qui suit vient uniquement des **titres et extraits renvoyés par WebSearch** ; ce n'est ni une étude de terrain ni une fiche par site. Aucun site de mutuelle de marins francophone d'Afrique n'a été trouvé non plus.

**Ce que les extraits permettent de dire (organismes cités : Seafarers' Welfare Fund Society de l'Inde, ISWAN, ITF Seafarers' Trust, Nautilus Welfare Fund, ENIM) :**
- **Critères et pièces par dispositif** : la Seafarers' Welfare Fund Society (Inde) publie, pour chaque aide (invalidité, maternité, vieillesse, décès…), ses critères, ses pièces et sa procédure, sans règle générale unique. Même logique que nos types de demande à paramètres propres, « non configurés » tant que les instances n'ont rien validé.
- **Aide discrète, non automatique** : l'ENIM indique que l'aide sociale individuelle est facultative et que ses décisions ne se contestent pas. Cohérent avec nos formulations « sous réserve des ressources / après examen du dossier » ; nous n'avons pas repris la mention « non contestable », que le cahier des charges ne contient pas.
- **Demande par un intermédiaire reconnu** : ISWAN et l'ITF Seafarers' Trust reçoivent les demandes par des organisations ou syndicats reconnus, pas directement des marins. Cohérent avec le canal délégués et points focaux de L7 ; le dépôt direct en ligne par l'adhérent (C38) reste une décision des instances.
- **Espace personnel pour les formulaires** : l'ENIM met ses formulaires d'aide dans un espace personnel. Cohérent avec l'Espace adhérent (L15).
- **Contact toujours à portée** : ISWAN affiche une ligne d'aide 24 h sur 24 en premier. Piste non réalisée : une zone « Nous joindre en urgence » en tête du site, alimentée par les coordonnées **validées** (aujourd'hui vides tant que la Mutuelle n'en a pas fourni).
- **Coordonnées qui divergent selon les sources** (deux adresses et deux numéros trouvés pour le Nautilus Welfare Fund) : raison de plus de n'afficher que des coordonnées validées par la Mutuelle.

**Décision** : aucun changement de conception n'est tiré de ces extraits ; ils confirment les choix existants. Une vraie étude (ouvrir les pages d'accueil, relever menus et parcours d'aide) reste à faire dès qu'un accès aux sites ou des captures fournies par la Mutuelle le permettront.

## Hypothèses de conception (NON issues de l'étude, à valider)

Elles relèvent du contexte du projet (marins sur smartphone, connexion moyenne, francophones), pas de l'observation de sites. À confronter aux sites une fois accessibles.

Patterns à vérifier :
1. Un bouton « Besoin d'aide ? » visible dès l'accueil, avec contact joignable (téléphone, WhatsApp).
2. Parcours de demande d'aide en étapes numérotées, avec liste des pièces à fournir.
3. Adhésion : conditions, cotisation, pièces, formulaire court en un seul endroit.
4. Preuves de confiance : rapports annuels et comptes publiés, gouvernance et noms du bureau, adresse physique.
5. Pages légères : peu d'images, pas de popups, texte en langage simple.
6. Documents téléchargeables (statuts, formulaires) en PDF légers.
7. Actualités datées, courtes.

Pièges à vérifier : popups et bandeaux intrusifs, jargon juridique ou maritime, pages lourdes (vidéos, sliders), menus à sous-menus profonds, formulaires longs sans enregistrement.

## Proposition de menu principal (à partir de nos contenus)

1. La Mutuelle (présentation, gouvernance, partenaires)
2. Adhésion
3. Actions sociales (Fonds de solidarité)
4. Emploi et Formation
5. Actualités
6. Documents
7. Contact

Les Partenaires sont rangés sous « La Mutuelle » (ou en pied de page) pour tenir à 7 entrées ; « Emploi » et « Formation » sont regroupés.

## Pour compléter

Autoriser dans le réseau de la session : nautilusint.org, amosup.org, iswan.org.uk, seafarerstrust.org, enim.eu, itfseafarers.org, mutuelle-entrain.fr. Relancer ensuite l'étude.

## URLs consultées

Aucune page lue avec succès. Résultats de recherche utilisés :
- https://www.bluemarinefoundation.com/wp-content/uploads/2025/07/CrewConditions_July2025_French.pdf
- https://fr.allafrica.com/stories/202306200230.html
- https://cameroon-tribune.cm/article.html/49285/fr.html/details_2
