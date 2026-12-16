# Abilities API

On WordPress 6.9 and later the plugin registers four abilities in the `fancy-product-page` category, when WooCommerce is active. Each is shown in REST and marked public for the MCP Adapter. Site owners: see [AI agents](../ai-agents.md).

Ability names, input fields and output fields are public contracts from version 1.7.0. Fields may be added, but are renamed or removed only in a major version.

| Ability | Input | Returns |
|---------|-------|---------|
| `fancy-product-page/get-configuration` | none | `plugin_version`, `post_types`, `shortcode_tag`, `accepts_add_to_cart_sku` |
| `fancy-product-page/list-links` | `product_id`, `page_id`, `inactive_only`, `limit`, `offset`, all optional | `total`, `offset`, `links[]` |
| `fancy-product-page/link-product` | `product_id`, `page_id`, optional `writes_structured_data` and `dry_run` | Write result |
| `fancy-product-page/unlink-product` | `product_id`, optional `dry_run` | Write result |

- **A link** is `product_id`, `product_name`, `product_status`, `page_id`, `page_title`, `page_type`, `page_status`, `page_url`, `is_active`, `problem`, `warnings`, `other_product_ids` and `writes_structured_data`
- **A write result** is `is_dry_run`, `is_changed`, `link` (the product's link after the change) and `previous` (`page_id` and `writes_structured_data` before it)
- `limit` is 1 to 200, default 50

## Calling them

WordPress sets the HTTP method from what the ability does:

```
GET    /wp-json/wp-abilities/v1/abilities/fancy-product-page/list-links/run?input[inactive_only]=true

POST   /wp-json/wp-abilities/v1/abilities/fancy-product-page/link-product/run
{"input": {"product_id": 42, "page_id": 99, "dry_run": true}}

DELETE /wp-json/wp-abilities/v1/abilities/fancy-product-page/unlink-product/run?input[product_id]=42
```

## Permission

The caller needs `edit_products`, or the capability from [`fancy_product_page_abilities_capability`](hooks-and-filters.md#fancy_product_page_abilities_capability). When the input names a product, the caller must also be able to edit it, and `list-links` leaves out products the caller can't edit. `other_product_ids` may still include their IDs.

## Problems and warnings

`problem` says why a link isn't working, and is `null` when it is. The front end makes the same check, with `get_fancy_page_problem()`:

| `problem` | Meaning |
|-----------|---------|
| `page_missing` | The page has been deleted |
| `page_type_not_allowed` | Its post type isn't in `post_types` |
| `page_not_published` | It is a draft, private, scheduled or in the bin |
| `page_is_linked_product` | It is a product with a fancy page of its own |

`warnings` lists things worth knowing about a link:

| Warning | Meaning |
|---------|---------|
| `page_shared` | Other products use the page. Only one supplies its structured data: the newest published product that writes it and has no password |
| `product_password_protected` | The page is public, and the product's structured data is withheld |

## Errors

Nothing is saved when an ability returns an error.

| Code | Status | When |
|------|--------|------|
| `fancy_product_page_product_not_found` | 404 | No such product, or the ID is a variation's |
| `fancy_product_page_product_trashed` | 400 | The product is in the bin |
| `fancy_product_page_<problem>` | 404 for `page_missing`, otherwise 400 | The page can't be used, for a reason in the table above. Linking a product to itself gives `page_is_linked_product` |
| `fancy_product_page_too_many_links` | 400 | More than 1,000 links matched |
| `fancy_product_page_save_failed` | 500 | The change wasn't stored. Also logged |

Input that doesn't fit the schema gives `ability_invalid_input`, from WordPress.

## What a change does

- `link-product` replaces any existing link. Leave out `writes_structured_data` to keep the product's current choice
- `unlink-product` keeps the structured data choice for the next time the product is linked
- The product and the pages involved go through `clean_post_cache()`, which page cache plugins commonly watch. Other cached pages that link to the product may need clearing
