# Product Reviews — Модуль відгуків для ocStore / OpenCart 3.x

Модуль відображає відгуки покупців прямо на **сторінці категорії**, підтягуючи їх з усіх товарів поточної категорії та підкатегорій. Сортування з пріоритетом — спочатку відгуки товарів з найточнішої (поточної) категорії.

---

## Можливості

- Відображення відгуків на сторінці категорії (`?path=...`)
- Ієрархічний пошук: поточна категорія + батьківські
- Два режими відображення: **сайдбар** (Slick Slider) та **основний контент** (сітка Bootstrap)
- Кешування результатів (TTL: 1 година)
- Підтримка формату WebP для зображень
- Lazy load зображень
- Schema.org мікророзмітка (Review, Rating, ItemList)
- Мовні файли: 🇺🇦 Ukrainian, 🇷🇺 Russian, 🇬🇧 English

---

## Вимоги

| Компонент | Версія |
|-----------|--------|
| ocStore / OpenCart | 3.0.x |
| PHP | 7.0+ |
| MySQL | 5.6+ |
| Тема | oct_showcase |

> **Примітка:** шаблон `.twig` знаходиться в папці теми `oct_showcase`. Для іншої теми скопіюйте файл `product_reviews.twig` у відповідну папку своєї теми.

---

## Структура файлів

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

## Встановлення

1. Скопіюйте вміст папки `upload/` у корінь вашого OpenCart/ocStore зберігаючи структуру папок
2. В адмінці: **Extensions → Extensions → Modules**
3. Знайдіть **Product Reviews** → натисніть **Install**
4. Натисніть **Edit**, налаштуйте і збережіть
5. Додайте модуль у потрібне місце: **Design → Layouts**
6. Очистіть кеш: Dashboard → ⚙️ → Refresh

---

## Налаштування

| Параметр | За замовч. | Опис |
|----------|-----------|------|
| Module Name | Product Reviews | Назва в адмінці |
| Limit | 5 | Кількість відгуків (1–10) |
| Image Width | 60 | Ширина зображення товару (px) |
| Image Height | 60 | Висота зображення товару (px) |
| Status | Enabled | Увімкнення модуля |

---

## Як працює алгоритм сортування

Модуль збирає відгуки з усієї ієрархії категорій і сортує їх за пріоритетом:

```
Категорія: Автомагнітоли > 2-DIN
         └── Пріоритет 0: відгуки товарів саме з "2-DIN"    ← перші
         └── Пріоритет 1: відгуки товарів з "Автомагнітоли" ← другі
```

При однаковому пріоритеті — нові відгуки вище.

---

## Кешування

Три рівні кешу:

- Запит до БД: `product_reviews.query.{md5}` — 1 година
- Ієрархія категорій: `product_reviews.category_path.{id}` — 24 години
- Фінальний список: `product_reviews.{md5}` — 1 година

Час кешу змінюється через OpenCart конфіг: `module_product_reviews_cache_time`

---

## English Documentation

See [README.md](README.md) for documentation in English.

---

## Ліцензія

MIT License — використовуйте вільно, в тому числі в комерційних проектах.
