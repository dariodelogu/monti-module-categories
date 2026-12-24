<?php
	use \App\Modules\RolesAndPermissions\Middlewares\Can;

	router()->group("admin/categories", function($g) {
		router()->group("", function($g) {
			$g->get("/", "Categories@list")->name("categories.admin.list")
				->middleware(Can::class, "categories.show");
			$g->get("/get/{id:[0-9]+}", function($id) {
				return \App\Modules\Categories\Category::findOr404($id)->getEntity();
			})->name("categories.admin.get")
				->middleware(Can::class, "categories.show");
			$g->post("/new", "Categories@store")->name("categories.admin.store")
				->middleware(Can::class, "categories.create");
			$g->delete("/{id:[0-9]+}", "Categories@delete")->name("categories.admin.delete")
				->middleware(Can::class, "categories.delete");
			$g->patch("/edit/{id:[0-9]+}", "Categories@update")->name("categories.admin.update")
				->middleware(Can::class, "categories.edit");
		});
	})
	->namespace("\App\Modules\Categories")
	->middleware(\App\Modules\Users\Middlewares\IsLogged::class)
	->middleware(\App\Modules\Admin\Middlewares\AdminMiddleware::class);