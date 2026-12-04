<?php
return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
        ['name' => 'page#document', 'url' => '/document/{fileId}', 'verb' => 'GET'],
        ['name' => 'document#convert', 'url' => '/convert/{fileId}', 'verb' => 'GET'],
        ['name' => 'document#text', 'url' => '/text/{fileId}', 'verb' => 'GET'],
        ['name' => 'document#cbrInfo', 'url' => '/cbr/{fileId}', 'verb' => 'GET'],
        ['name' => 'document#cbrPage', 'url' => '/cbr/{fileId}/{page}', 'verb' => 'GET'],
        ['name' => 'document#epubInfo', 'url' => '/epub/{fileId}', 'verb' => 'GET'],
        ['name' => 'document#epubPage', 'url' => '/epub/{fileId}/{page}', 'verb' => 'GET'],
        ['name' => 'document#epubFile', 'url' => '/epub-file/{fileId}', 'verb' => 'GET'],
    ],
];
