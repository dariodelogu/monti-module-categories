<?php

	namespace App\Modules\Categories;

	use \App\System\Http\ServerRequest;
	use Illuminate\Database\Schema\Blueprint;

	class Categories extends \App\System\MVC\Controller {

		/**
		 * @return     array  List of arrays with "name" and "name_display"
		 */
		public function permissions(): array {
			return [
				[
					"name" => "categories.show",
					"name_display" => "Show categories"
				],
				[
					"name" => "categories.create",
					"name_display" => "Create categories"
				],
				[
					"name" => "categories.edit",
					"name_display" => "Edit categories"
				],
				[
					"name" => "categories.delete",
					"name_display" => "Delete categories"
				]
			];
		}

		public function setupDatabase(array $options = []) {
			$schema = \App\System\Database::schema();

			if(!$schema->hasTable("categories")) {
				$schema->create("categories", function(Blueprint $table) {
					$table->integer("id", true);
					$table->string("title");
					$table->text("description")->nullable();
					$table->dateTime("created_at")->useCurrent();
					$table->dateTime("updated_at")->useCurrent()->useCurrentOnUpdate();
					$table->dateTime("deleted_at")->nullable();
					$table->integer("creation_user");
					$table->integer("deletion_user")->nullable();
				});
			}

			if(!$schema->hasTable("models_categories")) {
				$schema->create("models_categories", function(Blueprint $table) {
					$table->integer("category_id");
					$table->integer("model_id");
					$table->string("model_type");
					$table->unique(["category_id", "model_id", "model_type"]);
				});
			}
		}

		public function boot_admin() {
			\App\Modules\Admin\MenuComposer\MenuComposer::push([
				"title" => __("Categories"),
				"link" => url("categories.admin.list"),
				"icon" => "bi bi-copy",
				"can" => "categories.show"
			], "categories");
		}

		/**
		 * @return     mixed  Module view "Categories::index"
		 */
		public function list() {
			return module_view("Categories::index", [
				"categories" => Category::all()
			]);
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Validator\Validator
		 */
		private function categoryValidation($request) {
			return validator($request->all(), [
				"category_title" => "required|string|max:255",
				"category_description" => "nullable|string",
				"category_parent" => "nullable|integer"
			]);
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @param      Category  $category  Category to fill
		 */
		private function setCategoryValues($request, $category) {
			$category->title = $request->input("category_title");
			$category->description = $request->input("category_description") ?? "";
		}

		/**
		 * Sets, moves or removes (0) the parent of a category.
		 * @param      int  $parent_id  Id of the new parent, 0 to remove it
		 * @param      Category  $category  Child category
		 */
		private function syncParent(int $parent_id, Category $category): void {
			$category->parents()->sync($parent_id ? [$parent_id] : []);
		}

		/**
		 * Gets the chosen parent, aborting with 422 if it does not exist.
		 *
		 *
		 * @param      ServerRequest  $request  Submitted request, already validated
		 *
		 * @return     int  Id of the chosen parent, 0 for none
		 */
		private function validatedParentId($request): int {
			$parent_id = (int)$request->input("category_parent");
			abort_if($parent_id && !Category::find($parent_id), 422);
			return $parent_id;
		}

		/**
		 * Aborts with 422 if the data is not valid.
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Http\RedirectResponse  It aborts with 422 if the data is not valid
		 */
		public function store(ServerRequest $request) {
			abort_if(!$this->categoryValidation($request)->success(), 422);
			$parent_id = $this->validatedParentId($request);
			$category = new Category();
			$this->setCategoryValues($request, $category);
			if($category->save()) {
				$this->syncParent($parent_id, $category);
			}
			return redirect(url("categories.admin.list"));
		}
		
		/**
		 * Aborts with 422 if the data is not valid or the parent would create a cycle.
		 * @param      ServerRequest  $request  Submitted request
		 * @param      int|string  $id  Category id
		 * @return     bool  False if the save fails. It aborts with 422 if the data is not valid or the parent would create a cycle
		 */
		public function update(ServerRequest $request, $id) {
			$category = Category::findOr404($id);
			abort_if(!$this->categoryValidation($request)->success(), 422);
			$parent_id = $this->validatedParentId($request);
			abort_if($parent_id && !$category->canHaveParent($parent_id), 422);
			$this->setCategoryValues($request, $category);
			if($result = $category->save()) {
				$this->syncParent($parent_id, $category);
			}
			return $result;
		}

		/**
		 * @param      int|string  $id  Category id
		 * @return     bool|null
		 */
		public function delete($id) {
			return Category::findOr404($id)->delete();
		}
	}