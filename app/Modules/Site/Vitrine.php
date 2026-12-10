<?php
declare(strict_types=1);

namespace App\Modules\Site;

/**
 * Valeurs d'affichage de l'accueil reprises de la maquette du commanditaire (10/12/2026). Elles sont PROVISOIRES : elles s'affichent tant que le réglage
 * correspondant (Réglages du site) n'est pas validé, puis la valeur validée les remplace. Elles ne servent qu'à l'affichage : l'adresse e-mail qui
 * reçoit les notifications des formulaires reste exclusivement le réglage validé « contact_email ».
 */
final class Vitrine
{
    public const DEFAULTS = [
        'contact_phone' => '+225 27 21 00 00 00',
        'contact_email' => 'contact@mmgci.ci',
        'address' => "Abidjan, Côte d'Ivoire",
        'stat_adherents' => '1 250',
        'stat_beneficiaires' => '3 780',
        'stat_partenaires' => '45',
        'stat_anciennete' => '12 ans',
    ];
    public const SOCIALS = ['social_facebook' => 'Facebook', 'social_linkedin' => 'LinkedIn', 'social_youtube' => 'YouTube', 'social_instagram' => 'Instagram', 'social_whatsapp' => 'WhatsApp'];

    /** @param callable(string):mixed $public valeur validée d'un réglage, null sinon @return array<string,string> */
    public static function build(callable $public): array
    {
        $out = [];
        foreach (self::DEFAULTS as $k => $default) {
            $v = $public($k);
            $out[$k] = is_string($v) && $v !== '' ? $v : $default;
        }
        foreach (array_keys(self::SOCIALS) as $k) {
            $v = $public($k);
            if (is_string($v) && $v !== '') {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
