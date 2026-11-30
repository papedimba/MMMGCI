<?php declare(strict_types=1);
/**
 * Images du carrousel de l'accueil, fournies par la Mutuelle (fichiers dans public/assets/img/home/, deux largeurs : -640 et -1100).
 * « fit » : contain pour les affiches (jamais rognées), cover pour les photos. Les descriptions (alt) et légendes décrivent seulement ce qu'on voit ;
 * à faire valider par la Mutuelle, comme l'accord des personnes photographiées.
 * @return list<array{file:string, alt:string, caption:string, fit:string, w:int, h:int}>
 */
return [
    ['file' => 'affiche-embarquement', 'fit' => 'contain', 'w' => 986, 'h' => 1080, 'caption' => 'Affiche : 50 postes d’embarquement',
        'alt' => 'Affiche de la Mutuelle : « Urgent », 50 postes d’embarquement auprès d’un armement de pêche, avec la liste des documents exigés (livret maritime, carte nationale d’identité, CV) et les numéros à contacter pour candidater.'],
    ['file' => 'affiche-espoir', 'fit' => 'contain', 'w' => 899, 'h' => 1080, 'caption' => 'Affiche : « Urgent d’espoir ! »',
        'alt' => 'Affiche de la Mutuelle : « Urgent d’espoir ! », message aux marins marchands et gens de mer annonçant les actions concrètes de leur Mutuelle, devant un navire porte-conteneurs.'],
    ['file' => 'reunion-applaudissements', 'fit' => 'cover', 'w' => 1080, 'h' => 719, 'caption' => 'Photo : réunion',
        'alt' => 'Photographie d’une réunion : un participant applaudit, assis entre deux autres personnes.'],
    ['file' => 'reunion-salle', 'fit' => 'cover', 'w' => 1080, 'h' => 719, 'caption' => 'Photo : réunion en salle',
        'alt' => 'Photographie d’une salle de réunion : un orateur s’adresse à l’assistance, assise sur des chaises, qui applaudit.'],
    ['file' => 'groupe-1', 'fit' => 'cover', 'w' => 1280, 'h' => 960, 'caption' => 'Photo de groupe',
        'alt' => 'Photographie de groupe : une quinzaine de personnes posent sur le perron d’un bâtiment.'],
    ['file' => 'groupe-2', 'fit' => 'cover', 'w' => 1280, 'h' => 960, 'caption' => 'Photo de groupe',
        'alt' => 'Autre photographie de groupe : des participants posent devant l’entrée d’un bâtiment.'],
];
