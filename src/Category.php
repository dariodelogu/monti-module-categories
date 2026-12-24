<?php

    namespace App\Modules\Categories;

    class Category extends \App\System\MVC\Model {
        use \Illuminate\Database\Eloquent\SoftDeletes;

        /**
         * Global scope: orders by title.
         */
        #[\Override]
        protected static function booted()
        {
            static::addGlobalScope('title_asc', function (\Illuminate\Database\Eloquent\Builder $builder) {
                $builder->orderBy('categories.title', 'asc');
            });
        }

        /**
         * @return     \Illuminate\Database\Eloquent\Relations\BelongsToMany
         */
        public function subcategories() {
            return $this->belongsToMany(Category::class, "models_categories", "model_id", "category_id")->withPivotValue("model_type", "\\" . \App\Modules\Categories\Category::class);
        }

        /**
         * A category has at most one parent.
         * @return     \Illuminate\Database\Eloquent\Relations\BelongsToMany
         */
        public function parents() {
            return $this->belongsToMany(Category::class, "models_categories", "category_id", "model_id")->withPivotValue("model_type", "\\" . \App\Modules\Categories\Category::class);
        }

        /**
         * @return     Category|null
         */
        public function getParentAttribute() {
            return $this->parents->first();
        }

        /**
         * Ancestor ids, nearest first. Stops on a cycle.
         * @param      Category  $model  Starting category
         * @param      bool  $include_deleted  Whether to walk up through deleted categories too
         * @return     array
         */
        private function getHierarchyUp($model, bool $include_deleted = false) {
            $parent_of = fn($category) => $include_deleted ? $category->parents()->withTrashed()->first() : $category->parent;
            $visited_ids = [$model->id];
            $parent = $parent_of($model);
            while($parent && !in_array($parent->id, $visited_ids)) {
                $visited_ids[] = $parent->id;
                $parent = $parent_of($parent);
            }
            return array_slice($visited_ids, 1);
        }

        /**
         * Ancestors, nearest first.
         * @param      Category  $model  Starting category
         * @return     \Illuminate\Database\Eloquent\Collection
         */
        public function getItemsBefore($model) {
            $model_ids = $this->getHierarchyUp($model);
            return Category::find($model_ids)->sortBy(function($model) use ($model_ids) {
                return array_search($model->getKey(), $model_ids);
            })->values();
        }

        /**
         * Ids of all the descendants, cycle safe.
         * @param      Category  $model  Starting category
         * @return     array
         */
        private function getHierarchyDown($model) {
            $visited_ids = [$model->id];
            $categories_to_visit = [$model];
            while($category = array_shift($categories_to_visit)) {
                foreach($category->subcategories as $child) {
                    if(!in_array($child->id, $visited_ids)) {
                        $visited_ids[] = $child->id;
                        $categories_to_visit[] = $child;
                    }
                }
            }
            return array_slice($visited_ids, 1);
        }

        /**
         * @param      Category  $model  Starting category
         * @return     \Illuminate\Database\Eloquent\Collection
         */
        public function getItemsAfter($model) {
            return Category::find($this->getHierarchyDown($model));
        }

        /**
         * @param      Category  $child  Category to convert
         * @param      array|null  $options  "item_callback": callable that receives the category and returns the item
         * @return     mixed  By default an array with "id" and "title"
         */
        protected function generate_hierarchy_item($child, $options) {
            if(isset($options["item_callback"]) && is_callable($options["item_callback"])) {
                return $options["item_callback"]($child);
            }
            return [
                "id" => $child->id,
                "title" => $child->title
            ];
        }

        /**
         * Tree with the descendants in "children", cycle safe.
         * @param      Category  $child  Root of the branch
         * @param      array|null  $options  See generate_hierarchy_item()
         * @param      array  $ancestor_ids  Ids of the branch above, skipped to stop on a cycle
         * @return     mixed
         */
        private function generateHierarchyArr($child, $options, array $ancestor_ids = []) {
            $arr = $this->generate_hierarchy_item($child, $options);

            $ancestor_ids[] = $child->id;
            $children = $child->subcategories->whereNotIn("id", $ancestor_ids);
            if($children->count()) {
                $arr["children"] = [];
                foreach($children as $c) {
                    $arr["children"][] = $this->generateHierarchyArr($c, $options, $ancestor_ids);
                }
            }
            return $arr;
        }

        /**
         * Tree of the category, options as in generate_hierarchy_item().
         * @param      array|null  $options  "item_callback": callable that builds each item
         * @return     mixed
         */
        public function getHierarchyArr(?array $options = []) {
            $result = $this->generateHierarchyArr($this, $options);

            return $result;
        }

        /**
         * Tells if a category can become the parent of this one without creating a cycle.
         *
         * Deleted categories are walked too, so they can't hide a cycle that would show up once restored.
         *
         *
         * @param      int  $parent_id  Id of the candidate parent
         *
         * @return     bool  False for the category itself and for its descendants
         */
        public function canHaveParent(int $parent_id): bool {
            if($parent_id === (int)$this->id) {
                return false;
            }
            $parent = Category::withTrashed()->find($parent_id);
            return !$parent || !in_array($this->id, $this->getHierarchyUp($parent, true));
        }

        /**
         * Array with the parents nested in "parent", cycle safe.
         * @param      array  $visited_ids  Ids of the categories already nested
         * @return     array
         */
        public function getEntity(array $visited_ids = []) {
            $visited_ids[] = $this->id;
            $parent = $this->parent;
            return [
                "id" => $this->id,
                "title" => $this->title,
                "parent" => $parent && !in_array($parent->id, $visited_ids) ? $parent->getEntity($visited_ids) : null
            ];
        }
    }