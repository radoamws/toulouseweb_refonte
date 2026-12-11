<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

// Contenu des pages légales/institutionnelles (audit UX/confiance,
// 11/12/2026, voir TECHNICAL_DOCUMENTATION.md) : le footer liait déjà vers
// /mentions-legales et /confidentialite sans qu'aucune route ni page
// n'existe (404 en prod). Infos société fournies par le client le
// 11/12/2026 : SIRET 433 308 269 00011 (SAS TOULOUSEWEB, en cours de
// renouvellement RCS selon le client), siège Aéroport B.39 Z.Aviation
// d'Affaires 31700 Blagnac, Erick VAN AELST Président. Contenu éditable
// ensuite sans déploiement via Filament (PageResource, champ `content`).
return new class extends Migration
{
    public function up(): void
    {
        Page::firstOrCreate(['key' => 'mentions-legales'], [
            'title' => 'Mentions légales',
            'slug' => 'mentions-legales',
            'content' => <<<'HTML'
<h2>Éditeur du site</h2>
<p>
    Le site ToulouseWeb (toulouseweb.com) est édité par la société <strong>TOULOUSEWEB</strong>, Société par
    Actions Simplifiée (SAS), immatriculée au Registre du Commerce et des Sociétés de Toulouse sous le
    n° 433 308 269, SIRET 433 308 269 00011, dont le siège social est situé Aéroport, B.39 Z. Aviation
    d'Affaires, 31700 Blagnac.
</p>
<p>Directeur de la publication : Erick VAN AELST, Président.</p>
<p>Pour nous contacter : via notre <a href="/contact">formulaire de contact</a>.</p>

<h2>Hébergement</h2>
<p>
    Le site est hébergé par Infomaniak Network SA, Rue Eugène-Marziano 25, CH-1227 Les Acacias, Genève,
    Suisse — <a href="https://www.infomaniak.com" target="_blank" rel="noopener">www.infomaniak.com</a>.
</p>

<h2>Propriété intellectuelle</h2>
<p>
    L'ensemble des éléments du site ToulouseWeb (textes, logos, mises en page, bases de données) est protégé
    par le droit de la propriété intellectuelle. Toute reproduction ou représentation, totale ou partielle,
    sans autorisation préalable est interdite, sauf mention contraire pour les contenus publiés par les
    annonceurs eux-mêmes sous leur propre responsabilité.
</p>

<h2>Données personnelles</h2>
<p>
    Le traitement des données personnelles des utilisateurs est détaillé dans notre
    <a href="/confidentialite">politique de confidentialité</a>.
</p>

<h2>Limitation de responsabilité</h2>
<p>
    ToulouseWeb s'efforce de fournir des informations aussi précises que possible, mais ne pourra être tenu
    responsable des omissions, inexactitudes ou carences dans la mise à jour, qu'elles soient de son fait ou
    du fait de tiers (annonceurs, partenaires) ayant déposé des contenus sur le site.
</p>
HTML,
        ]);

        Page::firstOrCreate(['key' => 'confidentialite'], [
            'title' => 'Politique de confidentialité',
            'slug' => 'confidentialite',
            'content' => <<<'HTML'
<p>
    TOULOUSEWEB (voir nos <a href="/mentions-legales">mentions légales</a>) attache une grande importance à la
    protection de vos données personnelles et s'engage à les traiter conformément au Règlement Général sur la
    Protection des Données (RGPD) et à la loi Informatique et Libertés.
</p>

<h2>Quelles données collectons-nous ?</h2>
<ul>
    <li>Les informations que vous nous transmettez volontairement via nos formulaires (contact, dépôt d'une
        annonce, d'un événement, d'une fiche annuaire ou d'une actualité) : nom, prénom, email, téléphone.</li>
    <li>Votre adresse email si vous vous inscrivez à notre newsletter.</li>
    <li>Des données de navigation à des fins statistiques (pages consultées).</li>
    <li>
        Dans le cadre d'un paiement pour une fiche annuaire payante : nous ne collectons ni ne stockons
        <strong>aucune donnée bancaire</strong>. Le paiement est entièrement géré par notre prestataire Stripe,
        qui dispose de ses propres certifications de sécurité (PCI-DSS).
    </li>
</ul>

<h2>Pourquoi collectons-nous ces données ?</h2>
<ul>
    <li>Pour traiter et répondre à vos demandes (formulaire de contact).</li>
    <li>Pour publier et gérer les contenus que vous déposez (annonces, événements, fiches annuaire,
        actualités).</li>
    <li>Pour vous envoyer notre newsletter, si vous y êtes inscrit (vous pouvez vous désinscrire à tout
        moment via le lien présent dans chaque email).</li>
    <li>Pour établir des statistiques anonymisées de fréquentation du site.</li>
</ul>

<h2>Combien de temps conservons-nous vos données ?</h2>
<p>
    Vos données sont conservées le temps nécessaire aux finalités pour lesquelles elles ont été collectées,
    puis archivées ou supprimées conformément aux obligations légales applicables.
</p>

<h2>Qui a accès à vos données ?</h2>
<p>
    Vos données sont destinées exclusivement à l'équipe de ToulouseWeb. Elles peuvent être transmises à nos
    prestataires techniques strictement nécessaires au fonctionnement du service (hébergement : Infomaniak ;
    paiement en ligne : Stripe), qui n'y ont accès que pour exécuter leur prestation. Elles ne sont jamais
    vendues à des tiers.
</p>

<h2>Vos droits</h2>
<p>
    Conformément au RGPD, vous disposez d'un droit d'accès, de rectification, d'effacement, d'opposition et
    de portabilité de vos données. Pour exercer ces droits, contactez-nous via notre
    <a href="/contact">formulaire de contact</a>.
</p>

<h2>Cookies</h2>
<p>
    Le site peut utiliser des cookies techniques nécessaires à son fonctionnement (préférences, sécurité) et,
    le cas échéant, des cookies de mesure d'audience. Vous pouvez à tout moment configurer votre navigateur
    pour refuser les cookies.
</p>
HTML,
        ]);

        Page::firstOrCreate(['key' => 'cgv'], [
            'title' => 'Conditions Générales de Vente',
            'slug' => 'cgv',
            'content' => <<<'HTML'
<p>
    Les présentes Conditions Générales de Vente (CGV) s'appliquent à la souscription de la formule payante
    des fiches annuaire proposée sur ToulouseWeb, édité par TOULOUSEWEB (voir nos
    <a href="/mentions-legales">mentions légales</a>).
</p>

<h2>1. Objet et description du service</h2>
<p>
    La formule payante de l'annuaire ToulouseWeb permet à un établissement de bénéficier, pendant 1 an, d'une
    fiche enrichie (photo, description complète, site web, lien de réservation) ainsi que d'une mise en avant
    dans les résultats de recherche de l'annuaire.
</p>

<h2>2. Prix</h2>
<p>
    Le tarif de la formule payante est de <strong>100&nbsp;€ TTC par an</strong>. Ce tarif peut être amené à
    évoluer ; le prix applicable est celui affiché au moment de la souscription ou du renouvellement.
</p>

<h2>3. Modalités de paiement</h2>
<p>
    Le paiement s'effectue en ligne par carte bancaire, via notre prestataire Stripe. Le paiement est
    sécurisé : aucune donnée bancaire ne transite ni n'est stockée sur les serveurs de ToulouseWeb.
</p>

<h2>4. Durée et renouvellement</h2>
<p>
    La formule payante est souscrite pour une durée de 1 an, non reconductible automatiquement : aucune carte
    bancaire n'est enregistrée ni débitée sans action volontaire du client. À l'approche de l'échéance, un
    email de rappel est envoyé invitant le client à renouveler s'il le souhaite depuis son espace de gestion
    de fiche. Passé le délai sans renouvellement, la fiche repasse automatiquement en version simplifiée
    (gratuite).
</p>

<h2>5. Droit de rétractation</h2>
<p>
    Le service étant un service de mise en avant numérique dont l'exécution débute immédiatement après le
    paiement (mise à niveau instantanée de la fiche), le client reconnaît et accepte expressément que
    l'exécution commence sans délai, et renonce en conséquence à son droit de rétractation dès lors que celui-
    ci aurait pu s'appliquer, conformément à l'article L221-28 du Code de la consommation.
</p>

<h2>6. Résiliation</h2>
<p>
    Le service n'étant pas un abonnement récurrent, il n'y a pas de procédure de résiliation à proprement
    parler : il suffit de ne pas renouveler à l'échéance pour que la fiche repasse en version gratuite.
</p>

<h2>7. Responsabilité</h2>
<p>
    ToulouseWeb met en œuvre les moyens nécessaires pour assurer la disponibilité du service, sans pouvoir
    garantir une disponibilité continue (maintenance, incidents techniques indépendants de sa volonté).
</p>

<h2>8. Litiges</h2>
<p>
    Les présentes CGV sont soumises au droit français. En cas de litige, et après tentative de résolution
    amiable via notre <a href="/contact">formulaire de contact</a>, les tribunaux compétents de Toulouse
    seront seuls compétents.
</p>
HTML,
        ]);

        Page::firstOrCreate(['key' => 'a-propos'], [
            'title' => 'À propos de ToulouseWeb',
            'slug' => 'a-propos',
            'content' => <<<'HTML'
<p>
    ToulouseWeb est le portail qui accompagne la vie locale toulousaine : actualités, agenda des sorties,
    cinéma, annuaire des établissements et annonces entre particuliers, le tout centré sur Toulouse et sa
    région.
</p>

<h2>Notre mission</h2>
<p>
    Donner de la visibilité à ce qui fait vivre Toulouse — commerces, associations, événements, initiatives
    locales — et permettre aux habitants de trouver facilement une information fiable et à jour sur leur
    ville.
</p>

<h2>Qui sommes-nous ?</h2>
<p>
    ToulouseWeb est édité par la société TOULOUSEWEB, dirigée par Erick VAN AELST, Président. Retrouvez nos
    informations légales complètes sur la page <a href="/mentions-legales">Mentions légales</a>.
</p>

<h2>Une question, une suggestion ?</h2>
<p>
    Contactez-nous via notre <a href="/contact">formulaire de contact</a> — nous répondons à chaque message.
</p>
HTML,
        ]);
    }

    public function down(): void
    {
        Page::whereIn('key', ['mentions-legales', 'confidentialite', 'cgv', 'a-propos'])->delete();
    }
};
