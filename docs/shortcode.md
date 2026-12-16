# Shortcode: `[add_to_cart_btn]`

Renders a themed "Add to cart" link for a WooCommerce product, including the product's display price and (optionally) a quantity. Intended for embedding a buy button inside a fancy product page.

The shortcode outputs nothing in the admin, during AJAX, or when WooCommerce is unavailable. It also outputs nothing when the visitor can't buy the product: it is a draft or private, or has no price. Users who can edit a draft or private product still see its button.

## Attributes

| Attribute | Type | Default | Description |
| --- | --- | --- | --- |
| `id` | int | `0` | WooCommerce product ID. |
| `sku` | string | `''` | Product SKU. If provided, it is resolved to a product ID and **takes precedence over `id`**. |
| `qty` | int | `1` | Quantity to add. When greater than `1`, the quantity is shown in the button and the price reflects the quantity. |

You must supply either `id` or `sku`. If the product cannot be resolved (an unknown ID or SKU), the button renders a "Failed to determine the product" placeholder link.

## Output

The button links to the current page with `?add-to-cart=<id>&quantity=<qty>`, and has `class="button" rel="nofollow"` and contains:

- the "Add to cart" label,
- the display price (`wc_price()` of `wc_get_price_to_display()` for the given quantity),
- a `<span class="product-qty">` when `qty > 1`.

## Examples

```text
[add_to_cart_btn id="123"]
```

```text
[add_to_cart_btn sku="WIDGET-BLUE"]
```

```text
[add_to_cart_btn sku="WIDGET-BLUE" qty="3"]
```

## Variable products

A button needs one specific variation to add. Give each variation its own SKU, and add a button or link for each one you want to offer:

```text
[add_to_cart_btn sku="TSHIRT-LARGE"]
```

```html
<a href="?add-to-cart=TSHIRT-LARGE">Buy the large</a>
```

The parent product's own ID or SKU won't work: WooCommerce asks the customer to choose options instead of adding anything. A variation that leaves an attribute as "Any" has the same problem, because the link doesn't say which to use.

## Notes

- When you give a `sku`, the button's link still uses the numeric product ID.
- Hand-written links can use a SKU directly — `?add-to-cart=WIDGET-BLUE` — and the plugin converts it to the product ID before WooCommerce adds it to the cart.
- Prices use WooCommerce's display context, so tax display follows your store settings.
