<?php

declare(strict_types=1);

return [
    'routes' => [
        // POST /apps/mdexport/api/v1/export
        ['name' => 'export#export', 'url' => '/api/v1/export', 'verb' => 'POST'],
        // GET  /apps/mdexport/api/v1/themes
        ['name' => 'theme#list', 'url' => '/api/v1/themes', 'verb' => 'GET'],
        // POST /apps/mdexport/api/v1/themes  (upload custom CSS)
        ['name' => 'theme#upload', 'url' => '/api/v1/themes', 'verb' => 'POST'],
        // DELETE /apps/mdexport/api/v1/themes/{name}
        ['name' => 'theme#delete', 'url' => '/api/v1/themes/{name}', 'verb' => 'DELETE'],
    ],
];
