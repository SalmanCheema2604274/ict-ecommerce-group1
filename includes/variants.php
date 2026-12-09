<?php
/**
 * Shared helpers for product color / size options.
 *
 * product.php (what to show), checkout.php (what to accept) and admin.php (what to store)
 * all use these, so they always agree on which options a product offers.
 */

const VARIANT_FALLBACK_COLORS = ['Vat Indigo', 'Unbleached Chalk', 'Washed Slate'];
const VARIANT_FALLBACK_SIZES  = ['S', 'M', 'L', 'XL'];

/** "Indigo, Chalk ,Indigo" -> ['Indigo', 'Chalk'] (trimmed, no blanks, no duplicates). */
function variant_parse_list(string $raw): array
{
    $parts = array_map('trim', explode(',', $raw));
    $parts = array_filter($parts, static fn($v) => $v !== '');
    return array_values(array_unique($parts));
}

/** Colors a product offers (falls back to the defaults when none are configured). */
function product_color_options(array $product): array
{
    $list = variant_parse_list((string)($product['colors'] ?? ''));
    return count($list) > 0 ? $list : VARIANT_FALLBACK_COLORS;
}

/** Sizes a product offers (falls back to S-XL when none are configured). */
function product_size_options(array $product): array
{
    $list = variant_parse_list((string)($product['sizes'] ?? ''));
    return count($list) > 0 ? $list : VARIANT_FALLBACK_SIZES;
}

/**
 * Clean an admin-typed list for storage: trims, drops blanks/duplicates, cuts each item to
 * $item_max characters and keeps the whole string within $max_len (the column size).
 */
function variant_clean_list(string $raw, int $max_len, int $item_max): string
{
    $out = [];
    $len = 0;
    foreach (variant_parse_list($raw) as $item) {
        $item = mb_substr($item, 0, $item_max);
        $add  = mb_strlen($item) + (count($out) > 0 ? 1 : 0);
        if ($len + $add > $max_len) {
            break;
        }
        $out[] = $item;
        $len  += $add;
    }
    return implode(',', array_values(array_unique($out)));
}
