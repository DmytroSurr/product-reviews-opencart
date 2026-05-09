# Product Reviews — Category Reviews Module for ocStore / OpenCart 3.x

A module that displays customer reviews directly on **category pages**, pulling them from all products in the current category and its subcategories. Reviews are sorted by relevance — products from the most specific (current) category appear first.

---

## Features

- Displays reviews on category pages (`?path=...`)
- Hierarchical search: current category + parent categories
- Priority sorting — reviews from the deepest matching category shown first
- Two display modes: **sidebar** (Slick Slider) and **main content** (Bootstrap grid)
- Result caching (TTL: 1 hour)
- WebP image support
- Lazy load images
- Schema.org markup (Review, Rating, ItemList)
- Multilingual: 🇺🇦 Ukrainian, 🇷🇺 Russian, 🇬🇧 English

---

## Requirements

| Component | Version |
|-----------|---------|
| ocStore / OpenCart | 3.0.x |
| PHP | 7.0+ |
| MySQL | 5.6+ |
| Theme | oct_showcase |

> **Note:** The `.twig` template is located in the `oct_showcase` theme folder. For a different theme, copy `product_reviews.twig` to your theme's corresponding folder.

---

## File Structure

```
upload/
├── admin/
│   ├── controller/extension/module/product_reviews.php
│   ├── language/uk-ua/extension/module/product_reviews.php
│   └── view/template/extension/module/product_reviews.twig
└── catalog/
    ├── controller/extension/module/product_reviews.php
    ├── model/extension/module/product_reviews.php
    ├── language/
    │   ├── uk-ua/extension/module/product_reviews.php
    │   ├── ru-ru/extension/module/product_reviews.php
    │   └── en-gb/extension/module/product_reviews.php
    └── view/theme/oct_showcase/template/extension/module/product_reviews.twig
```

---

## Installation

1. Copy the contents of the `upload/` folder to the root of your OpenCart/ocStore installation, preserving the folder structure
2. In admin panel: **Extensions → Extensions → Modules**
3. Find **Product Reviews** → click **Install**
4. Click **Edit**, configure settings and save
5. Add the module to the desired position: **Design → Layouts**
6. Clear cache: Dashboard → ⚙️ → Refresh

---

## Settings

| Parameter | Default | Description |
|-----------|---------|-------------|
| Module Name | Product Reviews | Name shown in admin panel |
| Limit | 5 | Number of reviews to display (1–10) |
| Image Width | 60 | Product image width (px) |
| Image Height | 60 | Product image height (px) |
| Status | Enabled | Enable/disable the module |

---

## How the Sorting Algorithm Works

The module collects reviews from the entire category hierarchy and sorts them by priority:

```
Category: Car Stereos > Double DIN
         └── Priority 0: reviews from products in "Double DIN"    ← shown first
         └── Priority 1: reviews from products in "Car Stereos"   ← shown second
```

When priority is equal, newer reviews appear first.

---

## Caching

Three cache levels:

- DB query: `product_reviews.query.{md5}` — 1 hour
- Category hierarchy: `product_reviews.category_path.{id}` — 24 hours
- Final list: `product_reviews.{md5}` — 1 hour

Cache time can be changed via OpenCart config: `module_product_reviews_cache_time`

---

## Ukrainian Documentation

See [README.ua.md](README.ua.md) for documentation in Ukrainian.

---

## License

MIT License — free to use, including in commercial projects.
