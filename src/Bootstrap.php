<?php
	namespace App\Modules\Categories;

    class Bootstrap {

        public function init() {
			new Categories()->load_routes();
			\App\System\MVC\View\View::addModuleSourcePath(__DIR__ . "/views", "Categories");
			\App\System\Project::pushModule("Categories", Categories::class);
        }
    }
