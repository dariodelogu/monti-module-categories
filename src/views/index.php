<?php
	\Document::get()->title = __("Categories list");
	$this->parent(module_view("Admin::template"));
	$can_create = \Auth::user()->can("categories.create");
	$can_edit = \Auth::user()->can("categories.edit");
	$can_delete = \Auth::user()->can("categories.delete");
?>

<?php $this->start_section("admin_content") ?>
	<div class="row">
		<div class="<?=$can_create ? "col-md-8 order-md-2" : "col-md-12"?>">
			<?= view("HTMLelements/table", [
				"advanced" => true,
				"columns" => [__("Name"), __("Parent name"), ""],
				"var_name" => "categoriesDT",
				"rows" => $categories->map(function($item) use ($can_edit, $can_delete) {
					$parent = $item->parent;
					$edit_btn = "";
					if($can_edit) {
						$edit_btn = '<a href="#" class="text-primary btn-edit" data-model="' . $item->id . '">' . __("Edit") . '</a>';
					}
					$delete_btn = "";
					if($can_delete) {
						$delete_btn = '<a href="#" class="text-danger btn-delete ms-2" data-model="' . $item->id . '">' . __("Delete") . '</a>';
					}
					return [
						$item->title,
						$parent ? $parent->title : "",
						$edit_btn . $delete_btn
					];
				})
			]) ?>
		</div>
		<?php if($can_create): ?>
		<div class="col-md-4 order-md-1">
			<div class="card mb-3">
				<div class="card-body">
					<form action="<?=url("categories.admin.store")?>" method="POST">
						<?=csrf_input()?>
						<?= module_view("Categories::form", [ "categories" => $categories ]) ?>
						<div class="text-end mt-3">
							<button type="submit" class="btn btn-primary btn-save btn-main-save-action" id="categories-form-send"><?=__("Save")?></button>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php endif; ?>
	</div>
<?php $this->stop_section(); ?>
<?php $this->start_script(); ?>
	<script>
		var Category = function() {
			var _this = this;
			this.id = undefined;
			this.save = function(data, cb) {
				var url = "<?=url('categories.admin.store')?>";
				var type = "POST";
				if(this.id != undefined) {
					url = "<?=url('categories.admin.update', ["id" => "__REPLACE__"])?>".replace("__REPLACE__", this.id);
					type = "PATCH";
				}
				sjs.ajax({
					url: url,
					type: type,
					data: data,
					success: function(r) {
						cb(r);
					},
					error: function() {
						notify.error();
					}
				});
			}
			this.fetch = function(cb) {
				sjs.ajax({
					url: "<?=url('categories.admin.get', ["id" => "__REPLACE__"])?>".replace("__REPLACE__", this.id),
					success: function(r) {
						r = JSON.parse(r);
						if(!r.title) {
							notify.error();
							return false;
						}
						var m = modal.confirm({
							text: `<div id="edit-form"><?= module_view("Categories::form", [ "categories" => $categories ]) ?></div>`,
							confirm: function() {
								_this.save(sjs("#edit-form *").serialize(), function(r) {
									notify.success();
									location.reload();
								});
							}
						});
						cb(r, m);
					}
				});
			}
		}

		sjs.documentReady(function() {
			categoriesDT.onRender = function() {
				sjs(".btn-edit").clearListeners().bind("click", function(e) {
					e.preventDefault();
					var cat = new Category();
					cat.id = this.getAttribute("data-model");
					cat.fetch(function(r, modal) {
						sjs("#edit-form option[value='" + cat.id + "']").addClass("d-none");
						sjs("#edit-form [name='category_title']").first().value = r.title;
						sjs("#edit-form [name='category_parent']").first().value = (r.parent || {}).id || 0;
					});
				});

				sjs(".btn-delete").clearListeners().bind("click", function(e) {
					e.preventDefault();
					var model = this.getAttribute("data-model");
					var row = this.closest("tr");
					modal.confirm({
						confirm: function() {
							sjs.ajax({
								url: "<?=url("categories.admin.delete", ["id" => "__REPLACE__"])?>".replace("__REPLACE__", model),
								type: "delete",
								dataType: "json",
								success: function(r) {
									if(r == 1) {
										notify.success();
										categoriesDT.table.rows.remove(row);
										categoriesDT.render();
									}
									else {
										notify.error();
									}
								},
								error: function() {
									notify.error();
								}
							});
						}
					});
				});
			}
			categoriesDT.render();
		});
	</script>
<?php $this->stop_script(); ?>