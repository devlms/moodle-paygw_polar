<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Strings for paygw_polar (French).
 *
 * @package    paygw_polar
 * @copyright  2026 DevLMS <contact@devlms.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['accesstoken'] = 'Jeton d\'accès de l\'organisation';
$string['accesstoken_help'] = 'Dans le tableau de bord Polar, Settings > Access Tokens, créez un jeton avec les droits products:write, checkouts:write et orders:read. Le bac à sable et la production ont des jetons distincts. Une fois enregistré, le jeton n\'est plus jamais affiché : laissez le champ vide pour le conserver.';
$string['back'] = 'Retour';
$string['canceled'] = 'Le paiement a expiré. Rien n\'a été débité.';
$string['checkagain'] = 'Vérifier à nouveau';
$string['continue'] = 'Continuer vers le paiement';
$string['environment'] = 'Environnement';
$string['environment:live'] = 'Production';
$string['environment:sandbox'] = 'Bac à sable (test)';
$string['environment_help'] = 'Le bac à sable utilise l\'environnement de test de Polar, sandbox.polar.sh, sans mouvement d\'argent ; la carte de test 4242 4242 4242 4242 y fonctionne. Passez en production avec un jeton et un secret de webhook de production.';
$string['error:api'] = 'Polar : {$a}';
$string['error:busy'] = 'Ce paiement est en cours de vérification. Réessayez dans un instant.';
$string['error:currency'] = 'Polar ne peut pas encaisser dans cette devise.';
$string['error:generic'] = '{$a}';
$string['error:owner'] = 'Le paiement est passé, mais {$a} n\'a pas pu l\'enregistrer. Contactez l\'administrateur du site.';
$string['error:productid'] = 'Un identifiant de produit Polar ressemble à 1dbfc517-0bbf-4301-9ba8-555ca42b9737. Laissez le champ vide pour que le plugin crée les produits.';
$string['error:required'] = 'Obligatoire pour activer Polar.';
$string['event:paymentfailed'] = 'Paiement Polar échoué';
$string['event:paymentreceived'] = 'Paiement Polar reçu';
$string['failed'] = 'Le paiement n\'a pas abouti. Vous pouvez réessayer.';
$string['gatewaydescription'] = 'Cartes, Apple Pay, Google Pay et plus, via Polar.';
$string['gatewayname'] = 'Carte ou portefeuille (Polar)';
$string['method:polar'] = 'Carte, Apple Pay ou Google Pay';
$string['paid'] = 'Paiement reçu. Merci.';
$string['paywith'] = 'Payer avec Polar';
$string['pluginname'] = 'Polar';
$string['pluginname_desc'] = 'Encaissez les paiements de cours d\'acheteurs du monde entier via Polar, qui agit comme marchand officiel.';
$string['privacy:metadata:paygw_polar'] = 'Les paiements Polar lancés sur ce site.';
$string['privacy:metadata:paygw_polar:amount'] = 'Le montant demandé.';
$string['privacy:metadata:paygw_polar:checkoutid'] = 'L\'identifiant du paiement chez Polar.';
$string['privacy:metadata:paygw_polar:status'] = 'Si le paiement est en attente, payé, échoué ou annulé.';
$string['privacy:metadata:paygw_polar:timecreated'] = 'La date de début du paiement.';
$string['privacy:metadata:paygw_polar:userid'] = 'La personne qui paie.';
$string['privacy:metadata:polar'] = 'Pour encaisser un paiement, le montant, la devise, le nom de l\'achat, la langue du payeur et une référence sont envoyés à Polar. Le payeur saisit son adresse e-mail et ses informations de paiement sur la page de Polar, pas dans Moodle.';
$string['privacy:metadata:polar:amount'] = 'Le montant à payer.';
$string['privacy:metadata:polar:description'] = 'Ce qui est payé.';
$string['privacy:metadata:polar:locale'] = 'La langue du payeur, pour que la page de Polar l\'utilise.';
$string['privacy:metadata:polar:metadata'] = 'Une référence vers ce paiement dans Moodle.';
$string['productid'] = 'Identifiant de produit (facultatif)';
$string['productid_help'] = 'Laissez vide : le plugin crée un produit Polar privé pour chaque cours ou article lors de son premier paiement, à son nom, et facture le prix Moodle à chaque paiement. Pour tout vendre sous un seul produit créé dans Polar, collez son identifiant ici.';
$string['productname'] = 'Cours Moodle';
$string['redirectnote'] = 'Vous payez sur la page sécurisée de Polar, puis vous revenez ici.';
$string['secretsaved'] = 'Enregistré. Laissez vide pour le conserver.';
$string['waiting'] = 'Polar n\'a pas encore confirmé de paiement pour cette commande. Si vous avez payé, cela prend généralement quelques secondes.';
$string['webhooksecret'] = 'Secret du webhook';
$string['webhooksecret_help'] = 'Dans le tableau de bord Polar, Settings > Webhooks, ajoutez un point de terminaison vers l\'adresse ci-dessous au format Raw avec les événements de commande et de paiement, puis collez son secret (whsec_...). Une fois enregistré, le secret n\'est plus jamais affiché : laissez le champ vide pour le conserver.';
$string['webhookurl'] = 'URL du webhook';
$string['webhookurl_help'] = 'Ajoutez cette adresse comme point de terminaison de webhook dans le tableau de bord Polar (Settings > Webhooks), au format Raw, avec les événements order.paid, order.updated, order.refunded, checkout.updated et checkout.expired.';
