<div id="categories-form">
	<div class="mb-3">
		<label><?=__("Name")?>*</label>
		<?= view("HTMLelements/input-text", [
			"attributes" => [
				"id" => "category_title",
				"name" => "category_title",
				"required"
			]
		]) ?>
	</div>
	<div>
		<label><?=__("Parent category")?></label>
		<?= view("HTMLelements/select", [
			"attributes" => [
				"name" => "category_parent",
			],
			"options" => $categories->map(function($c) {
				return [
					"text" => htmlspecialchars($c->title),
					"value" => $c->id
				];
			})
		]) ?>
	</div>
</div>