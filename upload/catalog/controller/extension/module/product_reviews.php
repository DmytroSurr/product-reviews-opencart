<?php
class ControllerExtensionModuleProductReviews extends Controller {
    /**
     * Відображає відгуки з ієрархічним підходом
     * @param array $setting Налаштування модуля
     * @return string HTML-код модуля
     */
    public function index($setting) {
        try {
            static $module = 0;

            // Завантаження мовних файлів і моделей
            $this->load->language('extension/module/product_reviews');
            $data['heading_title'] = $this->language->get('heading_title');

            $this->load->model('catalog/product');
            $this->load->model('extension/module/product_reviews');
            $this->load->model('tool/image');

            // Налаштування для ледачого завантаження зображень
            $data['oct_lazyload'] = false;
            if ($this->config->get('theme_oct_showcase_lazyload_desktop')) {
                $data['oct_lazyload'] = true;
                $data['oct_lazy_image'] = $this->config->get('theme_oct_showcase_lazyload_image') ?
                    $this->model_tool_image->resize($this->config->get('theme_oct_showcase_lazyload_image'), 30, 30, 'h', 90) :
                    '/image/catalog/showcase/lazy-image.svg';
            }

            $data['reviews'] = [];

            // Перевіряємо, чи знаходимось на сторінці категорії
            if (isset($this->request->get['path'])) {
                // Створюємо кеш-ключ для відгуків
                $cache_key = 'product_reviews.' . md5(serialize([
                    $this->request->get['path'],
                    $setting['limit'],
                    $this->config->get('config_language_id'),
                    $this->config->get('config_store_id')
                ]));

                $reviews = $this->cache->get($cache_key);

                if ($reviews === false || !is_array($reviews)) {
                    $reviews = []; 
                    
                    // Отримуємо ID поточної категорії
                    $parts = explode('_', (string)$this->request->get['path']);
                    $category_id = (int)array_pop($parts);
                    $needed_count = max(1, min((int)$setting['limit'], 10));

                    // Отримуємо ієрархію категорій
                    $category_data = $this->model_extension_module_product_reviews->getCategoryPathData($category_id);

                    // === ОПТИМІЗОВАНИЙ ЗАПИТ: ВИКОРИСТАННЯ ОДНОГО ЗАПИТУ ПО ВСІЙ ІЄРАРХІЇ КАТЕГОРІЙ ===
                    if (!empty($category_data['all_ids'])) {
                        $filter_data = [
                            'categories' => $category_data['all_ids'], 
                            'limit'      => 50, // Ліміт залишаємо 50 для коректного сортування
                            'start'      => 0
                        ];

                        // $this->log->write('ProductReviews: Combined hierarchy query: ' . json_encode($filter_data)); // ЛОГ ВИМКНЕНО
                        $all_reviews = $this->model_extension_module_product_reviews->getReviews($filter_data);
                        // $this->log->write('ProductReviews: Found ' . count($all_reviews) . ' potential reviews in hierarchy'); // ЛОГ ВИМКНЕНО
                        
                        // === ВИПРАВЛЕННЯ: СОРТУВАННЯ ЗА ПРІОРИТЕТОМ КАТЕГОРІЙ (Поточна > Батьківська) ===
                        $category_path = $category_data['all_ids'];
                        $reviews = $this->sortReviewsByPath($all_reviews, $category_path, $needed_count);
                        // === КІНЕЦЬ ВИПРАВЛЕННЯ ===
                    }
                    // === КІНЕЦЬ ОПТИМІЗОВАНОГО ЗАПИТУ ===

                    $cache_time = $this->config->get('module_product_reviews_cache_time') ?: 3600;
                    $this->cache->set($cache_key, $reviews, $cache_time);
                }

                // $this->log->write('ProductReviews: Total reviews found: ' . count($reviews)); // ЛОГ ВИМКНЕНО

                $use_webp = $this->canUseWebP();
                foreach ($reviews as $review) {
                    if (!empty($review['image'])) {
                        $format = $use_webp ? 'webp' : '';
                        $image = $this->model_tool_image->resize(
                            $review['image'],
                            $setting['width'],
                            $setting['height'],
                            'h',
                            90,
                            $format
                        );
                    } else {
                        $image = $this->model_tool_image->resize(
                            'placeholder.png',
                            $setting['width'],
                            $setting['height'],
                            'h',
                            90
                        );
                    }

                    $text = htmlspecialchars(strip_tags(html_entity_decode($review['text'], ENT_QUOTES, 'UTF-8')));
                    $short_text = mb_substr($text, 0, 100, 'UTF-8') . '...';

                    $data['reviews'][] = [
                        'review_id'  => $review['review_id'],
                        'product_id' => $review['product_id'],
                        'thumb'      => $image,
                        'name'       => htmlspecialchars($review['name']),
                        'text'       => $short_text,
                        'full_text'  => $text,
                        'author'     => htmlspecialchars($review['author']),
                        'rating'     => (int)$review['rating'],
                        'date_added' => date('d.m.Y', strtotime($review['date_added'])),
                        'date_iso'   => date('c', strtotime($review['date_added'])),
                        'href'       => $this->url->link('product/product', 'product_id=' . $review['product_id'])
                    ];
                }

                $data['position'] = isset($setting['position']) ? $setting['position'] : '';
                $data['module'] = $module++;
                $data['setting'] = $setting;

                if (!empty($data['reviews'])) {
                    return $this->load->view('extension/module/product_reviews', $data);
                }

                // $this->log->write('ProductReviews: No reviews to display'); // ЛОГ ВИМКНЕНО
                return '';
            } else {
                // $this->log->write('ProductReviews: No path parameter found'); // ЛОГ ВИМКНЕНО
                return '';
            }
        } catch (Exception $e) {
            $this->log->write('Error in ProductReviews module: ' . $e->getMessage()); // ЛОГ ПОМИЛКИ ЗАЛИШЕНО
            return '';
        }
    }

    /**
     * Перевіряє, чи підтримує браузер WebP
     * @return bool Чи підтримується WebP
     */
    protected function canUseWebP() {
        return (isset($this->request->server['HTTP_ACCEPT']) && 
                strpos($this->request->server['HTTP_ACCEPT'], 'image/webp') !== false);
    }
    
    /**
     * Сортує відгуки, надаючи пріоритет товарам з більш глибоких категорій в ієрархії.
     * @param array $reviews Масив відгуків, знайдених у всій ієрархії.
     * @param array $category_path Масив ID категорій від поточної до кореневої (245, 260).
     * @param int $limit Максимальна кількість відгуків.
     * @return array Відсортований та обмежений масив відгуків.
     */
    private function sortReviewsByPath($reviews, $category_path, $limit) {
        if (empty($reviews)) {
            return [];
        }

        // 1. Отримати всі категорії для всіх знайдених продуктів
        $product_ids = array_unique(array_column($reviews, 'product_id'));
        
        $product_to_categories = [];
        if (!empty($product_ids)) {
            $sql = "SELECT product_id, category_id 
                    FROM " . DB_PREFIX . "product_to_category 
                    WHERE product_id IN (" . implode(',', array_map('intval', $product_ids)) . ")";
            $query = $this->db->query($sql);
            
            foreach ($query->rows as $row) {
                $product_to_categories[$row['product_id']][] = (int)$row['category_id'];
            }
        }

        // 2. Визначити пріоритет відгуку
        $prioritized_reviews = [];
        $review_priority = []; 
        
        $priority_map = array_flip($category_path); 
        
        $found_review_ids = [];

        foreach ($reviews as $review) {
            $review_id = $review['review_id'];
            if (in_array($review_id, $found_review_ids)) {
                continue; 
            }

            $min_priority = count($category_path); 
            $product_id = $review['product_id'];

            if (isset($product_to_categories[$product_id])) {
                foreach ($product_to_categories[$product_id] as $cat_id) {
                    if (isset($priority_map[$cat_id])) {
                        $min_priority = min($min_priority, $priority_map[$cat_id]);
                    }
                }
            }
            
            $review_priority[$review_id] = $min_priority;
            $prioritized_reviews[$review_id] = $review;
            $found_review_ids[] = $review_id;
        }

        // 3. Сортування
        uasort($prioritized_reviews, function ($a, $b) use ($review_priority) {
            $priority_a = $review_priority[$a['review_id']];
            $priority_b = $review_priority[$b['review_id']];

            if ($priority_a !== $priority_b) {
                return $priority_a <=> $priority_b; 
            }
            
            return strtotime($b['date_added']) <=> strtotime($a['date_added']);
        });

        // 4. Обмеження
        return array_slice($prioritized_reviews, 0, $limit);
    }
}