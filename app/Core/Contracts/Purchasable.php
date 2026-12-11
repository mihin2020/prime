<?php

declare(strict_types=1);

namespace App\Core\Contracts;

use App\Models\User;

/**
 * Élément vendable (place de cohorte, cours, pack, formule…). Le module Commerce
 * ne connaît que ce contrat ; le module propriétaire de l'élément réagit à
 * l'événement OrderPaid pour accorder l'accès (MOD-09).
 */
interface Purchasable
{
    /** Libellé affiché dans le panier, la commande et la facture. */
    public function purchasableTitle(): string;

    /** Prix unitaire HT en FCFA entiers, recalculé côté serveur à chaque appel (ECO-03). */
    public function purchasablePrice(?User $buyer = null): int;

    /** Vrai si l'élément peut être acheté maintenant (inscriptions ouvertes, places restantes…). */
    public function isPurchasable(?User $buyer = null): bool;

    /** Raison lisible si l'achat est impossible. */
    public function purchaseBlockReason(?User $buyer = null): ?string;

    /** Type court stable stocké dans order_items (ex. « cohort »). */
    public function purchasableType(): string;

    /** Lien public vers la fiche de l'élément. */
    public function purchasableUrl(): ?string;
}
