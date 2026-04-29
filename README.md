# Semantic Search

AI-powered semantic search for WooCommerce products. Uses OpenAI embeddings and cosine similarity to return results based on meaning, not just keyword matching.

## Requirements

- WordPress 6.4+
- PHP 8.1+
- WooCommerce
- OpenAI API key

## Installation

1. Upload the plugin folder to `wp-content/plugins/`.
2. Activate the plugin via **Plugins > Installed Plugins**.
3. Configure your OpenAI API key (see below).
4. Index your products via **Tools > Semantic Search**.

## Configuration

Set your OpenAI API key via `wp-config.php` (recommended):

```php
define( 'TT_SEARCH_OPENAI_API_KEY', 'sk-...' );
```

Alternatively, the plugin reads the key from the `tt_search_openai_api_key` option in `wp_options`.

## Indexing Products

Go to **Tools > Semantic Search** in wp-admin. Click **Index All Products** to generate and store embeddings for all published WooCommerce products.

- Products are indexed using their title, excerpt, and content.
- Already-indexed products are skipped unless their content has changed (content-hash comparison).
- Embeddings are invalidated automatically when a product is created, updated, or deleted.

## Usage

Add the search widget to any page or template using the shortcode:

```
[tt_semantic_search]
```

Available attributes:

| Attribute     | Default              | Description                    |
|---------------|----------------------|--------------------------------|
| `limit`       | `10`                 | Maximum number of results      |
| `placeholder` | `Search products…`   | Input placeholder text         |

Example:

```
[tt_semantic_search limit="5" placeholder="What are you looking for?"]
```

## REST API

The plugin exposes a public read-only endpoint:

```
GET /wp-json/ai-search/v1/query
```

| Parameter | Required | Type    | Default | Constraints     |
|-----------|----------|---------|---------|-----------------|
| `q`       | Yes      | string  | —       | 1–500 chars     |
| `limit`   | No       | integer | `10`    | 1–50            |

**Example request:**

```
GET /wp-json/ai-search/v1/query?q=relaxing+terpene+blend&limit=5
```

**Example response:**

```json
{
  "query": "relaxing terpene blend",
  "results": [
    {
      "id": 42,
      "title": "Lavender Dreams Terpene Blend",
      "permalink": "https://example.com/product/lavender-dreams/",
      "score": 0.923145
    }
  ],
  "total": 1
}
```

## How It Works

1. **Indexing** — product text (title + excerpt + content) is sent to the OpenAI `text-embedding-3-small` model, and the resulting vector is stored in a custom `wp_tt_search_embeddings` database table.
2. **Search** — the query string is embedded with the same model, then ranked against all stored product vectors using cosine similarity in PHP.
3. **Caching** — embedding vectors and query results are cached using WordPress transients to minimise API calls.

## Project Structure

```
plugin.php                          # Plugin bootstrap and hooks
includes/
  class-activator.php               # DB table creation on activation
  class-autoloader.php              # PSR-4 style class autoloader
  class-plugin.php                  # Service wiring and boot
src/
  Admin/IndexerPage.php             # wp-admin indexer UI
  Controllers/SearchController.php  # REST API route handler
  Frontend/SearchWidget.php         # [tt_semantic_search] shortcode
  Listeners/PostChangeListener.php  # Cache invalidation on post changes
  Repositories/
    EmbeddingRepository.php         # Read/write embeddings table
    SearchRepository.php            # Fetch WooCommerce products by ID
  Services/
    CacheService.php                # Transient-based caching
    EmbeddingService.php            # OpenAI embeddings API client
    ProductIndexer.php              # Batch and single-product indexer
    SearchService.php               # Query pipeline orchestration
    SimilarityService.php           # Cosine similarity ranking
assets/
  css/search.css
  js/search.js
```

## License

GPL-2.0-or-later
