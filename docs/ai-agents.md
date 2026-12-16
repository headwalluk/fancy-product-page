# AI agents

An AI agent connected to your site can link products to fancy pages for you, and check that the links work. It does this through the WordPress Abilities API, which needs **WordPress 6.9 or later**. There is nothing to switch on.

## Connecting an agent

Most agents connect over MCP, which needs the [MCP Adapter](https://github.com/WordPress/mcp-adapter) plugin. The agent signs in as a WordPress user, usually with an [Application Password](https://make.wordpress.org/core/2020/11/05/application-passwords-integration-guide/) (**Users → Profile → Application Passwords**).

That user must be able to edit products: a shop manager or an administrator. Give the agent its own account, so that you can see what it changed and switch it off without affecting anyone else.

## What you can ask

| You might say | Ability |
|---------------|---------|
| Make the Summer Sale page the front end for the blue widget | `fancy-product-page/link-product` |
| Put the blue widget back on its normal product page | `fancy-product-page/unlink-product` |
| Which products have fancy pages? Are any of them broken? | `fancy-product-page/list-links` |
| Can I use a blog post as a product's page? | `fancy-product-page/get-configuration` |

The agent needs other abilities to build the page itself and to find products by name. WordPress, WooCommerce and some themes and plugins provide those.

## Before you let it loose

- **Changes are live at once.** Linking a product sends its visitors to the page straight away. Ask the agent for a dry run first if you want to check
- **Browsers may remember the redirect.** The product's own URL redirects permanently (301). If you unlink the product, someone who visited before may still be sent to the page until their browser forgets
- **The page has to be published first.** The agent can't link a draft
- **Undoing a change.** Products have no revisions, but each change reports what was set before, so the agent can put it back

## What it can't do

- Change which post types can be used as fancy pages. A developer sets that with a [filter](developers/hooks-and-filters.md#fancy_product_page_post_types)
- Change anything else about a product or page. The same user account may allow that through other abilities or the REST API, so treat its Application Password like a password

To switch the abilities off, see [`fancy_product_page_abilities_capability`](developers/hooks-and-filters.md#fancy_product_page_abilities_capability). Every field is in the [developer reference](developers/abilities.md).
