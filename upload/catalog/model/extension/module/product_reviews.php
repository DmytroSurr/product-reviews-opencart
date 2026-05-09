<?php
class ModelExtensionModuleProductReviews extends Model {
    /**
     * Отримує відгуки з кешуванням і оптимізованим запитом
     * @param array $data Параметри фільтрації
     * @return array Масив відгуків
     */
    public function getReviews($data = array()) {
        try {
            // Створюємо унікальний кеш-ключ
            $cache_key = 'product_reviews.query.' . md5(json_encode($data));
            $reviews = $this->cache->get($cache_key);

            if ($reviews === false || !is_array($reviews)) {
                // Оптимізація: додано DISTINCT для уникнення дублікатів при фільтрації по категоріях
                $sql = "SELECT DISTINCT r.review_id, r.product_id, r.author, r.rating, r.text, r.date_added, 
                        pd.name, p.image 
                        FROM " . DB_PREFIX . "review r 
                        INNER JOIN " . DB_PREFIX . "product p ON (r.product_id = p.product_id) 
                        INNER JOIN " . DB_PREFIX . "product_description pd ON (p.product_id = pd.product_id AND pd.language_id = '" . (int)$this->config->get('config_language_id') . "')
                        INNER JOIN " . DB_PREFIX . "product_to_store p2s ON (p.product_id = p2s.product_id AND p2s.store_id = '" . (int)$this->config->get('config_store_id') . "')";

                if (isset($data['category_id']) || (isset($data['categories']) && !empty($data['categories']))) {
                    $sql .= " INNER JOIN " . DB_PREFIX . "product_to_category p2c ON (p.product_id = p2c.product_id)";
                }

                $sql .= " WHERE p.status = '1' 
                          AND p.date_available <= NOW() 
                          AND r.status = '1'";

                if (isset($data['category_id'])) {
                    $sql .= " AND p2c.category_id = '" . (int)$data['category_id'] . "'";
                } elseif (isset($data['categories']) && !empty($data['categories'])) {
                    $categories = array_map('intval', array_slice($data['categories'], 0, 50));
                    if (!empty($categories)) {
                        $sql .= " AND p2c.category_id IN (" . implode(',', $categories) . ")";
                    }
                }

                if (isset($data['exclude_reviews']) && !empty($data['exclude_reviews'])) {
                    $exclude_ids = array_map('intval', array_slice($data['exclude_reviews'], 0, 1000));
                    if (!empty($exclude_ids)) {
                        $sql .= " AND r.review_id NOT IN (" . implode(',', $exclude_ids) . ")";
                    }
                }

                $sql .= " ORDER BY r.date_added DESC";

                $start = max(0, isset($data['start']) ? (int)$data['start'] : 0);
                $limit = isset($data['limit']) ? (int)$data['limit'] : 10;
                $limit = max(1, min($limit, 50)); 
                $sql .= " LIMIT " . $start . "," . $limit;

                // $this->log->write('ProductReviews: SQL query: ' . $sql); // ЛОГ ВИМКНЕНО

                $query = $this->db->query($sql);
                $reviews = $query->rows;

                $cache_time = $this->config->get('module_product_reviews_cache_time') ?: 3600;
                $this->cache->set($cache_key, $reviews, $cache_time);
            }

            return $reviews;
        } catch (Exception $e) {
            $this->log->write('Error in ProductReviews getReviews: ' . $e->getMessage()); // ЛОГ ПОМИЛКИ ЗАЛИШЕНО
            return [];
        }
    }

    /**
     * Отримує ієрархію категорій із кешуванням
     * @param int $category_id ID категорії
     * @return array Масив із поточною категорією та її батьками
     */
    public function getCategoryPathData($category_id) {
        try {
            $cache_key = 'product_reviews.category_path.' . (int)$category_id;
            $category_data = $this->cache->get($cache_key);

            if ($category_data === false || !is_array($category_data)) {
                $category_data = ['current' => [], 'parents' => [], 'all_ids' => []];

                // Отримуємо базову інформацію про поточну категорію
                $query = $this->db->query("SELECT category_id, parent_id 
                                           FROM " . DB_PREFIX . "category 
                                           WHERE category_id = '" . (int)$category_id . "' 
                                           AND status = '1'");

                if ($query->num_rows) {
                    $category_data['current'] = $query->row;
                    $category_ids = [$query->row['category_id']];
                    $parent_id = $query->row['parent_id'];

                    // Збираємо всіх батьків
                    $max_level = 5;
                    $level = 0;
                    while ($parent_id > 0 && $level < $max_level) {
                        $parent_query = $this->db->query("SELECT category_id, parent_id 
                                                          FROM " . DB_PREFIX . "category 
                                                          WHERE category_id = '" . (int)$parent_id . "' 
                                                          AND status = '1'");
                        if ($parent_query->num_rows) {
                            $category_ids[] = $parent_query->row['category_id'];
                            $category_data['parents'][] = $parent_query->row;
                            $parent_id = $parent_query->row['parent_id'];
                        } else {
                            $parent_id = 0;
                        }
                        $level++;
                    }

                    $category_ids = array_slice($category_ids, 0, 10);
                    $category_data['all_ids'] = $category_ids;

                    // Отримуємо назви всіх категорій одним запитом
                    if (!empty($category_ids)) {
                        $name_query = $this->db->query("SELECT c.category_id, cd.name 
                                                        FROM " . DB_PREFIX . "category c 
                                                        LEFT JOIN " . DB_PREFIX . "category_description cd 
                                                        ON (c.category_id = cd.category_id) 
                                                        WHERE c.category_id IN (" . implode(',', array_map('intval', $category_ids)) . ") 
                                                        AND cd.language_id = '" . (int)$this->config->get('config_language_id') . "'");

                        $names = [];
                        foreach ($name_query->rows as $row) {
                            $names[$row['category_id']] = $row['name'];
                        }

                        if (isset($names[$category_data['current']['category_id']])) {
                            $category_data['current']['name'] = $names[$category_data['current']['category_id']];
                        }
                        foreach ($category_data['parents'] as &$parent) {
                            if (isset($names[$parent['category_id']])) {
                                $parent['name'] = $names[$parent['category_id']];
                            }
                        }
                    }

                    $this->cache->set($cache_key, $category_data, 86400);
                }

                // $this->log->write('ProductReviews: Category path data for ' . $category_id . ': ' . json_encode($category_data)); // ЛОГ ВИМКНЕНО
            }

            return $category_data;
        } catch (Exception $e) {
            $this->log->write('Error in ProductReviews getCategoryPathData: ' . $e->getMessage()); // ЛОГ ПОМИЛКИ ЗАЛИШЕНО
            return ['current' => [], 'parents' => [], 'all_ids' => []];
        }
    }
}